<?php

namespace App\Service;

use App\Entity\Client;
use App\Entity\Commande;
use App\Entity\Enseigne;
use App\Entity\LigneCommande;
use App\Entity\Panier;
use App\Entity\PanierItem;
use App\Entity\Paiement;  
use App\Entity\Produit;
use App\Entity\SousCommande;
use App\Entity\User;
use App\Repository\PanierItemRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Service de gestion du processus de checkout
 * Gère la création de commandes à partir du panier avec toutes les étapes transactionnelles
 */
class CheckoutService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private PanierItemRepository $panierItemRepository,
        private NotificationService $notificationService,
        private AuditService $auditService,
        private SecurityCodeGenerator $securityCodeGenerator,
        private DeliveryPricingService $deliveryPricingService
    ) {}

    /**
     * Processus complet de checkout pour un client
     *
     * @param Client $client Le client
     * @param string $deliveryAddress Adresse de livraison
     * @param float|null $deliveryLat Latitude de l'adresse
     * @param float|null $deliveryLng Longitude de l'adresse
     * @return array Les données de la commande créée
     * @throws ConflictHttpException Si rupture de stock
     */
    public function processCheckout(
        Client $client,
        string $deliveryAddress,
        ?float $deliveryLat = null,
        ?float $deliveryLng = null
    ): array {
        return $this->entityManager->wrapInTransaction(function () use ($client, $deliveryAddress, $deliveryLat, $deliveryLng) {
            // 1. Charger le panier du client avec items et produits
            $panier = $this->loadClientPanier($client);
            $panierItems = $this->loadPanierItems($panier);

            // 2. Créer Commande avec les données de livraison
            $commande = $this->createCommande($client, $deliveryAddress, $deliveryLat, $deliveryLng);

            // ✅ Flush pour obtenir l'ID de la commande
            $this->entityManager->flush();

            // 3. Valider et décrémenter le stock (fail si rupture, 409)
            $this->validateAndDecrementStock($panierItems);

            // 4. Créer SousCommande par enseigne + LigneCommande associées
            $sousCommandes = $this->createSousCommandesWithLignes($commande, $panierItems);
           
            // ✅ Flush pour obtenir les IDs des sous-commandes et lignes
            $this->entityManager->flush();

            // 5. Calculer totaux (produits, livraison dynamique, total)
            $totaux = $this->calculateTotaux($panierItems, $client, $commande);
            $this->updateCommandeTotaux($commande, $totaux);

            // 6. Générer qrCode (hash secret) et pinCode (6 chiffres)
            $this->generateSecurityCodes($commande);

            // 7. Logger EventLog et créer des Notification pour client + enseignes
            $this->logAndNotify($commande, $sousCommandes, $client);

            // 8. Vider le panier
            $this->clearPanier($panier);

            $this->entityManager->flush();

            return $this->mapCommandeToArray($commande, $sousCommandes);
        });
    }

    /**
     * Charge le panier du client ou lance une exception si vide
     */
    private function loadClientPanier(Client $client): Panier
    {
        $panier = $client->getPanier();
        if (!$panier) {
            throw new \InvalidArgumentException('Aucun panier trouvé pour ce client');
        }

        return $panier;
    }

    /**
     * Charge les items du panier avec leurs produits
     */
    private function loadPanierItems(Panier $panier): array
    {
        $items = $this->panierItemRepository->findBy(['panier' => $panier]);
        
        if (empty($items)) {
            throw new \InvalidArgumentException('Le panier est vide');
        }

        return $items;
    }

    /**
     * Crée une nouvelle commande avec statut A_VALIDER et les données de livraison
     * ✅ CORRECTION : Crée également un paiement CASH par défaut
     * 
     * @param Client $client
     * @param string $deliveryAddress
     * @param float|null $deliveryLat
     * @param float|null $deliveryLng
     * @return Commande
     */
    private function createCommande(
        Client $client,
        string $deliveryAddress,
        ?float $deliveryLat,
        ?float $deliveryLng
    ): Commande {
        $commande = new Commande();
        $commande->setClient($client);
        $commande->setStatut('A_VALIDER');
        $commande->setTotalProduits('0.00');
        $commande->setTotalLivraison('0.00');
        $commande->setTotal('0.00');
        
        // ✅ Stocker les données de livraison
        $commande->setDeliveryAddress($deliveryAddress);
        if ($deliveryLat !== null) {
            $commande->setDeliveryLat($deliveryLat);
        }
        if ($deliveryLng !== null) {
            $commande->setDeliveryLng($deliveryLng);
        }

        $this->entityManager->persist($commande);
        
        // ✅ Créer automatiquement un paiement CASH par défaut
        $paiement = new Paiement();
        $paiement->setCommande($commande);
        $paiement->setMethode('CASH');
        $paiement->setStatut('INITIE');
        $paiement->setUpdatedAt(new \DateTimeImmutable());
        
        $this->entityManager->persist($paiement);
        
        return $commande;
    }

    /**
     * Valide la disponibilité et décrémente le stock
     * Lance ConflictHttpException si rupture de stock
     */
    private function validateAndDecrementStock(array $panierItems): void
    {
        foreach ($panierItems as $item) {
            $produit = $item->getProduit();
            $quantiteDemandee = $item->getQuantity();

            // Vérifier disponibilité
            if (!$produit->isAvailable()) {
                throw new ConflictHttpException(
                    "Le produit '{$produit->getName()}' n'est plus disponible"
                );
            }

            // Vérifier stock suffisant
            if ($produit->getStock() < $quantiteDemandee) {
                throw new ConflictHttpException(
                    "Stock insuffisant pour le produit '{$produit->getName()}' " .
                    "(demandé: {$quantiteDemandee}, disponible: {$produit->getStock()})"
                );
            }
        }

        // Si tout est OK, décrémenter le stock
        foreach ($panierItems as $item) {
            $produit = $item->getProduit();
            $nouveauStock = $produit->getStock() - $item->getQuantity();
            
            $produit->setStock($nouveauStock);
            
            // Marquer comme indisponible si stock épuisé
            if ($nouveauStock <= 0) {
                $produit->setIsAvailable(false);
            }
        }
    }

    /**
     * ✅ CORRECTION : Crée les sous-commandes ET leurs lignes de commande en même temps
     * 
     * Structure :
     * Commande
     *   └─> SousCommande (une par enseigne)
     *        └─> LigneCommande (les produits de cette enseigne)
     */
    private function createSousCommandesWithLignes(Commande $commande, array $panierItems): array
    {
        $enseignes = [];
        $sousCommandes = [];

        // ✅ ÉTAPE 1 : Grouper les items par enseigne
        foreach ($panierItems as $item) {
            $enseigne = $item->getProduit()->getEnseigne();
            $enseigneId = $enseigne->getId();

            if (!isset($enseignes[$enseigneId])) {
                $enseignes[$enseigneId] = [
                    'enseigne' => $enseigne,
                    'items' => []
                ];
            }

            $enseignes[$enseigneId]['items'][] = $item;
        }

        // ✅ ÉTAPE 2 : Créer une sous-commande pour chaque enseigne + ses lignes
        foreach ($enseignes as $enseigneData) {
            // Créer la sous-commande
            $sousCommande = new SousCommande();
            $sousCommande->setCommande($commande);
            $sousCommande->setEnseigne($enseigneData['enseigne']);
            $sousCommande->setStatut('A_VALIDER');
            $sousCommande->setPrepEtaMinutes($enseigneData['enseigne']->getAvgPreparationsMinutes());
            $sousCommande->setUpdatedAt(new \DateTimeImmutable());

            $this->entityManager->persist($sousCommande);

            // ✅ ÉTAPE 3 : Créer les lignes de commande pour cette sous-commande
            foreach ($enseigneData['items'] as $item) {
                $ligneCommande = new LigneCommande();
                $ligneCommande->setSousCommande($sousCommande);
                $ligneCommande->setProduit($item->getProduit());
                $ligneCommande->setQuantity($item->getQuantity());
                $ligneCommande->setUnitPrice($item->getUnitPrice());
                $ligneCommande->setTotalLigne($item->getTotal());

                $this->entityManager->persist($ligneCommande);
            }

            $sousCommandes[] = $sousCommande;
        }

        return $sousCommandes;
    }

    /**
     * Calcule les totaux (produits + livraison)
     * ✅ CORRECTION FINALE : Utilise estimateDeliveryFee avec les enseignes du panier
     */
    private function calculateTotaux(array $panierItems, Client $client, Commande $commande): array
    {
        $totalProduits = 0.0;

        foreach ($panierItems as $item) {
            $totalProduits += (float)$item->getTotal();
        }

        // ✅ CORRECTION : Extraire les enseignes du panier avec leurs coordonnées
        $enseignes = [];
        $enseignesMap = [];
        
        foreach ($panierItems as $item) {
            $enseigne = $item->getProduit()->getEnseigne();
            
            if ($enseigne && !isset($enseignesMap[$enseigne->getId()])) {
                $enseignesMap[$enseigne->getId()] = $enseigne;
                
                $enseignes[] = [
                    'lat' => (float)$enseigne->getLatitude(),
                    'lng' => (float)$enseigne->getLongitude(),
                ];
            }
        }

        // ✅ Utiliser estimateDeliveryFee (qui fonctionne) au lieu de calculateDeliveryFee
        $deliveryLat = $commande->getDeliveryLat();
        $deliveryLng = $commande->getDeliveryLng();
        
        $totalLivraison = 0.0;
        
        if ($deliveryLat && $deliveryLng && !empty($enseignes)) {
            $estimation = $this->deliveryPricingService->estimateDeliveryFee(
                $deliveryLat,
                $deliveryLng,
                $enseignes
            );
            $totalLivraison = $estimation['estimation'];
        }

        $total = $totalProduits + $totalLivraison;

        return [
            'produits' => $totalProduits,
            'livraison' => $totalLivraison,
            'total' => $total
        ];
    }

    /**
     * Met à jour les totaux de la commande
     */
    private function updateCommandeTotaux(Commande $commande, array $totaux): void
    {
        $commande->setTotalProduits(number_format($totaux['produits'], 2, '.', ''));
        $commande->setTotalLivraison(number_format($totaux['livraison'], 2, '.', ''));
        $commande->setTotal(number_format($totaux['total'], 2, '.', ''));
    }

    /**
     * Génère les codes de sécurité QR et PIN avec SecurityCodeGenerator
     */
    private function generateSecurityCodes(Commande $commande): void
    {
        $qrCode = $this->securityCodeGenerator->generateQrCode($commande->getId());
        $pinCode = $this->securityCodeGenerator->generatePinCode($commande->getId());
        
        $commande->setQrCode($qrCode);
        $commande->setPinCode($pinCode);
    }

    /**
     * Log l'événement et envoie les notifications
     */
    private function logAndNotify(Commande $commande, array $sousCommandes, Client $client): void
    {
        $user = $client->getUser();

        // Log de l'audit
        $this->auditService->logCommandeCreated($user, $commande->getId(), [
            'total' => $commande->getTotal(),
            'sous_commandes_count' => count($sousCommandes)
        ]);

        // 1. Notification au client : Création de commande
        $this->notificationService->notifyOrderCreated(
            $user,
            $commande->getId(),
            $commande->getTotal()
        );

        // 2. Notifications aux enseignes pour chaque sous-commande
        foreach ($sousCommandes as $sousCommande) {
            $enseigne = $sousCommande->getEnseigne();
            $enseigneUser = $enseigne->getUser();
            
            if ($enseigneUser) {
                $this->notificationService->notifyMerchantNewOrder(
                    $enseigneUser,
                    $sousCommande
                );
            }
        }
    }

    /**
     * Vide le panier après création de la commande
     */
    private function clearPanier(Panier $panier): void
    {
        $items = $this->panierItemRepository->findBy(['panier' => $panier]);
        
        foreach ($items as $item) {
            $this->entityManager->remove($item);
        }

        $panier->setUpdatedAt(new \DateTimeImmutable());
    }

    /**
     * Mappe la commande et ses sous-commandes en tableau pour la réponse
     * ✅ CORRECTION : Retourne TOUS les champs requis par le modèle Flutter Order + paiement
     */
    private function mapCommandeToArray(Commande $commande, array $sousCommandes): array
    {
        $sousCommandesData = [];
        foreach ($sousCommandes as $sousCommande) {
            $sousCommandesData[] = [
                'id' => $sousCommande->getId(),
                'statut' => $sousCommande->getStatut(),
                'status' => $sousCommande->getStatut(),
                'prepEtaMinutes' => $sousCommande->getPrepEtaMinutes(),
                'updatedAt' => $sousCommande->getUpdatedAt()->format(DATE_ATOM),
                'enseigne' => [
                    'id' => $sousCommande->getEnseigne()->getId(),
                    'tradeName' => $sousCommande->getEnseigne()->getTradeName(),
                    'address' => $sousCommande->getEnseigne()->getAddress(),
                    'isOpen' => $sousCommande->getEnseigne()->isOpen(),
                    'avgPreparationsMinutes' => $sousCommande->getEnseigne()->getAvgPreparationsMinutes(),
                ],
                'subtotal' => '0.00',
                'lignes' => [],
            ];
        }

        // Inclure les informations de paiement dans la réponse
        $paiement = $commande->getPaiement();
        $paiementData = null;
        if ($paiement) {
            $paiementData = [
                'id' => $paiement->getId(),
                'commandeId' => $commande->getId(),
                'methode' => $paiement->getMethode(),
                'statut' => $paiement->getStatut(),
                'status' => $paiement->getStatut(),
                'reference' => $paiement->getReference(),
                'updatedAt' => $paiement->getUpdatedAt()->format(DATE_ATOM),
            ];
        }

        return [
            'id' => $commande->getId(),
            'clientId' => $commande->getClient()->getId(),
            'statut' => $commande->getStatut(),
            'status' => $commande->getStatut(),
            'qrCode' => $commande->getQrCode(),
            'pinCode' => $commande->getPinCode(),
            'total' => $commande->getTotal(),
            'deliveryAddress' => $commande->getDeliveryAddress(),
            'deliveryCoordinates' => $commande->getDeliveryLat() && $commande->getDeliveryLng() ? [
                'lat' => $commande->getDeliveryLat(),
                'lng' => $commande->getDeliveryLng(),
            ] : null,
            'totaux' => [
                'produits' => $commande->getTotalProduits(),
                'livraison' => $commande->getTotalLivraison(),
                'total' => $commande->getTotal(),
            ],
            'createdAt' => $commande->getCreatedAt()->format(DATE_ATOM), 
            'sousCommandes' => $sousCommandesData,
            'paiement' => $paiementData,
            'livraison' => null, 
        ];
    }
}