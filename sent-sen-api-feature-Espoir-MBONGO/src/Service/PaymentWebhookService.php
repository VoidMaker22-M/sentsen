<?php

namespace App\Service;

use App\Entity\Commande;
use App\Entity\Paiement;
use App\Repository\CommandeRepository;
use App\Repository\PaiementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class PaymentWebhookService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PaiementRepository $paiementRepository,
        private readonly CommandeRepository $commandeRepository,
        private readonly PayTechService $payTechService,
         private NotificationService $notificationService,
        private readonly LoggerInterface $logger
    ) {}
    
    /****************************************************************************/
    //====================== Traite un webhook de paiement =====================
    /***************************************************************************/

    public function handle(string $provider, string $payload): object
    {
        $result = (object)[
            'ok' => false,
            'message' => null,
        ];

        try {
            $data = json_decode($payload, true);
            if (!$data) {
                $result->message = 'Payload JSON invalide';
                return $result;
            }

            $this->logger->info('📥 Webhook reçu', [
                'provider' => $provider,
                'data' => $data,
            ]);

            // Parser selon le provider
            $parsedData = match (strtolower($provider)) {
                'paytech' => $this->payTechService->parseWebhookData($data),
                default => $this->parseGenericWebhook($data),
            };

            // Traiter le paiement
            $this->processPaymentWebhook($parsedData);

            $this->logger->info('✅ Webhook traité avec succès', [
                'provider' => $provider,
                'status' => $parsedData['status'],
                'ref_command' => $parsedData['ref_command'],
            ]);

            $result->ok = true;
            return $result;

        } catch (\Throwable $e) {
            $this->logger->error('❌ Erreur traitement webhook', [
                'provider' => $provider,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $result->message = $e->getMessage();
            return $result;
        }
    }

    /******************************************************************************************************/
    // ====================    TRAITEMENT DES DONNES D'UN WEBHOOK DE PAIEMENT    ================================
    /*******************************************************************************************************/ 
    
    private function processPaymentWebhook(array $data): void
    {
        // Récupérer le paiement via la référence
        $paiement = null;

        if (!empty($data['ref_command'])) {
            $paiement = $this->paiementRepository->findOneBy([
                'reference' => $data['ref_command']
            ]);
        }

        if (!$paiement) {
            // Essayer via custom_field si présent
            if (!empty($data['custom_field'])) {
                $customField = is_string($data['custom_field']) 
                    ? json_decode($data['custom_field'], true) 
                    : $data['custom_field'];

                if (!empty($customField['commande_id'])) {
                    $commande = $this->commandeRepository->find($customField['commande_id']);
                    if ($commande) {
                        $paiement = $this->paiementRepository->findOneBy([
                            'commande' => $commande
                        ]);
                    }
                }
            }
        }

        if (!$paiement) {
            throw new \RuntimeException('Paiement introuvable pour référence: ' . ($data['ref_command'] ?? 'N/A'));
        }

        $commande = $paiement->getCommande();
        $ancienStatut = $paiement->getStatut();

        // Mettre à jour selon le statut
        switch ($data['status']) {
            case 'SUCCES':
                $this->handleSuccessPayment($paiement, $commande, $data);
                break;

            case 'ECHEC':
                $this->handleFailedPayment($paiement, $commande, $data);
                break;

            case 'EN_ATTENTE':
                $this->handlePendingPayment($paiement, $commande, $data);
                break;

            default:
                $this->logger->warning('Statut de paiement non reconnu', [
                    'status' => $data['status'],
                    'paiement_id' => $paiement->getId(),
                ]);
        }

        $this->em->flush();
    }

    /***************************************************************************************************/
    // ====================++++++    TRAITEMENT DE PAIEMENT REUSSI    +================================
    /***************************************************************************************************/ 
    
    private function handleSuccessPayment(Paiement $paiement, Commande $commande, array $data): void
    {
        $paiement->setStatut('SUCCES');
        $paiement->setPayload(array_merge($paiement->getPayload() ?? [], [
            'webhook_data' => $data,
            'completed_at' => (new \DateTimeImmutable())->format(DATE_ATOM),
        ]));
        $paiement->setUpdatedAt(new \DateTimeImmutable());

        /*--------------------- Mettre à jour la commande ---------------------*/

        if ($commande->getStatut() === 'A_VALIDER') {
            $commande->setStatut('VALIDEE');
            $commande->setPaidAt(new \DateTimeImmutable());
        }

        $this->logger->info('✅ Paiement réussi', [
            'paiement_id' => $paiement->getId(),
            'commande_id' => $commande->getId(),
            'amount' => $data['amount'] ?? 0,
            'method' => $data['payment_method'] ?? 'unknown',
        ]);

        /*--------------- Envoyer notification au client --------------------*/
        $clientUser = $commande->getClient()->getUser();
        $this->notificationService->notifyClientPaymentReceived(
            $clientUser,
            $commande->getId(),
            $commande->getTotal()
        );
        // TODO: Logger dans l'audit quand AuditService sera créé
    }

    /***************************************************************************************************/
    // ====================++++++    TRAITEMENT DE PAIEMENT ECHOUE    +================================
    /***************************************************************************************************/ 
    
    private function handleFailedPayment(Paiement $paiement, Commande $commande, array $data): void
    {
        $reason = $data['error_message'] ?? $data['reason'] ?? 'Paiement échoué';

        $paiement->setStatut('ECHEC');
        $paiement->setPayload(array_merge($paiement->getPayload() ?? [], [
            'webhook_data' => $data,
            'failed_at' => (new \DateTimeImmutable())->format(DATE_ATOM),
            'failure_reason' => $reason,
        ]));
        $paiement->setUpdatedAt(new \DateTimeImmutable());

        $this->logger->warning('⚠️ Paiement échoué', [
            'paiement_id' => $paiement->getId(),
            'commande_id' => $commande->getId(),
            'reason' => $reason,
        ]);

        // TODO: Envoyer notification au client
        // TODO: Logger dans l'audit
    }

    /***************************************************************************************************/
    // ====================++++++    TRAITEMENT DE PAIEMENT EN ATTENTE    +================================
    /***************************************************************************************************/ 
    
    private function handlePendingPayment(Paiement $paiement, Commande $commande, array $data): void
    {
        $paiement->setStatut('EN_ATTENTE');
        $paiement->setPayload(array_merge($paiement->getPayload() ?? [], [
            'webhook_data' => $data,
            'pending_at' => (new \DateTimeImmutable())->format(DATE_ATOM),
        ]));
        $paiement->setUpdatedAt(new \DateTimeImmutable());

        $this->logger->info('⏳ Paiement en attente', [
            'paiement_id' => $paiement->getId(),
            'commande_id' => $commande->getId(),
        ]);
    }

    /**
     * Parse un webhook générique
     */
    private function parseGenericWebhook(array $data): array
    {
        return [
            'status' => $this->normalizeStatus($data['status'] ?? 'INITIE'),
            'ref_command' => $data['ref_command'] ?? $data['reference'] ?? null,
            'transaction_id' => $data['transaction_id'] ?? $data['id'] ?? null,
            'token' => $data['token'] ?? null,
            'amount' => (int)($data['amount'] ?? $data['item_price'] ?? 0),
            'currency' => $data['currency'] ?? 'XOF',
            'payment_method' => $data['payment_method'] ?? 'unknown',
            'custom_field' => $data['custom_field'] ?? null,
            'raw_data' => $data,
        ];
    }

    /**
     * Normalise les statuts de paiement
     */
    private function normalizeStatus(string $status): string
    {
        return match (strtoupper($status)) {
            'SUCCESS', 'COMPLETED', 'PAID' => 'SUCCES',
            'FAILED', 'CANCELLED', 'CANCELED', 'EXPIRED' => 'ECHEC',
            'PENDING', 'PROCESSING', 'AWAITING' => 'EN_ATTENTE',
            default => 'INITIE',
        };
    }
}