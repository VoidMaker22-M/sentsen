<?php

namespace App\Service;

use App\Entity\Commande;
use App\Entity\Livraison;
use Psr\Log\LoggerInterface;

/**
 * Service de calcul du type de véhicule requis pour une livraison
 * 
 * Critères de sélection :
 * 1. Nombre de produits dans la commande
 * 2. Distance totale de la mission
 * 
 * Types de véhicules : VELO, MOTO, SCOOTER, VOITURE
 */
class VehiculeCalculatorService
{
    // ==================== SEUILS NOMBRE DE PRODUITS ====================
    private const SEUIL_SANS_VELO = 10;      // Au-delà → pas de vélo
    private const SEUIL_VOITURE_ONLY = 20;   // Au-delà → voiture seulement

    // ==================== SEUILS DISTANCE (en km) ====================
    private const DISTANCE_MAX_VELO = 6;            // Vélo max 6 km
    private const DISTANCE_MAX_MOTO_SCOOTER = 20;   // Moto/Scooter max 20 km
    // Au-delà de 20 km → Voiture recommandée

    // ==================== HIÉRARCHIE DES VÉHICULES ====================
    private const VEHICLE_HIERARCHY = [
        'VELO' => 1,
        'SCOOTER' => 2,
        'MOTO' => 2,      // Même niveau que scooter
        'VOITURE' => 3,
    ];

    public function __construct(
        private DistanceCalculatorService $distanceCalculator,
        private LoggerInterface $logger
    ) {}

    /**
     * Calcule les véhicules autorisés pour une commande
     * 
     * @param Commande $commande
     * @param float|null $distanceTotale Distance totale précalculée (optionnel)
     * @return array [
     *   'allowed_vehicles' => ['MOTO', 'SCOOTER', 'VOITURE'],
     *   'minimum_required' => 'MOTO',
     *   'total_products' => 12,
     *   'total_distance_km' => 8.5,
     *   'reason' => 'Distance trop longue pour vélo'
     * ]
     */
    public function calculateAllowedVehicles(Commande $commande, ?float $distanceTotale = null): array
    {
        // Calculer le nombre total de produits
        $totalProducts = $this->calculateTotalProducts($commande);

        // ✅ CORRECTION : Calculer la distance ESTIMÉE avec TOUS les points si non fournie
        if ($distanceTotale === null) {
            $distanceTotale = $this->distanceCalculator->calculateEstimatedTotalDistance($commande);
        }

        $this->logger->info('[VEHICULE_CALCULATOR] Calculating allowed vehicles', [
            'commande_id' => $commande->getId(),
            'total_products' => $totalProducts,
            'total_distance_km' => round($distanceTotale, 2),
        ]);

        // Déterminer les véhicules autorisés basés sur les 2 critères
        $allowedByProducts = $this->getAllowedVehiclesByProducts($totalProducts);
        $allowedByDistance = $this->getAllowedVehiclesByDistance($distanceTotale);

        // Intersection : les véhicules doivent être autorisés par les DEUX critères
        $allowedVehicles = array_values(array_intersect($allowedByProducts, $allowedByDistance));

        // Trier par hiérarchie (du plus petit au plus grand)
        usort($allowedVehicles, function($a, $b) {
            return self::VEHICLE_HIERARCHY[$a] <=> self::VEHICLE_HIERARCHY[$b];
        });

        // Le véhicule minimal requis est le premier de la liste
        $minimumRequired = $allowedVehicles[0] ?? 'VOITURE';

        // Déterminer la raison de la restriction
        $reason = $this->determineRestrictionReason($totalProducts, $distanceTotale, $allowedVehicles);

        $result = [
            'allowed_vehicles' => $allowedVehicles,
            'minimum_required' => $minimumRequired,
            'total_products' => $totalProducts,
            'total_distance_km' => round($distanceTotale, 2),
            'reason' => $reason,
        ];

        $this->logger->info('[VEHICULE_CALCULATOR] Vehicles calculated', [
            'commande_id' => $commande->getId(),
            'allowed_vehicles' => $allowedVehicles,
            'minimum_required' => $minimumRequired,
            'reason' => $reason,
        ]);

        return $result;
    }

    /**
     * Vérifie si un livreur avec un certain type de véhicule
     * peut prendre une mission
     * 
     * @param string $driverVehicleType Type de véhicule du livreur
     * @param array $allowedVehicles Liste des véhicules autorisés
     * @return bool
     */
    public function canDriverTakeMission(string $driverVehicleType, array $allowedVehicles): bool
    {
        return in_array(strtoupper($driverVehicleType), array_map('strtoupper', $allowedVehicles), true);
    }

    /**
     * Vérifie si un livreur peut prendre une mission basée sur la hiérarchie
     * Un véhicule supérieur peut toujours prendre une mission nécessitant un véhicule inférieur
     * 
     * @param string $driverVehicleType
     * @param string $requiredVehicleType
     * @return bool
     */
    public function canDriverTakeMissionByHierarchy(string $driverVehicleType, string $requiredVehicleType): bool
    {
        $driverLevel = self::VEHICLE_HIERARCHY[strtoupper($driverVehicleType)] ?? 0;
        $requiredLevel = self::VEHICLE_HIERARCHY[strtoupper($requiredVehicleType)] ?? 0;

        // Le livreur peut prendre la mission si son véhicule est >= au requis
        return $driverLevel >= $requiredLevel;
    }

    /**
     * Retourne les seuils configurés (utile pour affichage/debug)
     */
    public function getThresholds(): array
    {
        return [
            'products' => [
                'velo_max' => self::SEUIL_SANS_VELO,
                'voiture_min' => self::SEUIL_VOITURE_ONLY + 1,
            ],
            'distance_km' => [
                'velo_max' => self::DISTANCE_MAX_VELO,
                'moto_scooter_max' => self::DISTANCE_MAX_MOTO_SCOOTER,
            ],
        ];
    }

    // ==================== MÉTHODES PRIVÉES ====================

    /**
     * Calcule le nombre total de produits dans la commande
     */
    private function calculateTotalProducts(Commande $commande): int
    {
        $totalProducts = 0;

        foreach ($commande->getSousCommandes() as $sousCommande) {
            foreach ($sousCommande->getLignes() as $ligne) {
                $totalProducts += $ligne->getQuantity();
            }
        }

        return $totalProducts;
    }

    /**
     * Détermine les véhicules autorisés selon le nombre de produits
     * 
     * Règles :
     * - 1-10 produits   → Tous (VELO, MOTO, SCOOTER, VOITURE)
     * - 11-20 produits  → MOTO, SCOOTER, VOITURE (pas de vélo)
     * - 21+ produits    → VOITURE seulement
     */
    private function getAllowedVehiclesByProducts(int $totalProducts): array
    {
        if ($totalProducts > self::SEUIL_VOITURE_ONLY) {
            // Plus de 20 produits → Voiture seulement
            return ['VOITURE'];
        }

        if ($totalProducts > self::SEUIL_SANS_VELO) {
            // 11-20 produits → Pas de vélo
            return ['MOTO', 'SCOOTER', 'VOITURE'];
        }

        // 1-10 produits → Tous les véhicules
        return ['VELO', 'MOTO', 'SCOOTER', 'VOITURE'];
    }

    /**
     * Détermine les véhicules autorisés selon la distance totale
     * 
     * Règles :
     * - 0-6 km     → Tous (VELO, MOTO, SCOOTER, VOITURE)
     * - 6-20 km    → MOTO, SCOOTER, VOITURE (pas de vélo)
     * - 20+ km     → VOITURE recommandée (mais MOTO/SCOOTER acceptés si urgence)
     */
    private function getAllowedVehiclesByDistance(float $distanceKm): array
    {
        if ($distanceKm > self::DISTANCE_MAX_MOTO_SCOOTER) {
            // Plus de 20 km → Voiture fortement recommandée
            return ['VOITURE'];
        }

        if ($distanceKm > self::DISTANCE_MAX_VELO) {
            // 6-20 km → Pas de vélo
            return ['MOTO', 'SCOOTER', 'VOITURE'];
        }

        // 0-6 km → Tous les véhicules
        return ['VELO', 'MOTO', 'SCOOTER', 'VOITURE'];
    }

    /**
     * Détermine la raison de la restriction des véhicules
     */
    private function determineRestrictionReason(int $totalProducts, float $distanceKm, array $allowedVehicles): string
    {
        $restrictions = [];

        // Vérifier restriction par produits
        if ($totalProducts > self::SEUIL_VOITURE_ONLY) {
            $restrictions[] = sprintf('%d produits (voiture requise)', $totalProducts);
        } elseif ($totalProducts > self::SEUIL_SANS_VELO) {
            $restrictions[] = sprintf('%d produits (trop pour vélo)', $totalProducts);
        }

        // Vérifier restriction par distance
        if ($distanceKm > self::DISTANCE_MAX_MOTO_SCOOTER) {
            $restrictions[] = sprintf('%.1f km (voiture recommandée)', $distanceKm);
        } elseif ($distanceKm > self::DISTANCE_MAX_VELO) {
            $restrictions[] = sprintf('%.1f km (trop long pour vélo)', $distanceKm);
        }

        if (empty($restrictions)) {
            return 'Tous les véhicules autorisés';
        }

        return 'Restrictions : ' . implode(', ', $restrictions);
    }
}