<?php

namespace App\Service;

use App\Entity\Commande;
use App\Entity\Livraison;
use App\Entity\SousCommande;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Service de vérification de la remise marchand <-> livreur
 * Gère la validation des codes QR et PIN lors de la remise des commandes
 * 
 * SYSTÈME MULTI-POINTS DYNAMIQUE :
 * - Cherche la livraison via la COMMANDE (toutes sous-commandes partagent la même livraison)
 * - Après chaque récupération : recalcule l'itinéraire optimal depuis position actuelle
 * - Priorité aux points PRÊTS, puis plus proche voisin
 */
class DriverVerificationService
{
    public function __construct(
        private EntityManagerInterface $em,
        private LoggerInterface $logger,
        private AuditService $auditService,
        private NotificationService $notificationService,
        private DistanceCalculatorService $distanceCalculator
    ) {}

    /***************************************************************
     * Vérifie et valide la remise d'une sous-commande au livreur
    ****************************************************************/
    public function verifyAndHandover(
        SousCommande $sousCommande,
        ?string $qrCode,
        ?string $pinCode,
        User $merchantUser
    ): array {
        // 1. Vérifications préliminaires
        $preliminaryCheck = $this->checkPreliminaryConditions($sousCommande, $qrCode, $pinCode);
        if (!$preliminaryCheck['success']) {
            return $preliminaryCheck;
        }

        // ✅ Récupérer la livraison via la commande
        $livraison = $this->findActiveLivraisonForCommande($sousCommande->getCommande());

        // 2. Vérifier l'expiration des codes
        if ($livraison->arePickupCodesExpired()) {
            $this->logger->warning('[VERIFICATION] Codes expired', [
                'livraison_id' => $livraison->getId(),
                'expired_at' => $livraison->getPickupCodeExpiresAt()?->format('Y-m-d H:i:s'),
            ]);

            return [
                'success' => false,
                'message' => 'Les codes ont expiré. Demandez au livreur de régénérer les codes.',
                'error_code' => 'CODES_EXPIRED',
            ];
        }

        // 3. Vérifier le nombre de tentatives
        if ($livraison->getPickupAttempts() >= 5) {
            $this->logger->warning('[VERIFICATION] Too many attempts', [
                'livraison_id' => $livraison->getId(),
                'attempts' => $livraison->getPickupAttempts(),
            ]);

            return [
                'success' => false,
                'message' => 'Trop de tentatives échouées. Contactez le support.',
                'error_code' => 'TOO_MANY_ATTEMPTS',
            ];
        }

        // 4. Vérifier les codes
        $verificationResult = $this->verifyPickupCodes($livraison, $qrCode, $pinCode);
        
        if (!$verificationResult['success']) {
            // Incrémenter les tentatives en cas d'échec
            $livraison->incrementPickupAttempts();
            $this->em->flush();

            $this->logger->warning('[VERIFICATION] Code verification failed', [
                'livraison_id' => $livraison->getId(),
                'sous_commande_id' => $sousCommande->getId(),
                'attempts' => $livraison->getPickupAttempts(),
                'method' => $verificationResult['method'] ?? 'unknown',
            ]);

            return $verificationResult;
        }

        // 5. Validation réussie - Effectuer la remise
        return $this->processSuccessfulHandover($sousCommande, $livraison, $verificationResult['method'], $merchantUser);
    }

    // ==================== RECHERCHE LIVRAISON ====================

    /*********************************************************************
     * Trouve la livraison active pour une commande
     * Cherche dans toutes les sous-commandes de la commande
    **********************************************************************/
    private function findActiveLivraisonForCommande(Commande $commande): ?Livraison
    {
        $this->logger->info('[VERIFICATION] Searching for active livraison', [
            'commande_id' => $commande->getId(),
            'sous_commandes_count' => count($commande->getSousCommandes()),
        ]);

        foreach ($commande->getSousCommandes() as $sousCommande) {
            $livraison = $sousCommande->getLivraison();
            
            if ($livraison && in_array($livraison->getStatut(), [
                'A_AFFECTER',
                'ASSIGNEE',
                'RECUPEREE',
                'EN_ROUTE_CLIENT',
                'EN_ATTENTE_CLIENT'
            ])) {
                $this->logger->info('[VERIFICATION] ✅ Found ACTIVE livraison for commande', [
                    'commande_id' => $commande->getId(),
                    'livraison_id' => $livraison->getId(),
                    'livraison_status' => $livraison->getStatut(),
                    'found_via_sous_commande_id' => $sousCommande->getId(),
                ]);
                
                return $livraison;
            }
        }

        $this->logger->error('[VERIFICATION] ❌ No active livraison found for commande', [
            'commande_id' => $commande->getId(),
            'sous_commandes_count' => count($commande->getSousCommandes()),
        ]);

        return null;
    }

    // ==================== VÉRIFICATIONS PRÉLIMINAIRES ====================

    /***********************************************************************
     * Vérifie les conditions préliminaires
    ************************************************************************/
    private function checkPreliminaryConditions(
        SousCommande $sousCommande,
        ?string $qrCode,
        ?string $pinCode
    ): array {
        // Vérifier qu'au moins un code est fourni
        if (empty($qrCode) && empty($pinCode)) {
            return [
                'success' => false,
                'message' => 'Veuillez fournir un code QR ou un code PIN.',
                'error_code' => 'NO_CODE_PROVIDED',
            ];
        }

        // Vérifier le statut de la sous-commande
        if ($sousCommande->getStatut() !== 'PRETE') {
            return [
                'success' => false,
                'message' => 'La commande doit être marquée comme prête avant la remise.',
                'error_code' => 'INVALID_STATUS',
                'current_status' => $sousCommande->getStatut(),
            ];
        }

        $this->logger->info('[VERIFICATION] Checking preliminary conditions', [
            'sous_commande_id' => $sousCommande->getId(),
            'sous_commande_status' => $sousCommande->getStatut(),
            'commande_id' => $sousCommande->getCommande()->getId(),
        ]);

        $livraison = $this->findActiveLivraisonForCommande($sousCommande->getCommande());
        
        if (!$livraison) {
            return [
                'success' => false,
                'message' => 'Aucune livraison associée à cette commande.',
                'error_code' => 'NO_DELIVERY',
            ];
        }

        // Vérifier qu'un livreur est assigné
        if (!$livraison->getLivreur()) {
            return [
                'success' => false,
                'message' => 'Aucun livreur n\'est assigné à cette livraison.',
                'error_code' => 'NO_DRIVER',
            ];
        }

        // Vérifier que les codes ont été générés
        if (empty($livraison->getPickupQrCode()) && empty($livraison->getPickupPinCode())) {
            return [
                'success' => false,
                'message' => 'Le livreur n\'a pas encore généré ses codes de récupération.',
                'error_code' => 'NO_CODES_GENERATED',
            ];
        }

        // Vérifier que cette sous-commande spécifique n'a pas déjà été récupérée
        if ($sousCommande->isRecuperee()) {
            return [
                'success' => false,
                'message' => 'Cette commande a déjà été récupérée.',
                'error_code' => 'ALREADY_VERIFIED',
            ];
        }

        return ['success' => true];
    }

    // ==================== VÉRIFICATION CODES ====================

    /******************************************************
     * Vérifie les codes QR ou PIN
    *******************************************************/
    private function verifyPickupCodes(
        Livraison $livraison,
        ?string $qrCode,
        ?string $pinCode
    ): array {
        $this->logger->info('[VERIFICATION] Verifying pickup codes', [
            'livraison_id' => $livraison->getId(),
            'has_qr_code' => !empty($qrCode),
            'has_pin_code' => !empty($pinCode),
            'expected_qr_exists' => !empty($livraison->getPickupQrCode()),
            'expected_pin_exists' => !empty($livraison->getPickupPinCode()),
        ]);

        // Vérifier le QR Code si fourni
        if (!empty($qrCode)) {
            if ($this->verifyQrCode($livraison, $qrCode)) {
                $this->logger->info('[VERIFICATION] ✅ QR Code valid');
                return [
                    'success' => true,
                    'method' => 'qr_code',
                ];
            } else {
                $this->logger->warning('[VERIFICATION] ❌ QR Code invalid');
            }
        }

        // Vérifier le PIN Code si fourni
        if (!empty($pinCode)) {
            if ($this->verifyPinCode($livraison, $pinCode)) {
                $this->logger->info('[VERIFICATION] ✅ PIN Code valid');
                return [
                    'success' => true,
                    'method' => 'pin_code',
                ];
            } else {
                $this->logger->warning('[VERIFICATION] ❌ PIN Code invalid');
            }
        }

        // Aucun code ne correspond
        return [
            'success' => false,
            'message' => 'Code invalide. Vérifiez le code et réessayez.',
            'error_code' => 'INVALID_CODE',
            'method' => !empty($qrCode) ? 'qr_code' : 'pin_code',
        ];
    }

    private function verifyQrCode(Livraison $livraison, string $qrCode): bool
    {
        $expectedQrCode = $livraison->getPickupQrCode();
        
        if (empty($expectedQrCode)) {
            return false;
        }

        return hash_equals($expectedQrCode, $qrCode);
    }

    private function verifyPinCode(Livraison $livraison, string $pinCode): bool
    {
        $expectedPinCode = $livraison->getPickupPinCode();
        
        if (empty($expectedPinCode)) {
            return false;
        }

        $normalizedInput = preg_replace('/\s+/', '', $pinCode);
        $normalizedExpected = preg_replace('/\s+/', '', $expectedPinCode);

        return hash_equals($normalizedExpected, $normalizedInput);
    }

    // ==================== TRAITEMENT REMISE RÉUSSIE ====================

    /************************************************************
     * Traite une remise réussie
     * 
     * Recalcule l'itinéraire après chaque récupération
    *************************************************************/
    private function processSuccessfulHandover(
        SousCommande $sousCommande,
        Livraison $livraison,
        string $method,
        User $merchantUser
    ): array {
        try {
            $this->logger->info('[VERIFICATION] Processing successful handover', [
                'sous_commande_id' => $sousCommande->getId(),
                'livraison_id' => $livraison->getId(),
                'method' => $method,
            ]);

            $commande = $sousCommande->getCommande();
            $oldSousCommandeStatut = $sousCommande->getStatut();
            $oldLivraisonStatut = $livraison->getStatut();

            // ✅ Marquer la sous-commande comme récupérée
            $sousCommande->setStatut('REMISE_LIVREUR');
            $sousCommande->setIsRecuperee(true);
            $sousCommande->setRecupereeAt(new \DateTimeImmutable());
            $sousCommande->setUpdatedAt(new \DateTimeImmutable());

            // Vérifier si TOUTES les sous-commandes sont récupérées
            $allRecovered = $this->checkIfAllRecovered($commande);

            // Mettre à jour statut livraison si toutes récupérées
            if ($allRecovered && $livraison->getStatut() === 'ASSIGNEE') {
                $livraison->setStatut('RECUPEREE');
                $this->logger->info('[VERIFICATION] All sous-commandes recovered, updating livraison status');
            }

            // Enregistrer timestamp de récupération (première fois seulement)
            if ($livraison->getPickupAt() === null) {
                $livraison->setPickupAt(new \DateTimeImmutable());
            }

            $livraison->setUpdatedAt(new \DateTimeImmutable());
            $livraison->setPickupAttempts(0);

            // ✅ NOUVEAU : Recalculer l'itinéraire si pas toutes récupérées
            $newRouteCalculated = false;
            if (!$allRecovered) {
                $newRouteCalculated = $this->recalculateRouteAfterPickup($sousCommande, $livraison, $commande);
            }

            $this->em->flush();

            // Logger l'événement
            $this->logger->info('[VERIFICATION] ✅ Handover successful', [
                'livraison_id' => $livraison->getId(),
                'sous_commande_id' => $sousCommande->getId(),
                'method' => $method,
                'merchant_user_id' => $merchantUser->getId(),
                'livreur_id' => $livraison->getLivreur()->getId(),
                'all_recovered' => $allRecovered,
                'new_livraison_status' => $livraison->getStatut(),
                'route_recalculated' => $newRouteCalculated,
            ]);

            // Audit
            $this->auditService->logSousCommandeStatusChanged(
                $merchantUser,
                $sousCommande->getId(),
                'REMISE_LIVREUR'
            );

            // Notifications
            $this->sendHandoverNotifications($sousCommande, $livraison, $commande, $merchantUser, $allRecovered);

            return [
                'success' => true,
                'message' => 'Remise au livreur effectuée avec succès.',
                'method' => $method,
                'verified_at' => (new \DateTimeImmutable())->format(\DateTime::ATOM),
                'all_recovered' => $allRecovered,
                'route_recalculated' => $newRouteCalculated,
                'sous_commande' => [
                    'id' => $sousCommande->getId(),
                    'old_statut' => $oldSousCommandeStatut,
                    'new_statut' => 'REMISE_LIVREUR',
                ],
                'livraison' => [
                    'id' => $livraison->getId(),
                    'old_statut' => $oldLivraisonStatut,
                    'new_statut' => $livraison->getStatut(),
                ],
                'livreur' => [
                    'id' => $livraison->getLivreur()->getId(),
                    'fullName' => $livraison->getLivreur()->getFullName(),
                    'phone' => $livraison->getLivreur()->getUser()->getTelephone(),
                ],
            ];

        } catch (\Exception $e) {
            $this->logger->error('[VERIFICATION] ❌ Handover error', [
                'livraison_id' => $livraison->getId(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => 'Une erreur est survenue lors de la remise.',
                'error_code' => 'HANDOVER_ERROR',
            ];
        }
    }

    // ==================== RECALCUL ITINÉRAIRE ====================

    /***************************************************************
     * Recalcule l'itinéraire après récupération d'un point
     * 
     * Logique :
     * 1. Position actuelle = enseigne où on vient de récupérer
     * 2. Points restants = sous-commandes pas encore récupérées
     * 3. Optimiser avec priorité aux points PRÊTS
     * 4. Mettre à jour ordre_collecte
    ****************************************************************/
    private function recalculateRouteAfterPickup(
        SousCommande $justPickedUp,
        Livraison $livraison,
        Commande $commande
    ): bool {
        try {
            $this->logger->info('[VERIFICATION] Recalculating route after pickup', [
                'livraison_id' => $livraison->getId(),
                'just_picked_up_id' => $justPickedUp->getId(),
            ]);

            // Position actuelle = enseigne où on vient de récupérer
            $currentLat = $justPickedUp->getEnseigne()->getLatitude();
            $currentLng = $justPickedUp->getEnseigne()->getLongitude();

            if (!$currentLat || !$currentLng) {
                $this->logger->warning('[VERIFICATION] Current position has no GPS coordinates');
                return false;
            }

            // Récupérer les sous-commandes PAS ENCORE récupérées
            $remainingSousCommandes = [];
            foreach ($commande->getSousCommandes() as $sc) {
                if ($sc->getLivraison() && 
                    $sc->getLivraison()->getId() === $livraison->getId() &&
                    !$sc->isRecuperee()) {
                    $remainingSousCommandes[] = $sc;
                }
            }

            if (empty($remainingSousCommandes)) {
                $this->logger->info('[VERIFICATION] No remaining points to optimize');
                return false;
            }

            $this->logger->info('[VERIFICATION] Optimizing route', [
                'current_position' => [
                    'lat' => round($currentLat, 6),
                    'lng' => round($currentLng, 6),
                    'enseigne' => $justPickedUp->getEnseigne()->getTradeName(),
                ],
                'remaining_points' => count($remainingSousCommandes),
            ]);

            // Optimiser l'itinéraire depuis la position actuelle
            $optimizedOrder = $this->distanceCalculator->optimizeRouteFromPosition(
                $currentLat,
                $currentLng,
                $remainingSousCommandes,
                false // isFirstPoint = false (on a déjà récupéré le premier)
            );

            if (empty($optimizedOrder)) {
                return false;
            }

            // Appliquer le nouvel ordre aux sous-commandes restantes
            $this->applyNewOrder($commande, $optimizedOrder, count($commande->getSousCommandes()) - count($remainingSousCommandes) + 1);

            $this->logger->info('[VERIFICATION] ✅ Route recalculated successfully', [
                'livraison_id' => $livraison->getId(),
                'new_optimized_order' => $optimizedOrder,
            ]);

            // Notifier le livreur du nouvel itinéraire
            $this->notificationService->notifyDriverRouteUpdated(
                $livraison->getLivreur(),
                $commande->getId(),
                count($remainingSousCommandes)
            );

            return true;

        } catch (\Exception $e) {
            $this->logger->error('[VERIFICATION] Failed to recalculate route', [
                'livraison_id' => $livraison->getId(),
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /***********************************************************
     * Applique le nouvel ordre aux sous-commandes
    ************************************************************/
    private function applyNewOrder(Commande $commande, array $orderedIds, int $startIndex): void
    {
        foreach ($orderedIds as $index => $scId) {
            foreach ($commande->getSousCommandes() as $sc) {
                if ($sc->getId() === $scId) {
                    $sc->setOrdreCollecte($startIndex + $index);
                    break;
                }
            }
        }
    }

    // ==================== UTILITAIRES ====================

    /*******************************************************
     * Vérifie si toutes les sous-commandes sont récupérées
    ********************************************************/
    private function checkIfAllRecovered(Commande $commande): bool
    {
        foreach ($commande->getSousCommandes() as $sc) {
            // Si une sous-commande avec livraison n'est pas récupérée
            if ($sc->getLivraison() && !$sc->isRecuperee()) {
                return false;
            }
        }
        return true;
    }

    /**************************************************
     * Envoie les notifications après remise
    **************************************************/
    private function sendHandoverNotifications(
        SousCommande $sousCommande,
        Livraison $livraison,
        Commande $commande,
        User $merchantUser,
        bool $allRecovered
    ): void {
        $livreur = $livraison->getLivreur();
        $clientUser = $commande->getClient()->getUser();

        // Notification marchand
        $this->notificationService->notifyMerchantHandoverConfirmed(
            $merchantUser,
            $sousCommande
        );

        // Notification livreur
        $this->notificationService->notifyDriverPickupConfirmed(
            $livreur,
            $sousCommande
        );

        // Notification client
        $this->notificationService->notifyClientPickedUp(
            $clientUser,
            $sousCommande
        );

        // Si toutes récupérées
        if ($allRecovered) {
            $this->notificationService->notifyClientDriverEnRoute(
                $clientUser,
                $commande->getId()
            );
            
            $this->notificationService->notifyDriverAllPickedUpGoToClient(
                $livreur,
                $commande->getId(),
                count($commande->getSousCommandes())
            );
        }
    }

    // ==================== MÉTHODES PUBLIQUES ====================

    public function findLivraisonByQrCode(string $qrCode): ?Livraison
    {
        return $this->em->getRepository(Livraison::class)
            ->findOneBy(['pickupQrCode' => $qrCode]);
    }

    public function findLivraisonByPinCode(string $pinCode): ?Livraison
    {
        $normalizedPin = preg_replace('/\s+/', '', $pinCode);
        
        return $this->em->getRepository(Livraison::class)
            ->findOneBy(['pickupPinCode' => $normalizedPin]);
    }

    public function canMerchantHandover(SousCommande $sousCommande, User $merchantUser): bool
    {
        $enseigne = $merchantUser->getEnseigne();
        if (!$enseigne) {
            return false;
        }

        return $sousCommande->getEnseigne()->getId() === $enseigne->getId();
    }

    public function checkAllSubOrdersRecovered(int $commandeId): array
    {
        $qb = $this->em->createQueryBuilder();
        
        $totalCount = $qb->select('COUNT(sc.id)')
            ->from(SousCommande::class, 'sc')
            ->leftJoin('sc.commande', 'c')
            ->where('c.id = :commandeId')
            ->setParameter('commandeId', $commandeId)
            ->getQuery()
            ->getSingleScalarResult();

        $qb2 = $this->em->createQueryBuilder();
        $recoveredCount = $qb2->select('COUNT(sc.id)')
            ->from(SousCommande::class, 'sc')
            ->leftJoin('sc.commande', 'c')
            ->where('c.id = :commandeId')
            ->andWhere('sc.isRecuperee = true')
            ->setParameter('commandeId', $commandeId)
            ->getQuery()
            ->getSingleScalarResult();

        return [
            'all_recovered' => ($totalCount > 0 && $recoveredCount === $totalCount),
            'recovered_count' => (int)$recoveredCount,
            'total_count' => (int)$totalCount,
        ];
    }

    public function startDeliveryToClient(int $commandeId, int $livreurId): array
    {
        try {
            $qb = $this->em->createQueryBuilder();
            $commande = $qb->select('c')
                ->from(Commande::class, 'c')
                ->where('c.id = :commandeId')
                ->setParameter('commandeId', $commandeId)
                ->getQuery()
                ->getOneOrNullResult();

            if (!$commande) {
                return [
                    'success' => false,
                    'updated_count' => 0,
                    'message' => 'Commande non trouvée.',
                ];
            }

            $livraison = $this->findActiveLivraisonForCommande($commande);

            if (!$livraison || $livraison->getLivreur()->getId() !== $livreurId) {
                return [
                    'success' => false,
                    'updated_count' => 0,
                    'message' => 'Livraison non trouvée ou non assignée à ce livreur.',
                ];
            }

            $livraison->setStatut('EN_ROUTE_CLIENT');
            $livraison->setUpdatedAt(new \DateTimeImmutable());

            $this->em->flush();

            $this->logger->info('Démarrage livraison vers client', [
                'commande_id' => $commandeId,
                'livraison_id' => $livraison->getId(),
                'livreur_id' => $livreurId,
            ]);

            // Notifications
            $clientUser = $commande->getClient()->getUser();
            $livreur = $livraison->getLivreur();

            $this->notificationService->notifyClientDriverEnRoute(
                $clientUser,
                $commandeId
            );

            $this->notificationService->notifyDriverAllPickedUpGoToClient(
                $livreur,
                $commandeId,
                count($commande->getSousCommandes())
            );

            return [
                'success' => true,
                'updated_count' => 1,
                'message' => "Livraison démarrée vers le client.",
            ];

        } catch (\Exception $e) {
            $this->logger->error('Erreur démarrage livraison client', [
                'commande_id' => $commandeId,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'updated_count' => 0,
                'message' => 'Erreur lors du démarrage de la livraison.',
            ];
        }
    }
}