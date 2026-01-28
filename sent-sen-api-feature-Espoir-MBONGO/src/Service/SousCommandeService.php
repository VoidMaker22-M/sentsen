<?php

namespace App\Service;

use App\Entity\Commande;
use App\Entity\Livraison;
use App\Entity\SousCommande;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * 🎯 Service de gestion des sous-commandes
 * 
 * SYSTÈME MULTI-POINTS DYNAMIQUE :
 * - Distance et véhicule calculés UNE SEULE FOIS avec TOUS les points (fixes)
 * - Seul l'ORDRE de collecte change dynamiquement selon statuts
 * - Premier point FIXE, autres optimisés par proximité + statut
 */
class SousCommandeService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private NotificationService $notificationService,
        private AuditService $auditService,
        private DistanceCalculatorService $distanceCalculator,
        private VehiculeCalculatorService $vehiculeCalculator,
        private LoggerInterface $logger
    ) {}

    /**
     * ✅ Accepter une sous-commande (A_VALIDER → VALIDEE)
     */
    public function accepter(SousCommande $sousCommande, User $enseigneUser): SousCommande
    {
        if ($sousCommande->getStatut() !== 'A_VALIDER') {
            throw new \InvalidArgumentException('Seules les sous-commandes A_VALIDER peuvent être acceptées');
        }

        $sousCommande->setStatut('VALIDEE');
        $sousCommande->setUpdatedAt(new \DateTimeImmutable());

        $this->updateParentCommandeStatus($sousCommande->getCommande());
        $this->auditService->logSousCommandeStatusChanged($enseigneUser, $sousCommande->getId(), 'VALIDEE');
        $this->entityManager->flush();

        return $sousCommande;
    }

    /**
     * ✅ Démarrer la préparation (VALIDEE → EN_PREPARATION)
     */
    public function preparer(SousCommande $sousCommande, int $prepEtaMinutes, User $enseigneUser): SousCommande
    {
        if ($sousCommande->getStatut() !== 'VALIDEE') {
            throw new \InvalidArgumentException('Seules les sous-commandes VALIDEE peuvent être préparées');
        }

        if ($prepEtaMinutes <= 0) {
            throw new \InvalidArgumentException('Le temps de préparation doit être positif');
        }

        $sousCommande->setStatut('EN_PREPARATION');
        $sousCommande->setPrepEtaMinutes($prepEtaMinutes);
        $sousCommande->setUpdatedAt(new \DateTimeImmutable());

        $this->updateParentCommandeStatus($sousCommande->getCommande());
        $this->auditService->logSousCommandeStatusChanged($enseigneUser, $sousCommande->getId(), 'EN_PREPARATION');
        $this->entityManager->flush();

        $clientUser = $sousCommande->getCommande()->getClient()->getUser();
        $this->notificationService->notifyClientPreparationStarted($clientUser, $sousCommande);

        return $sousCommande;
    }

    /**
     * ✅ Marquer comme prête (EN_PREPARATION → PRETE)
     * 
     * IMPORTANT : Crée ou attache une livraison
     * Si création : calcule distance/véhicule avec TOUS les points (FIXE)
     * Si attachement : recalcule SEULEMENT l'ordre de collecte
     */
    public function marquerPrete(SousCommande $sousCommande, User $enseigneUser): SousCommande
    {
        if ($sousCommande->getStatut() !== 'EN_PREPARATION') {
            throw new \InvalidArgumentException('Seules les sous-commandes EN_PREPARATION peuvent être marquées comme prêtes');
        }

        $this->logger->info('[SERVICE] Marking SousCommande as PRETE', [
            'sous_commande_id' => $sousCommande->getId(),
            'commande_id' => $sousCommande->getCommande()->getId(),
        ]);

        $sousCommande->setStatut('PRETE');
        $sousCommande->setUpdatedAt(new \DateTimeImmutable());

        // ✅ Créer ou attacher une livraison
        $this->createOrAttachLivraison($sousCommande);

        $this->updateParentCommandeStatus($sousCommande->getCommande());
        $this->auditService->logSousCommandeStatusChanged($enseigneUser, $sousCommande->getId(), 'PRETE');
        $this->entityManager->flush();

        $this->logger->info('[SERVICE] SousCommande marked as PRETE successfully', [
            'sous_commande_id' => $sousCommande->getId(),
            'livraison_id' => $sousCommande->getLivraison()?->getId(),
        ]);

        // Notifications
        $clientUser = $sousCommande->getCommande()->getClient()->getUser();
        $this->notificationService->notifyClientOrderReady($clientUser, $sousCommande);

        $livraison = $sousCommande->getLivraison();
        if ($livraison && $livraison->getLivreur()) {
            $this->notificationService->notifyDriverNewPickupPoint(
                $livraison->getLivreur(),
                $sousCommande
            );
        }

        return $sousCommande;
    }

    // ==================== GESTION STATUTS ====================

    private function updateParentCommandeStatus(Commande $commande): void
    {
        $sousCommandes = $commande->getSousCommandes();

        $statusCounts = [
            'LIVREE' => 0,
            'RECUPEREE' => 0,
            'REMISE_LIVREUR' => 0,
            'PRETE' => 0,
            'EN_PREPARATION' => 0,
            'VALIDEE' => 0,
            'A_VALIDER' => 0,
        ];

        $total = count($sousCommandes);

        foreach ($sousCommandes as $sc) {
            $status = $sc->getStatut();
            if (isset($statusCounts[$status])) {
                $statusCounts[$status]++;
            }
        }

        $newCommandeStatus = $this->calculateParentStatus($statusCounts, $total);

        if ($commande->getStatut() !== $newCommandeStatus) {
            $oldStatus = $commande->getStatut();
            $commande->setStatut($newCommandeStatus);

            $this->logger->info('[SERVICE] Parent Commande status updated', [
                'commande_id' => $commande->getId(),
                'old_status' => $oldStatus,
                'new_status' => $newCommandeStatus,
            ]);
        }
    }

    private function calculateParentStatus(array $statusCounts, int $total): string
    {
        if ($statusCounts['LIVREE'] === $total) {
            return 'LIVREE';
        }

        if ($statusCounts['RECUPEREE'] > 0 || 
            $statusCounts['LIVREE'] > 0 || 
            $statusCounts['REMISE_LIVREUR'] > 0) {
            return 'EN_LIVRAISON';
        }

        if ($statusCounts['PRETE'] === $total) {
            return 'PRETE';
        }

        if ($statusCounts['EN_PREPARATION'] > 0 || $statusCounts['PRETE'] > 0) {
            return 'EN_PREPARATION';
        }

        if ($statusCounts['VALIDEE'] === $total) {
            return 'VALIDEE';
        }

        return 'A_VALIDER';
    }

    // ==================== GESTION LIVRAISONS ====================

    /**
     * ✅ LOGIQUE PRINCIPALE : Créer ou attacher une livraison
     * 
     * 1. Si sous-commande a déjà livraison → Ne rien faire
     * 2. Chercher livraison active pour cette COMMANDE
     * 3. Si existe → Attacher + Recalculer ORDRE uniquement
     * 4. Sinon → Créer nouvelle avec distance/véhicule FIXES
     */
    private function createOrAttachLivraison(SousCommande $sousCommande): void
    {
        if ($sousCommande->getLivraison()) {
            $this->logger->info('[SERVICE] SousCommande already has a Livraison', [
                'sous_commande_id' => $sousCommande->getId(),
                'livraison_id' => $sousCommande->getLivraison()->getId(),
            ]);
            return;
        }

        $commande = $sousCommande->getCommande();
        $existingLivraison = $this->findActiveLivraisonForCommande($commande);

        if ($existingLivraison !== null) {
            $this->attachToExistingLivraison($sousCommande, $existingLivraison, $commande);
            return;
        }

        $this->createNewLivraison($sousCommande, $commande);
    }

    private function findActiveLivraisonForCommande(Commande $commande): ?Livraison
    {
        foreach ($commande->getSousCommandes() as $sousCommande) {
            $livraison = $sousCommande->getLivraison();

            if ($livraison && in_array($livraison->getStatut(), [
                'A_AFFECTER',
                'ASSIGNEE',
                'RECUPEREE',
                'EN_ROUTE_CLIENT',
                'EN_ATTENTE_CLIENT'
            ])) {
                return $livraison;
            }
        }

        return null;
    }

    /**
     * ✅ CORRECTION : Attache et recalcule SEULEMENT l'ordre
     * 
     * Distance/véhicule NE CHANGENT PAS car déjà calculés avec TOUS les points
     */
    private function attachToExistingLivraison(
        SousCommande $sousCommande,
        Livraison $existingLivraison,
        Commande $commande
    ): void {
        $this->logger->info('[SERVICE] Attaching to existing Livraison', [
            'sous_commande_id' => $sousCommande->getId(),
            'commande_id' => $commande->getId(),
            'livraison_id' => $existingLivraison->getId(),
            'livraison_status' => $existingLivraison->getStatut(),
        ]);

        // Attacher la livraison
        $sousCommande->setLivraison($existingLivraison);

        // ✅ Recalculer SEULEMENT l'ordre de collecte (pas distance/véhicule)
        $this->recalculateCollectionOrder($commande, $existingLivraison);

        $this->entityManager->flush();

        $this->logger->info('[SERVICE] Successfully attached to existing livraison', [
            'sous_commande_id' => $sousCommande->getId(),
            'livraison_id' => $existingLivraison->getId(),
            'vehicule_requis' => $existingLivraison->getVehiculeRequis(),
            'distance_totale_km' => round($existingLivraison->getDistanceTotaleKm() ?? 0, 2),
        ]);
    }

    /**
     * ✅ Crée une nouvelle livraison avec distance/véhicule FIXES
     * 
     * Calcule avec TOUS les points de la commande (prêts ou pas)
     */
    private function createNewLivraison(SousCommande $sousCommande, Commande $commande): void
    {
        $this->logger->info('[SERVICE] Creating NEW Livraison for Commande', [
            'sous_commande_id' => $sousCommande->getId(),
            'commande_id' => $commande->getId(),
        ]);

        try {
            $livraison = new Livraison();
            $livraison->setCommande($commande);
            $livraison->setStatut('A_AFFECTER');

            // ✅ Calculer distance TOTALE avec TOUS les points (FIXE)
            $distanceTotale = $this->distanceCalculator->calculateEstimatedTotalDistance($commande);
            
            // ✅ Calculer véhicule requis avec TOUS les produits (FIXE)
            $vehicleData = $this->vehiculeCalculator->calculateAllowedVehicles($commande, $distanceTotale);

            $livraison->setVehiculeRequis($vehicleData['minimum_required']);
            $livraison->setDistanceTotaleKm($distanceTotale);

            $this->logger->info('[SERVICE] Calculated vehicle and distance (FIXED)', [
                'commande_id' => $commande->getId(),
                'vehicule_requis' => $vehicleData['minimum_required'],
                'distance_totale_km' => round($distanceTotale, 2),
                'total_products' => $vehicleData['total_products'],
                'allowed_vehicles' => $vehicleData['allowed_vehicles'],
            ]);

            $this->entityManager->persist($livraison);
            $this->entityManager->flush();

            // Attacher à la sous-commande
            $sousCommande->setLivraison($livraison);
            $sousCommande->setOrdreCollecte(1); // Premier point (FIXE)

            $this->entityManager->flush();

            $this->logger->info('[SERVICE] Livraison created successfully', [
                'sous_commande_id' => $sousCommande->getId(),
                'commande_id' => $commande->getId(),
                'livraison_id' => $livraison->getId(),
                'vehicule_requis' => $livraison->getVehiculeRequis(),
                'distance_totale_km' => round($livraison->getDistanceTotaleKm(), 2),
            ]);

        } catch (\Exception $e) {
            $this->logger->error('[SERVICE] Failed to create Livraison', [
                'sous_commande_id' => $sousCommande->getId(),
                'commande_id' => $commande->getId(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    // ==================== RECALCUL ORDRE UNIQUEMENT ====================

    /**
     * ✅ Recalcule SEULEMENT l'ordre de collecte
     * 
     * Premier point (ordre_collecte = 1) FIXE
     * Autres points optimisés selon statuts (PRÊTS prioritaires)
     */
    private function recalculateCollectionOrder(Commande $commande, Livraison $livraison): void
    {
        $this->logger->info('[SERVICE] Recalculating collection order', [
            'commande_id' => $commande->getId(),
            'livraison_id' => $livraison->getId(),
        ]);

        $sousCommandes = [];
        foreach ($commande->getSousCommandes() as $sc) {
            if ($sc->getLivraison() && $sc->getLivraison()->getId() === $livraison->getId()) {
                $sousCommandes[] = $sc;
            }
        }

        if (count($sousCommandes) <= 1) {
            return;
        }

        // Trouver le premier point (ordre_collecte = 1)
        $firstSc = null;
        foreach ($sousCommandes as $sc) {
            if ($sc->getOrdreCollecte() === 1) {
                $firstSc = $sc;
                break;
            }
        }

        if (!$firstSc) {
            $this->logger->warning('[SERVICE] No first point found');
            return;
        }

        $firstLat = $firstSc->getEnseigne()->getLatitude();
        $firstLng = $firstSc->getEnseigne()->getLongitude();

        if (!$firstLat || !$firstLng) {
            $this->logger->warning('[SERVICE] First point has no GPS coordinates');
            return;
        }

        // Optimiser depuis le premier point (FIXE)
        $optimizedOrder = $this->distanceCalculator->optimizeRouteFromPosition(
            $firstLat,
            $firstLng,
            $sousCommandes,
            true // Premier point FIXE
        );

        $this->distanceCalculator->applyCollectionOrder($commande, $optimizedOrder);

        $this->logger->info('[SERVICE] Collection order recalculated', [
            'commande_id' => $commande->getId(),
            'optimized_order' => $optimizedOrder,
        ]);
    }
}