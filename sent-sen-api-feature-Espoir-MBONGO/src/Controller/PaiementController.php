<?php

namespace App\Controller;

use App\Entity\Client;
use App\Entity\Commande;
use App\Entity\Paiement;
use App\Entity\User;
use App\Repository\CommandeRepository;
use App\Repository\PaiementRepository;
use App\Service\PayTechService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Psr\Log\LoggerInterface;

#[Route('/api')]
class PaiementController extends AbstractController
{
    public function __construct(
        private readonly PayTechService $payTechService,
        private readonly LoggerInterface $logger
    ) {}

    // POST /api/commandes/{id}/paiement
    #[Route('/commandes/{id<\d+>}/paiement', name: 'api_paiement_init', methods: ['POST'])]
    public function init(
        int $id,
        Request $req,
        CommandeRepository $cmds,
        PaiementRepository $pays,
        EntityManagerInterface $em
    ): JsonResponse {
        $client = $this->requireClient();
        $commande = $cmds->find($id);
        
        if (!$commande || $commande->getClient()->getId() !== $client->getId()) {
            return $this->json(['error' => 'Commande introuvable'], 404);
        }

        if ($commande->getStatut() === 'PAYEE') {
            return $this->json(['error' => 'Commande déjà payée'], 400);
        }

        $payload = $req->toArray();
        $methode = strtoupper((string)($payload['methode'] ?? 'CASH'));

        if (!in_array($methode, ['OM', 'WAVE', 'FREE', 'CASH'])) {
            return $this->json(['error' => 'Méthode de paiement invalide'], 400);
        }

        $paiement = $pays->findOneBy(['commande' => $commande]) ?? new Paiement();
        $paiement->setCommande($commande);
        $paiement->setMethode($methode);
        $paiement->setStatut('INITIE');
        $paiement->setUpdatedAt(new \DateTimeImmutable());

        $response = [
            'commandeId' => $commande->getId(),
            'methode' => $methode,
            'statut' => 'INITIE',
        ];

        if ($methode === 'CASH') {
            $em->persist($paiement);
            $em->flush();

            $this->logger->info('Paiement CASH initialisé', [
                'commande_id' => $commande->getId(),
                'amount' => $commande->getTotal(),
            ]);

            return $this->json($response);
        }

        // Paiement PayTech
        $refCommand = PayTechService::generateReference($commande->getId());
        $totalInt = (int)$commande->getTotal();
        
        $this->logger->info('PRÉPARATION PAIEMENT PAYTECH', [
            'commande_id' => $commande->getId(),
            'methode' => $methode,
            'ref_command' => $refCommand,
            'total_int' => $totalInt,
        ]);
        
        $paymentData = [
            'amount' => $totalInt,
            'currency' => 'XOF',
            'ref_command' => $refCommand,
            'item_name' => "Commande #{$commande->getId()} - SENT SEN",
            'custom_field' => [
                'commande_id' => $commande->getId(),
                'client_id' => $client->getId(),
                'methode' => $methode,
            ],
        ];
        
        $paytechResult = $this->payTechService->initPayment($paymentData);

        if (!$paytechResult['success']) {
            $this->logger->error('❌ Erreur initialisation PayTech', [
                'commande_id' => $commande->getId(),
                'error' => $paytechResult['error'],
            ]);

            return $this->json([
                'error' => 'Erreur lors de l\'initialisation du paiement',
                'details' => $paytechResult['error'],
            ], 500);
        }

        $paiement->setReference($refCommand);
        $paiement->setPayload([
            'paytech_token' => $paytechResult['token'],
            'redirect_url' => $paytechResult['redirect_url'],
            'initiated_at' => (new \DateTimeImmutable())->format(DATE_ATOM),
        ]);

        $em->persist($paiement);
        $em->flush();

        $this->logger->info('✅ Paiement PayTech initialisé avec succès', [
            'commande_id' => $commande->getId(),
            'reference' => $refCommand,
            'token' => $paytechResult['token'],
        ]);

        $response['reference'] = $refCommand;
        $response['paytech'] = [
            'token' => $paytechResult['token'],
            'redirect_url' => $paytechResult['redirect_url'],
            'success_url' => $paytechResult['success_url'],
            'cancel_url' => $paytechResult['cancel_url'],
        ];

        return $this->json($response);
    }

    // GET /api/commandes/{id}/paiement
    #[Route('/commandes/{id<\d+>}/paiement', name: 'api_paiement_status', methods: ['GET'])]
    public function status(
        int $id,
        CommandeRepository $cmds,
        PaiementRepository $pays,
        EntityManagerInterface $em
    ): JsonResponse {
        $client = $this->requireClient();
        $commande = $cmds->find($id);
        
        if (!$commande || $commande->getClient()->getId() !== $client->getId()) {
            return $this->json(['error' => 'Commande introuvable'], 404);
        }

        $paiement = $pays->findOneBy(['commande' => $commande]);
        
        if (!$paiement) {
            return $this->json([
                'commandeId' => $commande->getId(),
                'statut' => 'AUCUN',
            ]);
        }

        //Si le paiement est encore "INITIE" et qu'on a un token PayTech
        if ($paiement->getStatut() === 'INITIE') {
            $payload = $paiement->getPayload();
            $token = $payload['paytech_token'] ?? null;

            if ($token) {
                $this->logger->info('🔍 Vérification manuelle du statut PayTech', [
                    'commande_id' => $id,
                    'token' => $token,
                ]);

                // Vérifier le statut sur PayTech
                $statusResult = $this->payTechService->checkPaymentStatus($token);

                if ($statusResult['success']) {
                    $paytechStatus = $statusResult['status'] ?? 'unknown';
                    
                    $this->logger->info('📊 Statut PayTech obtenu', [
                        'paytech_status' => $paytechStatus,
                        'full_data' => $statusResult['data'] ?? [],
                    ]);

                    // Mapper le statut PayTech
                    if (in_array(strtolower($paytechStatus), ['success', 'completed', '1', 1])) {
                        // Paiement réussi 
                        $paiement->setStatut('SUCCES');
                        $paiement->setPayload(array_merge($payload, [
                            'paytech_check_data' => $statusResult['data'],
                            'verified_at' => (new \DateTimeImmutable())->format(DATE_ATOM),
                        ]));
                        $paiement->setUpdatedAt(new \DateTimeImmutable());

                        // Mettre à jour la commande
                        if ($commande->getStatut() === 'A_VALIDER') {
                            $commande->setStatut('VALIDEE');
                        }

                        $em->flush();

                        $this->logger->info('✅ Paiement marqué comme réussi', [
                            'commande_id' => $id,
                        ]);
                    } elseif (in_array(strtolower($paytechStatus), ['failed', 'cancelled', 'expired'])) {
                        // Paiement échoué
                        $paiement->setStatut('ECHEC');
                        $paiement->setUpdatedAt(new \DateTimeImmutable());
                        $em->flush();

                        $this->logger->warning('❌ Paiement marqué comme échoué', [
                            'commande_id' => $id,
                        ]);
                    }
                }
            }
        }

        return $this->json([
            'commandeId' => $commande->getId(),
            'statut' => $paiement->getStatut(),
            'methode' => $paiement->getMethode(),
            'reference' => $paiement->getReference(),
            'updatedAt' => $paiement->getUpdatedAt()->format(DATE_ATOM),
            'payload' => $paiement->getPayload(),
        ]);
    }

    private function requireClient(): Client
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Auth requise');
        }
        
        $client = $user->getClient();
        if (!$client) {
            throw $this->createAccessDeniedException('Profil client requis');
        }
        
        return $client;
    }
}