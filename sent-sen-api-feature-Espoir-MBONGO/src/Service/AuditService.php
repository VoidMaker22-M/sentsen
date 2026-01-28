<?php

namespace App\Service;

use App\Entity\EventLog;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Service d'audit pour logger toutes les actions importantes
 * Permet de tracer les actions des utilisateurs et des processus système
 */
class AuditService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private RequestStack $requestStack
    ) {}

    /**
     * Log une action dans l'audit
     *
     * @param User|null $actor L'acteur de l'action (null pour les processus système)
     * @param string $action L'action effectuée
     * @param string $entityType Le type d'entité concernée
     * @param string|int $entityId L'ID de l'entité
     * @param array $metadata Métadonnées additionnelles
     * @return EventLog Le log créé
     */
    public function log(?User $actor, string $action, string $entityType, string|int $entityId, array $metadata = []): EventLog
    {
        $eventLog = new EventLog();
        $eventLog->setActor($actor);
        $eventLog->setAction($action);
        $eventLog->setEntityType($entityType);
        $eventLog->setEntityId((int)$entityId);
        $eventLog->setMetadata($metadata);
        
        // Récupération de l'IP depuis la requête courante si disponible
        $request = $this->requestStack->getCurrentRequest();
        if ($request) {
            $eventLog->setIp($request->getClientIp());
        }

        $this->entityManager->persist($eventLog);
        
        return $eventLog;
    }

    /**
     * Log la création d'une commande
     *
     * @param User $client Le client
     * @param int $commandeId L'ID de la commande
     * @param array $metadata Métadonnées additionnelles
     * @return EventLog
     */
    public function logCommandeCreated(User $client, int $commandeId, array $metadata = []): EventLog
    {
        return $this->log($client, 'commande_created', 'Commande', $commandeId, array_merge($metadata, [
            'client_email' => $client->getEmail()
        ]));
    }

    /**
     * Log la validation d'une sous-commande par une enseigne
     *
     * @param User $enseigneUser L'utilisateur enseigne
     * @param int $sousCommandeId L'ID de la sous-commande
     * @param string $statut Le nouveau statut
     * @return EventLog
     */
    public function logSousCommandeStatusChanged(User $enseigneUser, int $sousCommandeId, string $statut): EventLog
    {
        return $this->log($enseigneUser, 'sous_commande_status_changed', 'SousCommande', $sousCommandeId, [
            'new_statut' => $statut,
            'enseigne_email' => $enseigneUser->getEmail()
        ]);
    }

    /**
     * Log l'assignation d'une livraison à un livreur
     *
     * @param User|null $admin L'administrateur qui assigne (peut être null pour auto-assignment)
     * @param int $livraisonId L'ID de la livraison
     * @param User $livreur Le livreur assigné
     * @return EventLog
     */
    public function logLivraisonAssigned(?User $admin, int $livraisonId, User $livreur): EventLog
    {
        return $this->log($admin, 'livraison_assigned', 'Livraison', $livraisonId, [
            'livreur_id' => $livreur->getId(),
            'livreur_email' => $livreur->getEmail(),
            'assigned_by' => $admin ? 'admin' : 'system'
        ]);
    }

    /**
     * Log une mise à jour de statut de livraison
     *
     * @param User $livreur Le livreur
     * @param int $livraisonId L'ID de la livraison
     * @param string $statut Le nouveau statut
     * @param array $metadata Métadonnées additionnelles (position, etc.)
     * @return EventLog
     */
    public function logLivraisonStatusChanged(User $livreur, int $livraisonId, string $statut, array $metadata = []): EventLog
    {
        return $this->log($livreur, 'livraison_status_changed', 'Livraison', $livraisonId, array_merge($metadata, [
            'new_statut' => $statut,
            'livreur_email' => $livreur->getEmail()
        ]));
    }

    /**
     * Log un paiement traité
     *
     * @param User|null $actor L'acteur (null pour webhook)
     * @param int $paiementId L'ID du paiement
     * @param string $statut Le statut du paiement
     * @param string $methode La méthode de paiement
     * @param string|null $reference La référence du paiement
     * @return EventLog
     */
    public function logPaiementProcessed(?User $actor, int $paiementId, string $statut, string $methode, ?string $reference = null): EventLog
    {
        return $this->log($actor, 'paiement_processed', 'Paiement', $paiementId, [
            'statut' => $statut,
            'methode' => $methode,
            'reference' => $reference,
            'processed_by' => $actor ? 'user' : 'webhook'
        ]);
    }

    /**
     * Log une tentative de paiement échouée
     *
     * @param User|null $actor L'acteur
     * @param int $paiementId L'ID du paiement
     * @param string $reason La raison de l'échec
     * @return EventLog
     */
    public function logPaiementFailed(?User $actor, int $paiementId, string $reason): EventLog
    {
        return $this->log($actor, 'paiement_failed', 'Paiement', $paiementId, [
            'reason' => $reason
        ]);
    }

    /**
     * Log une action d'annulation
     *
     * @param User $actor L'acteur
     * @param string $entityType Le type d'entité
     * @param int $entityId L'ID de l'entité
     * @param string $reason La raison de l'annulation
     * @return EventLog
     */
    public function logCancellation(User $actor, string $entityType, int $entityId, string $reason): EventLog
    {
        return $this->log($actor, 'cancelled', $entityType, $entityId, [
            'reason' => $reason
        ]);
    }

    /**
     * Log une action de validation de QR/PIN
     *
     * @param User|null $actor L'acteur (peut être null pour validation automatique)
     * @param int $commandeId L'ID de la commande
     * @param bool $success Si la validation a réussi
     * @return EventLog
     */
    public function logQrPinValidation(?User $actor, int $commandeId, bool $success): EventLog
    {
        return $this->log($actor, 'qr_pin_validation', 'Commande', $commandeId, [
            'success' => $success,
            'validated_by' => $actor ? 'user' : 'system'
        ]);
    }
}
