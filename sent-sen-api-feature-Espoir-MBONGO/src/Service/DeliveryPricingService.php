<?php

namespace App\Service;

use App\Entity\Commande;
use Psr\Log\LoggerInterface;

/**
 * Service de calcul des frais de livraison dynamiques
 * 
 * Formule : PRIX_BASE + (Distance × PRIX_PAR_KM) + ((Nb_Marchands - 1) × PRIX_PAR_POINT)
 * 
 * Paramètres (Option COMPROMIS) :
 * - Prix de base : 600 XOF
 * - Prix par km : 220 XOF/km
 * - Prix par point supplémentaire : 450 XOF
 */
class DeliveryPricingService
{
    // ==================== CONFIGURATION TARIFAIRE ====================
    
    /**
     * Prix de base incompressible (coûts fixes)
     */
    private const PRIX_BASE = 600; // XOF
    
    /**
     * Prix par kilomètre parcouru
     */
    private const PRIX_PAR_KM = 220; // XOF/km
    
    /**
     * Prix par point de collecte supplémentaire (après le premier)
     */
    private const PRIX_PAR_POINT_SUPPLEMENTAIRE = 450; // XOF
    
    // ==================== COEFFICIENTS VÉHICULE (pour futur) ====================
    // private const COEFFICIENT_VELO = 1.0;
    // private const COEFFICIENT_MOTO = 1.0;
    // private const COEFFICIENT_SCOOTER = 1.0;
    // private const COEFFICIENT_VOITURE = 1.3;
    
    public function __construct(
        private DistanceCalculatorService $distanceCalculator,
        private LoggerInterface $logger
    ) {}

    /**
     * Calcule les frais de livraison pour une commande
     * 
     * Cette méthode est appelée APRÈS la création des sous-commandes
     * mais AVANT la validation finale de la commande
     * 
     * @param Commande $commande Commande avec sous-commandes créées
     * @return float Frais de livraison en XOF (arrondi à 2 décimales)
     */
    public function calculateDeliveryFee(Commande $commande): float
    {
        $this->logger->info('[DELIVERY_PRICING] Calculating delivery fee', [
            'commande_id' => $commande->getId(),
        ]);

        // 1. Compter le nombre de marchands (sous-commandes)
        $nombreMarchands = $this->countMerchants($commande);
        
        if ($nombreMarchands === 0) {
            $this->logger->warning('[DELIVERY_PRICING] No merchants found', [
                'commande_id' => $commande->getId(),
            ]);
            return 0.0;
        }

        // 2. Calculer la distance totale estimée
        $distanceTotaleKm = $this->calculateTotalDistance($commande);

        // 3. Appliquer la formule de pricing
        $fraisLivraison = $this->applyPricingFormula(
            $distanceTotaleKm,
            $nombreMarchands
        );

        $this->logger->info('[DELIVERY_PRICING] Delivery fee calculated', [
            'commande_id' => $commande->getId(),
            'nombre_marchands' => $nombreMarchands,
            'distance_totale_km' => round($distanceTotaleKm, 2),
            'prix_base' => self::PRIX_BASE,
            'frais_distance' => round($distanceTotaleKm * self::PRIX_PAR_KM, 2),
            'frais_points' => ($nombreMarchands - 1) * self::PRIX_PAR_POINT_SUPPLEMENTAIRE,
            'frais_total' => round($fraisLivraison, 2),
        ]);

        return $fraisLivraison;
    }

    /**
     * Estime les frais de livraison AVANT création de commande
     * Utilisé pour afficher l'estimation au client pendant le checkout
     * 
     * @param float $deliveryLat Latitude de livraison
     * @param float $deliveryLng Longitude de livraison
     * @param array $enseignes Tableau des enseignes [['lat' => float, 'lng' => float], ...]
     * @return array [
     *   'estimation' => float,
     *   'details' => [
     *     'prix_base' => int,
     *     'distance_km' => float,
     *     'frais_distance' => float,
     *     'nombre_points' => int,
     *     'frais_points' => float
     *   ]
     * ]
     */
    public function estimateDeliveryFee(
        float $deliveryLat,
        float $deliveryLng,
        array $enseignes
    ): array {
        if (empty($enseignes)) {
            return [
                'estimation' => 0.0,
                'details' => [
                    'prix_base' => 0,
                    'distance_km' => 0.0,
                    'frais_distance' => 0.0,
                    'nombre_points' => 0,
                    'frais_points' => 0.0,
                ]
            ];
        }

        $nombreMarchands = count($enseignes);
        
        // Calculer distance : somme des distances (chaque enseigne → client)
        $distanceTotale = 0.0;
        
        foreach ($enseignes as $enseigne) {
            if (isset($enseigne['lat'], $enseigne['lng'])) {
                $distance = $this->distanceCalculator->calculateDistance(
                    $enseigne['lat'],
                    $enseigne['lng'],
                    $deliveryLat,
                    $deliveryLng
                );
                $distanceTotale += $distance;
            }
        }

        // Appliquer formule
        $estimation = $this->applyPricingFormula($distanceTotale, $nombreMarchands);
        
        $fraisDistance = $distanceTotale * self::PRIX_PAR_KM;
        $fraisPoints = ($nombreMarchands - 1) * self::PRIX_PAR_POINT_SUPPLEMENTAIRE;

        $this->logger->info('[DELIVERY_PRICING] Estimation calculated', [
            'nombre_marchands' => $nombreMarchands,
            'distance_totale_km' => round($distanceTotale, 2),
            'estimation' => round($estimation, 2),
        ]);

        return [
            'estimation' => round($estimation, 2),
            'details' => [
                'prix_base' => self::PRIX_BASE,
                'distance_km' => round($distanceTotale, 2),
                'frais_distance' => round($fraisDistance, 2),
                'nombre_points' => $nombreMarchands,
                'frais_points' => round($fraisPoints, 2),
            ]
        ];
    }

    /**
     * Retourne la configuration tarifaire actuelle
     * Utile pour affichage dans l'interface admin
     */
    public function getPricingConfig(): array
    {
        return [
            'prix_base' => self::PRIX_BASE,
            'prix_par_km' => self::PRIX_PAR_KM,
            'prix_par_point_supplementaire' => self::PRIX_PAR_POINT_SUPPLEMENTAIRE,
            'formule' => sprintf(
                '%d + (distance_km × %d) + ((nb_points - 1) × %d)',
                self::PRIX_BASE,
                self::PRIX_PAR_KM,
                self::PRIX_PAR_POINT_SUPPLEMENTAIRE
            ),
        ];
    }

    // ==================== MÉTHODES PRIVÉES ====================

    /**
     * Compte le nombre de marchands (sous-commandes) dans la commande
     */
    private function countMerchants(Commande $commande): int
    {
        return count($commande->getSousCommandes());
    }

    /**
     * Calcule la distance totale estimée pour la commande
     */
    private function calculateTotalDistance(Commande $commande): float
    {
        // Utiliser le service de calcul de distance existant
        return $this->distanceCalculator->calculateEstimatedTotalDistance($commande);
    }

    /**
     * Applique la formule de pricing
     * 
     * Formule : PRIX_BASE + (Distance × PRIX_PAR_KM) + ((Nb_Marchands - 1) × PRIX_PAR_POINT)
     * 
     * Exemples :
     * - 1 marchand, 5 km  : 600 + (5 × 220) + (0 × 450) = 1700 XOF
     * - 2 marchands, 8 km : 600 + (8 × 220) + (1 × 450) = 2810 XOF
     * - 3 marchands, 15 km: 600 + (15 × 220) + (2 × 450) = 4800 XOF
     */
    private function applyPricingFormula(float $distanceKm, int $nombreMarchands): float
    {
        // Prix de base
        $prixBase = self::PRIX_BASE;
        
        // Frais de distance
        $fraisDistance = $distanceKm * self::PRIX_PAR_KM;
        
        // Frais pour points supplémentaires (le premier point est inclus dans le prix de base)
        $pointsSupplementaires = max(0, $nombreMarchands - 1);
        $fraisPoints = $pointsSupplementaires * self::PRIX_PAR_POINT_SUPPLEMENTAIRE;
        
        // Total
        $total = $prixBase + $fraisDistance + $fraisPoints;
        
        // Arrondir à 2 décimales
        return round($total, 2);
    }

    /**
     * Applique un coefficient basé sur le type de véhicule (pour futur)
     * 
     * @param float $fraisBase Frais calculés avant coefficient
     * @param string $vehiculeType Type de véhicule (VELO, MOTO, SCOOTER, VOITURE)
     * @return float Frais avec coefficient appliqué
     */
    private function applyVehicleCoefficient(float $fraisBase, string $vehiculeType): float
    {
        // Pour l'instant, pas de coefficient véhicule (tous = 1.0)
        // À activer plus tard si nécessaire
        return $fraisBase;
        
        /* POUR FUTUR :
        $coefficients = [
            'VELO' => self::COEFFICIENT_VELO,
            'MOTO' => self::COEFFICIENT_MOTO,
            'SCOOTER' => self::COEFFICIENT_SCOOTER,
            'VOITURE' => self::COEFFICIENT_VOITURE,
        ];
        
        $coefficient = $coefficients[strtoupper($vehiculeType)] ?? 1.0;
        return round($fraisBase * $coefficient, 2);
        */
    }
}