<?php

namespace App\Service;

use App\Entity\Commande;
use App\Entity\SousCommande;
use Psr\Log\LoggerInterface;

/**
 * Service de calcul de distances GPS et optimisation d'itinéraires
 * 
 * Fonctionnalités :
 * - Calcul distance entre 2 points (Haversine)
 * - Calcul distance totale avec TOUS les points (prêts ou pas)
 * - Optimisation dynamique d'itinéraire selon statuts
 * - Premier point FIXE, points suivants optimisés par proximité + statut
 */
class DistanceCalculatorService
{
    private const EARTH_RADIUS_KM = 6371; // Rayon de la Terre en kilomètres

    public function __construct(
        private LoggerInterface $logger
    ) {}

    // ==================== CALCUL DISTANCE DE BASE ====================

    /**
     * Calcule la distance entre deux points GPS (formule Haversine)
     * 
     * @param float $lat1 Latitude du point 1
     * @param float $lng1 Longitude du point 1
     * @param float $lat2 Latitude du point 2
     * @param float $lng2 Longitude du point 2
     * @return float Distance en kilomètres
     */
    public function calculateDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        // Convertir les degrés en radians
        $lat1Rad = deg2rad($lat1);
        $lng1Rad = deg2rad($lng1);
        $lat2Rad = deg2rad($lat2);
        $lng2Rad = deg2rad($lng2);

        // Différences
        $dLat = $lat2Rad - $lat1Rad;
        $dLng = $lng2Rad - $lng1Rad;

        // Formule de Haversine
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos($lat1Rad) * cos($lat2Rad) *
             sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return self::EARTH_RADIUS_KM * $c;
    }

    // ==================== CALCUL DISTANCE TOTALE ====================

    /**
     * Calcule la distance TOTALE estimée avec TOUS les points de collecte
     * (y compris ceux pas encore prêts)
     * 
     * ✅ CORRECTION : Utilise TOUTES les sous-commandes, même sans livraison
     * Utilisé lors de la création de la mission pour afficher au livreur
     * la distance réelle qu'il devra parcourir
     * 
     * @param Commande $commande
     * @return float Distance totale en kilomètres
     */
    public function calculateEstimatedTotalDistance(Commande $commande): float
    {
        $sousCommandes = $commande->getSousCommandes()->toArray();

        // ✅ CORRECTION : Ne plus filtrer par livraison, prendre TOUTES les sous-commandes
        if (empty($sousCommandes)) {
            $this->logger->warning('[DISTANCE] No sous-commandes found', [
                'commande_id' => $commande->getId(),
            ]);
            return 0.0;
        }

        // Si une seule sous-commande
        if (count($sousCommandes) === 1) {
            $sc = $sousCommandes[0];
            $enseigne = $sc->getEnseigne();
            
            if ($enseigne->getLatitude() && $enseigne->getLongitude() &&
                $commande->getDeliveryLat() && $commande->getDeliveryLng()) {
                return $this->calculateDistance(
                    $enseigne->getLatitude(),
                    $enseigne->getLongitude(),
                    $commande->getDeliveryLat(),
                    $commande->getDeliveryLng()
                );
            }
            return 0.0;
        }

        // Optimiser l'ordre pour minimiser la distance totale
        $orderedIds = $this->optimizeInitialOrder($sousCommandes);

        $totalDistance = 0.0;
        $previousLat = null;
        $previousLng = null;

        $this->logger->info('[DISTANCE] Calculating estimated total distance', [
            'commande_id' => $commande->getId(),
            'points_count' => count($orderedIds),
        ]);

        // Calculer distance entre tous les points dans l'ordre optimisé
        foreach ($orderedIds as $scId) {
            foreach ($sousCommandes as $sc) {
                if ($sc->getId() === $scId) {
                    $enseigne = $sc->getEnseigne();
                    $currentLat = $enseigne->getLatitude();
                    $currentLng = $enseigne->getLongitude();

                    if ($currentLat && $currentLng) {
                        if ($previousLat !== null && $previousLng !== null) {
                            $segmentDistance = $this->calculateDistance(
                                $previousLat, $previousLng,
                                $currentLat, $currentLng
                            );
                            $totalDistance += $segmentDistance;
                        }
                        $previousLat = $currentLat;
                        $previousLng = $currentLng;
                    }
                    break;
                }
            }
        }

        // Ajouter distance vers client
        if ($previousLat && $previousLng && 
            $commande->getDeliveryLat() && $commande->getDeliveryLng()) {
            $finalDistance = $this->calculateDistance(
                $previousLat, $previousLng,
                $commande->getDeliveryLat(), $commande->getDeliveryLng()
            );
            $totalDistance += $finalDistance;
        }

        $this->logger->info('[DISTANCE] Estimated total distance calculated', [
            'commande_id' => $commande->getId(),
            'total_distance_km' => round($totalDistance, 2),
        ]);

        return $totalDistance;
    }

    // ==================== OPTIMISATION INITIALE ====================

    /**
     * Optimise l'ordre initial de collecte avec le PREMIER point FIXE
     * 
     * Règle : Le premier point (celui qui a créé la mission) ne bouge JAMAIS
     * Les autres points sont optimisés par plus proche voisin
     * 
     * @param array $sousCommandes
     * @return array IDs des sous-commandes dans l'ordre optimal
     */
    private function optimizeInitialOrder(array $sousCommandes): array
    {
        if (count($sousCommandes) === 1) {
            return [$sousCommandes[0]->getId()];
        }

        // Trier par ordre_collecte pour avoir le premier point
        usort($sousCommandes, function($a, $b) {
            $ordreA = $a->getOrdreCollecte() ?? PHP_INT_MAX;
            $ordreB = $b->getOrdreCollecte() ?? PHP_INT_MAX;
            return $ordreA <=> $ordreB;
        });

        // Le PREMIER point est FIXE (celui qui a créé la mission)
        $firstSc = array_shift($sousCommandes);
        $ordered = [$firstSc->getId()];

        $currentLat = $firstSc->getEnseigne()->getLatitude();
        $currentLng = $firstSc->getEnseigne()->getLongitude();

        if (!$currentLat || !$currentLng) {
            // Fallback : retourner tous les IDs dans l'ordre actuel
            return array_merge($ordered, array_map(fn($sc) => $sc->getId(), $sousCommandes));
        }

        // Optimiser les points suivants par plus proche voisin
        $remaining = $sousCommandes;

        while (!empty($remaining)) {
            $closestSc = null;
            $closestDistance = PHP_FLOAT_MAX;
            $closestIndex = null;

            foreach ($remaining as $index => $sc) {
                $enseigne = $sc->getEnseigne();
                if (!$enseigne->getLatitude() || !$enseigne->getLongitude()) {
                    continue;
                }

                $distance = $this->calculateDistance(
                    $currentLat, $currentLng,
                    $enseigne->getLatitude(), $enseigne->getLongitude()
                );

                if ($distance < $closestDistance) {
                    $closestDistance = $distance;
                    $closestSc = $sc;
                    $closestIndex = $index;
                }
            }

            if ($closestSc) {
                $ordered[] = $closestSc->getId();
                $currentLat = $closestSc->getEnseigne()->getLatitude();
                $currentLng = $closestSc->getEnseigne()->getLongitude();
                array_splice($remaining, $closestIndex, 1);
            } else {
                break;
            }
        }

        return $ordered;
    }

    // ==================== OPTIMISATION DYNAMIQUE ====================

    /**
     * Optimise l'itinéraire depuis la position actuelle du livreur
     * 
     * Règles de priorité :
     * 1. Points PRÊTS (is_recuperee = false ET statut = PRETE) en priorité
     * 2. Parmi les prêts, le PLUS PROCHE en premier
     * 3. Points PAS PRÊTS ensuite (optimisés aussi)
     * 4. Si isFirstPoint = true, le premier élément ne change PAS
     * 
     * @param float $currentLat Position actuelle latitude
     * @param float $currentLng Position actuelle longitude
     * @param array $sousCommandes Sous-commandes restantes à récupérer
     * @param bool $isFirstPoint Si on est avant la première récupération
     * @return array IDs des sous-commandes dans l'ordre optimal
     */
    public function optimizeRouteFromPosition(
        float $currentLat,
        float $currentLng,
        array $sousCommandes,
        bool $isFirstPoint = false
    ): array {
        if (empty($sousCommandes)) {
            return [];
        }

        if (count($sousCommandes) === 1) {
            return [$sousCommandes[0]->getId()];
        }

        $this->logger->info('[DISTANCE] Optimizing route from position', [
            'current_lat' => round($currentLat, 6),
            'current_lng' => round($currentLng, 6),
            'remaining_points' => count($sousCommandes),
            'is_first_point' => $isFirstPoint,
        ]);

        // Si c'est avant la première récupération, le premier point est FIXE
        $ordered = [];
        $remaining = $sousCommandes;

        if ($isFirstPoint) {
            // Garder le premier point (celui avec ordre_collecte = 1)
            usort($remaining, function($a, $b) {
                $ordreA = $a->getOrdreCollecte() ?? PHP_INT_MAX;
                $ordreB = $b->getOrdreCollecte() ?? PHP_INT_MAX;
                return $ordreA <=> $ordreB;
            });

            $firstSc = array_shift($remaining);
            $ordered[] = $firstSc->getId();

            // Si pas d'autres points, retourner
            if (empty($remaining)) {
                return $ordered;
            }

            // La position "actuelle" devient le premier point fixe
            $currentLat = $firstSc->getEnseigne()->getLatitude();
            $currentLng = $firstSc->getEnseigne()->getLongitude();
        }

        // Séparer points PRÊTS vs PAS PRÊTS
        $readyPoints = [];
        $notReadyPoints = [];

        foreach ($remaining as $sc) {
            // Un point est "prêt" si : statut = PRETE ET is_recuperee = false
            $isReady = ($sc->getStatut() === 'PRETE' && !$sc->isRecuperee());
            
            if ($isReady) {
                $readyPoints[] = $sc;
            } else {
                $notReadyPoints[] = $sc;
            }
        }

        $this->logger->debug('[DISTANCE] Points separated', [
            'ready_count' => count($readyPoints),
            'not_ready_count' => count($notReadyPoints),
        ]);

        // Optimiser les points PRÊTS (plus proche voisin)
        $orderedReady = $this->optimizePointsByProximity($currentLat, $currentLng, $readyPoints);
        
        // Trouver la dernière position après les points prêts
        $lastLat = $currentLat;
        $lastLng = $currentLng;
        
        if (!empty($orderedReady)) {
            $lastReadyId = end($orderedReady);
            foreach ($readyPoints as $sc) {
                if ($sc->getId() === $lastReadyId) {
                    $lastLat = $sc->getEnseigne()->getLatitude();
                    $lastLng = $sc->getEnseigne()->getLongitude();
                    break;
                }
            }
        }

        // Optimiser les points PAS PRÊTS depuis la dernière position
        $orderedNotReady = $this->optimizePointsByProximity($lastLat, $lastLng, $notReadyPoints);

        // Fusionner : prêts d'abord, puis pas prêts
        $finalOrder = array_merge($ordered, $orderedReady, $orderedNotReady);

        $this->logger->info('[DISTANCE] Route optimized', [
            'final_order' => $finalOrder,
            'ready_first' => count($orderedReady),
            'not_ready_last' => count($orderedNotReady),
        ]);

        return $finalOrder;
    }

    /**
     * Optimise un ensemble de points par proximité (plus proche voisin)
     * 
     * @param float $startLat Latitude de départ
     * @param float $startLng Longitude de départ
     * @param array $points Tableau de SousCommande
     * @return array IDs dans l'ordre optimal
     */
    private function optimizePointsByProximity(float $startLat, float $startLng, array $points): array
    {
        if (empty($points)) {
            return [];
        }

        if (count($points) === 1) {
            return [$points[0]->getId()];
        }

        $ordered = [];
        $remaining = $points;
        $currentLat = $startLat;
        $currentLng = $startLng;

        while (!empty($remaining)) {
            $closestSc = null;
            $closestDistance = PHP_FLOAT_MAX;
            $closestIndex = null;

            foreach ($remaining as $index => $sc) {
                $enseigne = $sc->getEnseigne();
                if (!$enseigne->getLatitude() || !$enseigne->getLongitude()) {
                    continue;
                }

                $distance = $this->calculateDistance(
                    $currentLat, $currentLng,
                    $enseigne->getLatitude(), $enseigne->getLongitude()
                );

                if ($distance < $closestDistance) {
                    $closestDistance = $distance;
                    $closestSc = $sc;
                    $closestIndex = $index;
                }
            }

            if ($closestSc) {
                $ordered[] = $closestSc->getId();
                $currentLat = $closestSc->getEnseigne()->getLatitude();
                $currentLng = $closestSc->getEnseigne()->getLongitude();
                array_splice($remaining, $closestIndex, 1);
            } else {
                // Fallback : ajouter les points restants dans n'importe quel ordre
                foreach ($remaining as $sc) {
                    $ordered[] = $sc->getId();
                }
                break;
            }
        }

        return $ordered;
    }

    // ==================== UTILITAIRES ====================

    /**
     * Calcule la distance entre un livreur et le premier point de collecte
     */
    public function calculateDistanceToFirstPickup(
        float $livreurLat,
        float $livreurLng,
        Commande $commande
    ): float {
        $sousCommandes = $commande->getSousCommandes()->toArray();
        
        // ✅ CORRECTION : Ne plus filtrer par livraison
        usort($sousCommandes, function($a, $b) {
            $ordreA = $a->getOrdreCollecte() ?? PHP_INT_MAX;
            $ordreB = $b->getOrdreCollecte() ?? PHP_INT_MAX;
            return $ordreA <=> $ordreB;
        });

        if (empty($sousCommandes)) {
            return 0.0;
        }

        $firstSousCommande = $sousCommandes[0];
        $enseigne = $firstSousCommande->getEnseigne();

        if (!$enseigne->getLatitude() || !$enseigne->getLongitude()) {
            return 0.0;
        }

        return $this->calculateDistance(
            $livreurLat,
            $livreurLng,
            $enseigne->getLatitude(),
            $enseigne->getLongitude()
        );
    }

    /**
     * Applique l'ordre de collecte calculé aux sous-commandes
     * 
     * @param Commande $commande
     * @param array $orderedIds IDs dans l'ordre souhaité
     */
    public function applyCollectionOrder(Commande $commande, array $orderedIds): void
    {
        foreach ($orderedIds as $index => $scId) {
            foreach ($commande->getSousCommandes() as $sc) {
                if ($sc->getId() === $scId) {
                    $sc->setOrdreCollecte($index + 1);
                    break;
                }
            }
        }

        $this->logger->info('[DISTANCE] Collection order applied', [
            'commande_id' => $commande->getId(),
            'order' => $orderedIds,
        ]);
    }
}