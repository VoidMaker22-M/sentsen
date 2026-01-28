<?php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\SousCommande;
use App\Entity\Livreur;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Service pour créer et gérer les notifications
 * + Envoyer des notifications push via FCM
 */

class NotificationService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FcmService $fcmService,
        private readonly LoggerInterface $logger
    ) {}

    /********************************************************************************************
     * Crée une notification pour un utilisateur
     * ET envoie une notification push si l'utilisateur a un token FCM
     * 
     * ✅ CORRIGÉ : Merge automatique du User s'il est detached
     * 
     * PROBLÈME RÉSOLU :
     * Après un $em->clear() dans le controller, le User devient "detached" (non géré par Doctrine).
     * Quand on crée une notification avec ce User detached, Doctrine refuse de flush avec :
     * "A new entity was found through the relationship 'App\Entity\NotificationUser'"
     * 
     * SOLUTION :
     * Si le User n'est pas "managed" par Doctrine, on fait un merge() pour le réattacher.
     * merge() retourne une copie "managed" du User sans créer de doublon en BDD.
    *******************************************************************************************/
    public function createNotification(
        User $user,
        string $type,
        string $title,
        string $message,
        ?array $additionalData = null
    ): Notification {
        // ✅ CRITIQUE : Merger le user s'il est detached (après clear())
        // 
        // contains() vérifie si l'entité est "managed" par l'EntityManager
        // Si elle ne l'est pas (detached après clear()), on fait merge()
        if (!$this->entityManager->contains($user)) {
            $this->logger->debug('🔄 User is detached, merging back into EntityManager', [
                'user_id' => $user->getId(),
            ]);
            $user = $this->entityManager->find(User::class, $user->getId());
        }

        // 1️⃣ CRÉER LA NOTIFICATION EN BASE
        $notification = new Notification();
        $notification->setUser($user);
        $notification->setType($type);
        $notification->setTitle($title);
        $notification->setMessage($message);
        $notification->setPayload($additionalData);
        $notification->setIsRead(false);

        $this->entityManager->persist($notification);
        $this->entityManager->flush();

        $this->logger->info('📝 Notification créée en base', [
            'user_id' => $user->getId(),
            'type' => $type,
            'title' => $title,
        ]);

        // 2️⃣ ENVOYER UNE NOTIFICATION PUSH FCM
        $this->sendPushNotification($user, $notification, $type, $title, $message, $additionalData);

        return $notification;
    }

    /**********************************************************************************/
    //=============== Envoie une notification push FCM à l'utilisateur ================
    /*********************************************************************************/
    private function sendPushNotification(
        User $user,
        Notification $notification,
        string $type,
        string $title,
        string $message,
        ?array $additionalData
    ): void {
        $fcmToken = $user->getFcmToken();

        if (empty($fcmToken)) {
            $this->logger->debug('⚠️ Utilisateur sans token FCM, push non envoyé', [
                'user_id' => $user->getId(),
            ]);
            return;
        }

        if (!$this->fcmService->isEnabled()) {
            $this->logger->warning('⚠️ FCM désactivé, push non envoyé');
            return;
        }

        $fcmData = [
            'notificationId' => (string)$notification->getId(),
            'type' => $type,
            'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
        ];

        if ($additionalData && !empty($additionalData)) {
            foreach ($additionalData as $key => $value) {
                $fcmData[$key] = (string)$value;
            }
        }

        $success = $this->fcmService->sendNotification(
            $fcmToken,
            $title,
            $message,
            $fcmData
        );

        if ($success) {
            $this->logger->info('✅ Push FCM envoyé', [
                'user_id' => $user->getId(),
                'title' => $title,
            ]);
        } else {
            $this->logger->error('❌ Échec envoi push FCM', [
                'user_id' => $user->getId(),
                'title' => $title,
            ]);
        }
    }

    // ==========================================
    // MÉTHODES EXISTANTES (inchangées)
    // ==========================================

    public function notifyOrderCreated(User $user, int $orderId, string $orderTotal): void
    {
        $this->createNotification(
            $user,
            'ORDER',
            'Commande créée',
            "Votre commande #$orderId d'un montant de $orderTotal a été créée avec succès",
            ['orderId' => $orderId, 'total' => $orderTotal]
        );
    }

    public function notifyOrderStatusChanged(User $user, int $orderId, string $status): void
    {
        $statusMessages = [
            'A_VALIDER' => 'En attente de validation',
            'VALIDEE' => 'Commande validée',
            'EN_PREPARATION' => 'Votre commande est en cours de préparation',
            'PRETE' => 'Votre commande est prête',
            'EN_LIVRAISON' => 'Votre commande est en cours de livraison',
            'LIVREE' => 'Votre commande a été livrée avec succès',
            'ANNULEE' => 'Votre commande a été annulée',
        ];

        $message = $statusMessages[$status] ?? "Le statut de votre commande #$orderId a changé";

        $this->createNotification(
            $user,
            'ORDER',
            'Mise à jour de commande',
            $message,
            ['orderId' => $orderId, 'status' => $status]
        );
    }

    public function notifyDeliveryStatus(User $user, int $orderId, string $status): void
    {
        $statusMessages = [
            'ASSIGNED' => 'Un livreur a été assigné à votre commande',
            'PICKED_UP' => 'Votre commande a été récupérée par le livreur',
            'IN_TRANSIT' => 'Votre commande est en cours de livraison',
            'DELIVERED' => 'Votre commande a été livrée',
        ];

        $message = $statusMessages[$status] ?? "Mise à jour de livraison pour la commande #$orderId";

        $this->createNotification(
            $user,
            'DELIVERY',
            'Mise à jour de livraison',
            $message,
            ['orderId' => $orderId, 'deliveryStatus' => $status]
        );
    }

    public function notifyPaymentStatus(User $user, int $orderId, string $status, string $amount): void
    {
        $statusMessages = [
            'SUCCESS' => "Votre paiement de $amount a été confirmé",
            'FAILED' => "Le paiement de $amount a échoué",
            'PENDING' => "Votre paiement de $amount est en cours de traitement",
        ];

        $message = $statusMessages[$status] ?? "Mise à jour de paiement pour la commande #$orderId";

        $this->createNotification(
            $user,
            'PAYMENT',
            'Paiement',
            $message,
            ['orderId' => $orderId, 'paymentStatus' => $status, 'amount' => $amount]
        );
    }

    public function notifyPromotion(User $user, string $title, string $message, ?array $promoData = null): void
    {
        $this->createNotification(
            $user,
            'PROMOTION',
            $title,
            $message,
            $promoData
        );
    }

    public function notifySystem(User $user, string $title, string $message, ?array $systemData = null): void
    {
        $this->createNotification(
            $user,
            'SYSTEM',
            $title,
            $message,
            $systemData
        );
    }

    /*******************************************************************************/ 
    //========================  NOTIFICATIONS POUR APP CLIENT ======================
    /******************************************************************************/

    public function notifyClientPreparationStarted(User $clientUser, SousCommande $sousCommande): void
    {
        $enseigne = $sousCommande->getEnseigne();
        
        $this->createNotification(
            $clientUser,
            'ORDER',
            'Préparation commencée',
            "{$enseigne->getTradeName()} a commencé la préparation de votre commande",
            [
                'commandeId' => $sousCommande->getCommande()->getId(),
                'sousCommandeId' => $sousCommande->getId(),
                'enseigneId' => $enseigne->getId(),
                'enseigneName' => $enseigne->getTradeName(),
                'action' => 'PREPARATION_STARTED',
            ]
        );
    }

    public function notifyClientOrderReady(User $clientUser, SousCommande $sousCommande): void
    {
        $enseigne = $sousCommande->getEnseigne();
        
        $this->createNotification(
            $clientUser,
            'ORDER',
            'Commande prête',
            "Votre commande chez {$enseigne->getTradeName()} est prête",
            [
                'commandeId' => $sousCommande->getCommande()->getId(),
                'sousCommandeId' => $sousCommande->getId(),
                'enseigneId' => $enseigne->getId(),
                'enseigneName' => $enseigne->getTradeName(),
                'action' => 'ORDER_READY',
            ]
        );
    }

    public function notifyClientDriverAssigned(User $clientUser, int $commandeId): void
    {
        $this->createNotification(
            $clientUser,
            'DELIVERY',
            'Livreur assigné',
            "Un livreur a été assigné à votre commande",
            [
                'commandeId' => $commandeId,
                'action' => 'DRIVER_ASSIGNED',
            ]
        );
    }

    public function notifyClientPickedUp(User $clientUser, SousCommande $sousCommande): void
    {
        $enseigne = $sousCommande->getEnseigne();
        
        $this->createNotification(
            $clientUser,
            'DELIVERY',
            'Commande récupérée',
            "Commande récupérée à {$enseigne->getTradeName()}",
            [
                'commandeId' => $sousCommande->getCommande()->getId(),
                'sousCommandeId' => $sousCommande->getId(),
                'enseigneId' => $enseigne->getId(),
                'enseigneName' => $enseigne->getTradeName(),
                'action' => 'PICKED_UP',
            ]
        );
    }

    public function notifyClientDriverEnRoute(User $clientUser, int $commandeId): void
    {
        $this->createNotification(
            $clientUser,
            'DELIVERY',
            'Livreur en route',
            "Le livreur est en route vers vous",
            [
                'commandeId' => $commandeId,
                'action' => 'DRIVER_EN_ROUTE',
            ]
        );
    }

    public function notifyClientDriverWaiting(User $clientUser, int $commandeId): void
    {
        $this->createNotification(
            $clientUser,
            'DELIVERY',
            'Livreur arrivé',
            "Le livreur vous attend",
            [
                'commandeId' => $commandeId,
                'action' => 'DRIVER_WAITING',
            ]
        );
    }

    public function notifyClientOrderDelivered(User $clientUser, int $commandeId): void
    {
        $this->createNotification(
            $clientUser,
            'DELIVERY',
            'Commande livrée',
            "Votre commande a été livrée",
            [
                'commandeId' => $commandeId,
                'action' => 'ORDER_DELIVERED',
            ]
        );
    }

    public function notifyClientPaymentReceived(User $clientUser, int $commandeId, string $amount): void
    {
        $this->createNotification(
            $clientUser,
            'PAYMENT',
            'Paiement reçu',
            "Votre paiement de {$amount} a été reçu",
            [
                'commandeId' => $commandeId,
                'amount' => $amount,
                'action' => 'PAYMENT_RECEIVED',
            ]
        );
    }

    /*******************************************************************************/ 
    //========================  NOTIFICATIONS POUR APP DRIVER ======================
    /******************************************************************************/

    public function notifyDriverNewMissionAvailable(Livreur $livreur): void
    {
        $user = $livreur->getUser();
        
        $this->createNotification(
            $user,
            'MISSION',
            'Nouvelle mission',
            "Une nouvelle mission est disponible",
            [
                'action' => 'NEW_MISSION_AVAILABLE',
                'livreurId' => $livreur->getId(),
            ]
        );
    }

    public function notifyDriverMissionAssigned(Livreur $livreur, int $missionId): void
    {
        $user = $livreur->getUser();
        
        $this->createNotification(
            $user,
            'MISSION',
            'Mission assignée',
            "La mission #{$missionId} vous a été assignée",
            [
                'missionId' => $missionId,
                'action' => 'MISSION_ASSIGNED',
                'livreurId' => $livreur->getId(),
            ]
        );
    }

    public function notifyDriverOrderReady(Livreur $livreur, SousCommande $sousCommande): void
    {
        $user = $livreur->getUser();
        $enseigne = $sousCommande->getEnseigne();
        
        $this->createNotification(
            $user,
            'MISSION',
            'Commande prête',
            "{$enseigne->getTradeName()} a marqué la commande comme prête",
            [
                'sousCommandeId' => $sousCommande->getId(),
                'commandeId' => $sousCommande->getCommande()->getId(),
                'enseigneId' => $enseigne->getId(),
                'enseigneName' => $enseigne->getTradeName(),
                'action' => 'ORDER_READY_FOR_PICKUP',
            ]
        );
    }

    public function notifyDriverNewPickupPoint(Livreur $livreur, SousCommande $sousCommande): void
    {
        $user = $livreur->getUser();
        $enseigne = $sousCommande->getEnseigne();
    
        $this->createNotification(
            $user,
            'MISSION',
            'Nouveau point ajouté',
            "Nouveau point de collecte : {$enseigne->getTradeName()}",
            [
                'sousCommandeId' => $sousCommande->getId(),
                'commandeId' => $sousCommande->getCommande()->getId(),
                'enseigneId' => $enseigne->getId(),
                'enseigneName' => $enseigne->getTradeName(),
                'action' => 'NEW_PICKUP_POINT_ADDED',
            ]
        );
    }

    public function notifyDriverRouteUpdated(Livreur $livreur, int $commandeId, int $remainingPoints): void
    {
        $user = $livreur->getUser();
        
        $message = $remainingPoints === 1 
            ? "Itinéraire mis à jour : 1 point restant"
            : "Itinéraire mis à jour : {$remainingPoints} points restants";
        
        $this->createNotification(
            $user,
            'MISSION',
            'Itinéraire optimisé',
            $message,
            [
                'commandeId' => $commandeId,
                'remainingPoints' => $remainingPoints,
                'action' => 'ROUTE_UPDATED',
            ]
        );
    }

    public function notifyDriverPickupConfirmed(Livreur $livreur, SousCommande $sousCommande): void
    {
        $user = $livreur->getUser();
        $enseigne = $sousCommande->getEnseigne();
        
        $this->createNotification(
            $user,
            'PICKUP',
            'Récupération confirmée',
            "Récupération des produits de {$enseigne->getTradeName()} confirmée",
            [
                'sousCommandeId' => $sousCommande->getId(),
                'commandeId' => $sousCommande->getCommande()->getId(),
                'enseigneId' => $enseigne->getId(),
                'enseigneName' => $enseigne->getTradeName(),
                'action' => 'PICKUP_CONFIRMED',
            ]
        );
    }

    public function notifyDriverAllPickedUpGoToClient(Livreur $livreur, int $commandeId, int $pickupCount): void
    {
        $user = $livreur->getUser();
        
        $this->createNotification(
            $user,
            'MISSION',
            'Tout récupéré',
            "Tous les produits ont été récupérés ({$pickupCount}). Dirigez-vous chez le client",
            [
                'commandeId' => $commandeId,
                'pickupCount' => $pickupCount,
                'action' => 'ALL_PICKED_UP_GO_TO_CLIENT',
            ]
        );
    }

    public function notifyDriverDeliveryConfirmed(Livreur $livreur, int $commandeId): void
    {
        $user = $livreur->getUser();
        
        $this->createNotification(
            $user,
            'DELIVERY',
            'Livraison confirmée',
            "Remise au client confirmée",
            [
                'commandeId' => $commandeId,
                'action' => 'DELIVERY_CONFIRMED',
            ]
        );
    }

    public function notifyDriverCashPaymentToDeposit(Livreur $livreur, int $commandeId, string $amount, string $accountNumber): void
    {
        $user = $livreur->getUser();
        
        $this->createNotification(
            $user,
            'PAYMENT',
            'Paiement en liquide',
            "Le client a payé {$amount} à la livraison. Déposez le montant au numéro {$accountNumber}",
            [
                'commandeId' => $commandeId,
                'amount' => $amount,
                'accountNumber' => $accountNumber,
                'action' => 'CASH_PAYMENT_TO_DEPOSIT',
            ]
        );
    }

    /*********************************************************************************/ 
    //========================  NOTIFICATIONS POUR APP MARCHAND ======================
    /********************************************************************************/

    public function notifyMerchantNewOrder(User $merchantUser, SousCommande $sousCommande): void
    {
        $commande = $sousCommande->getCommande();
        
        $this->createNotification(
            $merchantUser,
            'ORDER',
            'Nouvelle commande',
            "Nouvelle commande disponible #{$sousCommande->getId()}",
            [
                'sousCommandeId' => $sousCommande->getId(),
                'commandeId' => $commande->getId(),
                'action' => 'NEW_ORDER',
            ]
        );
    }

    public function notifyMerchantDriverEnRoute(User $merchantUser, SousCommande $sousCommande, Livreur $livreur): void
    {
        $this->createNotification(
            $merchantUser,
            'PICKUP',
            'Livreur en route',
            "Le livreur est en route pour récupérer la commande #{$sousCommande->getId()}",
            [
                'sousCommandeId' => $sousCommande->getId(),
                'commandeId' => $sousCommande->getCommande()->getId(),
                'livreurId' => $livreur->getId(),
                'action' => 'DRIVER_EN_ROUTE',
            ]
        );
    }

    public function notifyMerchantDriverArrivedForPickup(
        User $merchantUser,
        SousCommande $sousCommande
    ): void {
        $this->createNotification(
            $merchantUser,
            'PICKUP',
            'Livreur arrivé',
            "Le livreur est arrivé pour récupérer la commande #{$sousCommande->getId()}",
            [
                'sousCommandeId' => $sousCommande->getId(),
                'commandeId' => $sousCommande->getCommande()->getId(),
                'action' => 'DRIVER_ARRIVED_FOR_PICKUP',
            ]
        );
    }

    public function notifyMerchantHandoverConfirmed(User $merchantUser, SousCommande $sousCommande): void
    {
        $this->createNotification(
            $merchantUser,
            'PICKUP',
            'Remise confirmée',
            "Remise au livreur confirmée pour la commande #{$sousCommande->getId()}",
            [
                'sousCommandeId' => $sousCommande->getId(),
                'commandeId' => $sousCommande->getCommande()->getId(),
                'action' => 'HANDOVER_CONFIRMED',
            ]
        );
    }

    public function notifyMerchantDeliveryCompleted(User $merchantUser, SousCommande $sousCommande, string $amount): void
    {
        $this->createNotification(
            $merchantUser,
            'DELIVERY',
            'Livraison terminée',
            "Livraison terminée. Vous recevrez bientôt le virement de {$amount}",
            [
                'sousCommandeId' => $sousCommande->getId(),
                'commandeId' => $sousCommande->getCommande()->getId(),
                'amount' => $amount,
                'action' => 'DELIVERY_COMPLETED',
            ]
        );
    }

    public function notifyMerchantTransferCompleted(User $merchantUser, SousCommande $sousCommande, string $amount, string $reference): void
    {
        $this->createNotification(
            $merchantUser,
            'PAYMENT',
            'Virement effectué',
            "Virement de {$amount} effectué. Référence: {$reference}",
            [
                'sousCommandeId' => $sousCommande->getId(),
                'commandeId' => $sousCommande->getCommande()->getId(),
                'amount' => $amount,
                'reference' => $reference,
                'action' => 'TRANSFER_COMPLETED',
            ]
        );
    }

    // ==========================================
    // MÉTHODES UTILITAIRES (inchangées)
    // ==========================================

    public function markAllAsRead(User $user): int
    {
        $qb = $this->entityManager->createQueryBuilder();
        
        return $qb->update(Notification::class, 'n')
            ->set('n.isRead', ':isRead')
            ->where('n.user = :user')
            ->andWhere('n.isRead = :currentlyUnread')
            ->setParameter('isRead', true)
            ->setParameter('user', $user)
            ->setParameter('currentlyUnread', false)
            ->getQuery()
            ->execute();
    }

    public function cleanOldNotifications(): int
    {
        $thirtyDaysAgo = new \DateTimeImmutable('-30 days');
        
        $qb = $this->entityManager->createQueryBuilder();
        
        return $qb->delete(Notification::class, 'n')
            ->where('n.isRead = :isRead')
            ->andWhere('n.createdAt < :date')
            ->setParameter('isRead', true)
            ->setParameter('date', $thirtyDaysAgo)
            ->getQuery()
            ->execute();
    }
}