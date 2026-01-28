<?php

namespace App\Controller;

use App\Entity\Client;
use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\SousCommande;
use App\Entity\User;
use App\Repository\CommandeRepository;
use App\Repository\LigneCommandeRepository;
use App\Repository\SousCommandeRepository;
use App\Service\ApiResponseService;
use App\Service\CheckoutService;
use App\Service\DeliveryPricingService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api')]
class CommandeController extends AbstractController
{
    public function __construct(
        private CommandeRepository $commandeRepo,
        private LigneCommandeRepository $ligneCommandeRepo,
        private SousCommandeRepository $sousCommandeRepo,
        private CheckoutService $checkoutService,
        private ApiResponseService $apiResponse,
        private LoggerInterface $logger
    ) {}

    // POST /api/commandes
    #[Route('/commandes', name: 'api_commandes_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            $data = $request->toArray();
            
            $deliveryAddress = $data['deliveryAddress'] ?? null;
            if (!$deliveryAddress || trim($deliveryAddress) === '') {
                return $this->apiResponse->error('L\'adresse de livraison est requise', 422);
            }

            $deliveryCoordinates = $data['deliveryCoordinates'] ?? null;
            $deliveryLat = null;
            $deliveryLng = null;
            
            if ($deliveryCoordinates && is_array($deliveryCoordinates)) {
                $deliveryLat = $deliveryCoordinates['lat'] ?? null;
                $deliveryLng = $deliveryCoordinates['lng'] ?? null;
            }

            $client = $this->requireClient();
            
            $commandeData = $this->checkoutService->processCheckout(
                $client,
                $deliveryAddress,
                $deliveryLat,
                $deliveryLng
            );
            
            return $this->apiResponse->created($commandeData, 'Commande créée avec succès');
        } catch (ConflictHttpException $e) {
            return $this->apiResponse->conflict($e->getMessage());
        } catch (\InvalidArgumentException $e) {
            return $this->apiResponse->error($e->getMessage(), 400);
        }
    }

    // POST /api/commandes/estimate-delivery
    #[Route('/commandes/estimate-delivery', name: 'api_commandes_estimate_delivery', methods: ['POST'])]
    public function estimateDelivery(
        Request $request,
        DeliveryPricingService $deliveryPricingService
    ): JsonResponse {
        try {
            // 1. Vérifier que l'utilisateur est authentifié
            $client = $this->requireClient();
            
            // 2. Récupérer les données de la requête
            $data = $request->toArray();

            // 3. Validation des coordonnées
            if (!isset($data['deliveryLat']) || !isset($data['deliveryLng'])) {
                return $this->apiResponse->error(
                    'Les coordonnées de livraison sont requises (deliveryLat, deliveryLng)', 
                    422
                );
            }

            $deliveryLat = (float) $data['deliveryLat'];
            $deliveryLng = (float) $data['deliveryLng'];

            $this->logger->info('[ESTIMATE_DELIVERY] Request received', [
                'client_id' => $client->getId(),
                'delivery_lat' => $deliveryLat,
                'delivery_lng' => $deliveryLng,
            ]);

            // 4. Récupérer le panier actuel du client
            $panier = $client->getPanier();
            if (!$panier || $panier->getItems()->isEmpty()) {
                return $this->apiResponse->error('Le panier est vide', 400);
            }

            // 5. Extraire les enseignes uniques du panier
            $enseignes = [];
            $enseignesMap = [];
            
            foreach ($panier->getItems() as $item) {
                $enseigne = $item->getProduit()->getEnseigne();
                
                if ($enseigne && !isset($enseignesMap[$enseigne->getId()])) {
                    // Stocke l'objet pour le log
                    $enseignesMap[$enseigne->getId()] = $enseigne;
                    
                    // Stocke le array pour le service
                    $enseignes[] = [
                        'lat' => (float)$enseigne->getLatitude(),
                        'lng' => (float)$enseigne->getLongitude(),
                    ];
                }
            }

            if (empty($enseignes)) {
                return $this->apiResponse->error(
                    'Aucune enseigne trouvée dans le panier', 
                    400
                );
            }

            $this->logger->info('[ESTIMATE_DELIVERY] Cart analysis', [
                'panier_id' => $panier->getId(),
                'items_count' => $panier->getItems()->count(),
                'enseignes_count' => count($enseignes),
                'enseigne_ids' => array_keys($enseignesMap),
            ]);

            // 6. Appeler le service de pricing pour calculer l'estimation
            $estimation = $deliveryPricingService->estimateDeliveryFee(
                $deliveryLat,
                $deliveryLng,
                $enseignes
            );

            $this->logger->info('[ESTIMATE_DELIVERY] Estimation calculated', [
                'delivery_fee' => $estimation['estimation'],
                'details' => $estimation['details'],
            ]);

            // 7. Retourner l'estimation au client
            return $this->apiResponse->success([
                'deliveryFee' => $estimation['estimation'],
                'details' => $estimation['details'],
            ]);

        } catch (\Exception $e) {
            $this->logger->error('[ESTIMATE_DELIVERY] Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->apiResponse->error(
                'Erreur lors du calcul des frais de livraison: ' . $e->getMessage(),
                500
            );
        }
    }

    // GET /api/commandes
    #[Route('/commandes', name: 'api_commandes_list', methods: ['GET'])]
    public function list(CommandeRepository $repo): JsonResponse
    {
        $client = $this->requireClient();
        $items = $repo->findBy(['client' => $client], ['createdAt' => 'DESC'], 50);

        $out = array_map(function(Commande $c) {
            $sousCommandes = $this->sousCommandeRepo->findBy(['commande' => $c]);
            $sousCommandesData = array_map(function(SousCommande $sc) {
                $enseigne = $sc->getEnseigne();
                return [
                    'id' => $sc->getId(),
                    'status' => $sc->getStatut(),
                    'statut' => $sc->getStatut(),
                    'prepEtaMinutes' => $sc->getPrepEtaMinutes(),
                    'updatedAt' => $sc->getUpdatedAt()->format(DATE_ATOM),
                    'enseigne' => [
                        'id' => $enseigne->getId(),
                        'tradeName' => $enseigne->getTradeName(),
                        'address' => $enseigne->getAddress(),
                        'isOpen' => $enseigne->isOpen(),
                        'avgPreparationsMinutes' => $enseigne->getAvgPreparationsMinutes(),
                        'latitude' => $enseigne->getLatitude() !== null ? (float)$enseigne->getLatitude() : null,
                        'longitude' => $enseigne->getLongitude() !== null ? (float)$enseigne->getLongitude() : null,
                    ],
                    'subtotal' => '0.00',
                    'lignes' => [],
                ];
            }, $sousCommandes);

            $paiement = $c->getPaiement();
            $paiementData = null;
            if ($paiement) {
                $paiementData = [
                    'id' => $paiement->getId(),
                    'commandeId' => $c->getId(), 
                    'methode' => $paiement->getMethode(),
                    'statut' => $paiement->getStatut(),
                    'status' => $paiement->getStatut(),
                    'reference' => $paiement->getReference(),
                    'updatedAt' => $paiement->getUpdatedAt()->format(DATE_ATOM),
                ];
            }

            return [
                'id' => $c->getId(),
                'clientId' => $c->getClient()->getId(),
                'status' => $c->getStatut(),
                'statut' => $c->getStatut(),
                'total' => (float)$c->getTotal(),
                'deliveryAddress' => $c->getDeliveryAddress() ?? '',
                'deliveryCoordinates' => $c->getDeliveryLat() && $c->getDeliveryLng() ? [
                    'lat' => (float)$c->getDeliveryLat(),
                    'lng' => (float)$c->getDeliveryLng(),
                ] : null,
                'createdAt' => $c->getCreatedAt()->format(DATE_ATOM),
                'paidAt' => $c->getPaidAt()?->format(DATE_ATOM),
                'canceledAt' => $c->getCanceledAt()?->format(DATE_ATOM),
                'sousCommandes' => $sousCommandesData,
                'paiement' => $paiementData,
                'livraison' => null,
            ];
        }, $items);

        return $this->apiResponse->success(['items' => $out]);
    }

    // GET /api/commandes/{id}
    #[Route('/commandes/{id<\d+>}', name: 'api_commandes_detail', methods: ['GET'])]
    public function detail(int $id, CommandeRepository $repo): JsonResponse
    {
        $client = $this->requireClient();
        $c = $repo->find($id);
        
        if (!$c || $c->getClient()->getId() !== $client->getId()) {
            return $this->apiResponse->notFound('Commande');
        }

        $sousCommandes = $this->sousCommandeRepo->createQueryBuilder('sc')
            ->leftJoin('sc.enseigne', 'e')
            ->leftJoin('sc.livraison', 'l')
            ->leftJoin('l.livreur', 'liv')
            ->leftJoin('sc.lignes', 'ligne')
            ->leftJoin('ligne.produit', 'p')
            ->where('sc.commande = :commande')
            ->setParameter('commande', $c)
            ->getQuery()
            ->getResult();

        $sousCommandesData = array_map(function (SousCommande $sousCommande) {
            $enseigne = $sousCommande->getEnseigne();
            $livraison = $sousCommande->getLivraison();
            
            $livraisonData = null;
            if ($livraison) {
                $livreur = $livraison->getLivreur();
                $livraisonData = [
                    'id' => $livraison->getId(),
                    'statut' => $livraison->getStatut(),
                    'status' => $livraison->getStatut(),
                    'pickupAt' => $livraison->getPickupAt()?->format(DATE_ATOM),
                    'deliveredAt' => $livraison->getDeliveredAt()?->format(DATE_ATOM),
                    'lastLat' => $livraison->getLastLat() !== null ? (float)$livraison->getLastLat() : null,
                    'lastLng' => $livraison->getLastLng() !== null ? (float)$livraison->getLastLng() : null,
                    'livreur' => $livreur ? [
                        'id' => $livreur->getId(),
                        'fullName' => $livraison->getLivreur()->getFullName(), 
                        'telephone' => $livraison->getLivreur()->getUser()->getTelephone(),
                        'avatarUrl' => $livraison->getLivreur()->getAvatarUrl(),
                        'vehiculeType' => $livraison->getLivreur()->getVehiculeType(),
                    ] : null
                ];
            }

            $lignesData = array_map(function (LigneCommande $ligne) {
                $produit = $ligne->getProduit();
                
                return [
                    'id' => $ligne->getId(),
                    'quantity' => $ligne->getQuantity(),
                    'unitPrice' => (float)$ligne->getUnitPrice(),
                    'totalLigne' => (float)$ligne->getTotalLigne(),
                    'subtotal' => (float)$ligne->getTotalLigne(),
                    'produit' => [
                        'id' => $produit->getId(),
                        'name' => $produit->getName(),
                        'imageUrl' => $produit->getImageUrl(),
                    ],
                ];
            }, $sousCommande->getLignes()->toArray());

            $subtotal = array_reduce($lignesData, function($sum, $ligne) {
                return $sum + (float)$ligne['totalLigne'];
            }, 0.0);
            
            return [
                'id' => $sousCommande->getId(),
                'statut' => $sousCommande->getStatut(),
                'status' => $sousCommande->getStatut(),
                'prepEtaMinutes' => $sousCommande->getPrepEtaMinutes(),
                'updatedAt' => $sousCommande->getUpdatedAt()->format(DATE_ATOM),
                'ordre_collecte' => $sousCommande->getOrdreCollecte(),
                'is_recuperee' => $sousCommande->isRecuperee(),
                'recuperee_at' => $sousCommande->getRecupereeAt()?->format(DATE_ATOM),
                'enseigne' => [
                    'id' => $enseigne->getId(),
                    'tradeName' => $enseigne->getTradeName(),
                    'address' => $enseigne->getAddress(),
                    'isOpen' => $enseigne->isOpen(),
                    'avgPreparationsMinutes' => $enseigne->getAvgPreparationsMinutes(),
                    'latitude' => $enseigne->getLatitude() !== null ? (float)$enseigne->getLatitude() : null,
                    'longitude' => $enseigne->getLongitude() !== null ? (float)$enseigne->getLongitude() : null,
                ],
                'lignes' => $lignesData,
                'subtotal' => (float)$subtotal,
                'livraison' => $livraisonData
            ];
        }, $sousCommandes);

        $paiement = $c->getPaiement();
        $paiementData = null;
        if ($paiement) {
            $paiementData = [
                'id' => $paiement->getId(),
                'commandeId' => $c->getId(),
                'methode' => $paiement->getMethode(),
                'statut' => $paiement->getStatut(),
                'status' => $paiement->getStatut(),
                'reference' => $paiement->getReference(),
                'updatedAt' => $paiement->getUpdatedAt()->format(DATE_ATOM),
            ];
        }

        $livraisonCommande = null;
        foreach ($sousCommandes as $sc) {
            $livraison = $sc->getLivraison();
            if ($livraison && in_array($livraison->getStatut(), [
                'A_AFFECTER', 'ASSIGNEE', 'RECUPEREE', 
                'EN_ROUTE_CLIENT', 'EN_ATTENTE_CLIENT'
            ])) {
                $pickupPoints = [];
                foreach ($c->getSousCommandes() as $subCmd) {
                    if ($subCmd->getLivraison() && $subCmd->getLivraison()->getId() === $livraison->getId()) {
                        $ens = $subCmd->getEnseigne();
                        $pickupPoints[] = [
                            'id' => $subCmd->getId(),
                            'statut' => $subCmd->getStatut(),
                            'ordre_collecte' => $subCmd->getOrdreCollecte(),
                            'is_recuperee' => $subCmd->isRecuperee(),
                            'recuperee_at' => $subCmd->getRecupereeAt()?->format(DATE_ATOM),
                            'enseigne' => [
                                'id' => $ens->getId(),
                                'tradeName' => $ens->getTradeName(),
                                'address' => $ens->getAddress(),
                                'latitude' => $ens->getLatitude() !== null ? (float)$ens->getLatitude() : null,
                                'longitude' => $ens->getLongitude() !== null ? (float)$ens->getLongitude() : null,
                            ],
                        ];
                    }
                }
                
                usort($pickupPoints, fn($a, $b) => 
                    ($a['ordre_collecte'] ?? PHP_INT_MAX) <=> ($b['ordre_collecte'] ?? PHP_INT_MAX)
                );
                
                $livreur = $livraison->getLivreur();
                $livraisonCommande = [
                    'id' => $livraison->getId(),
                    'statut' => $livraison->getStatut(),
                    'livreurId' => $livreur?->getId(),
                    'livreur_full_name' => $livreur?->getFullName(),
                    'livreur_telephone' => $livreur?->getUser()?->getTelephone(),
                    'livreur_avatar_url' => $livreur?->getAvatarUrl(),
                    'livreur_vehicule_type' => $livreur?->getVehiculeType(),
                    'vehicule_requis' => $livraison->getVehiculeRequis(),
                    'distance_totale_km' => $livraison->getDistanceTotaleKm() !== null 
                        ? (float)round($livraison->getDistanceTotaleKm(), 2) 
                        : null,
                    'pickupAt' => $livraison->getPickupAt()?->format(DATE_ATOM),
                    'deliveredAt' => $livraison->getDeliveredAt()?->format(DATE_ATOM),
                    'lastLat' => $livraison->getLastLat() !== null ? (float)$livraison->getLastLat() : null,
                    'lastLng' => $livraison->getLastLng() !== null ? (float)$livraison->getLastLng() : null,
                    'pickupQrCode' => $livraison->getPickupQrCode(),
                    'pickupPinCode' => $livraison->getPickupPinCode(),
                    'pickupCodeExpiresAt' => $livraison->getPickupCodeExpiresAt()?->format(DATE_ATOM),
                    'pickup_points' => $pickupPoints,
                    'pickup_points_count' => count($pickupPoints),
                    'ready_points_count' => count(array_filter($pickupPoints, fn($p) => 
                        $p['statut'] === 'PRETE' && !$p['is_recuperee']
                    )),
                    'recovered_points_count' => count(array_filter($pickupPoints, fn($p) => 
                        $p['is_recuperee']
                    )),
                    'commande' => [
                        'id' => $c->getId(),
                        'statut' => $c->getStatut(),
                        'total' => (float)$c->getTotal(),
                        'qrCode' => $c->getQrCode(),
                        'pinCode' => $c->getPinCode(),
                        'deliveryAddress' => $c->getDeliveryAddress(),
                        'deliveryLat' => $c->getDeliveryLat() !== null ? (float)$c->getDeliveryLat() : null,
                        'deliveryLng' => $c->getDeliveryLng() !== null ? (float)$c->getDeliveryLng() : null,
                        'paiement' => $paiementData,
                    ],
                    'client' => [
                        'id' => $c->getClient()->getId(),
                        'fullName' => $c->getClient()->getFullName(),
                        'telephone' => $c->getClient()->getUser()->getTelephone(),
                    ],
                ];
                break;
            }
        }

        return $this->apiResponse->success([
            'id' => $c->getId(),
            'clientId' => $c->getClient()->getId(),
            'statut' => $c->getStatut(),
            'status' => $c->getStatut(),
            'qrCode' => $c->getQrCode(),
            'pinCode' => $c->getPinCode(),
            'total' => (float)$c->getTotal(),
            'deliveryAddress' => $c->getDeliveryAddress() ?? '',
            'deliveryCoordinates' => $c->getDeliveryLat() && $c->getDeliveryLng() ? [
                'lat' => (float)$c->getDeliveryLat(),
                'lng' => (float)$c->getDeliveryLng(),
            ] : null,
            'totaux' => [
                'produits' => (float)$c->getTotalProduits(),
                'livraison' => (float)$c->getTotalLivraison(),
                'total' => (float)$c->getTotal(),
            ],
            'createdAt' => $c->getCreatedAt()->format(DATE_ATOM),
            'paidAt' => $c->getPaidAt()?->format(DATE_ATOM),
            'canceledAt' => $c->getCanceledAt()?->format(DATE_ATOM),
            'sousCommandes' => $sousCommandesData,
            'paiement' => $paiementData,
            'livraison' => $livraisonCommande,
        ]);
    }

    // POST /api/commandes/{id}/annuler
    #[Route('/commandes/{id<\d+>}/annuler', name: 'api_commandes_cancel', methods: ['POST'])]
    public function cancel(int $id, EntityManagerInterface $em, CommandeRepository $repo): JsonResponse
    {
        $client = $this->requireClient();
        $c = $repo->find($id);
        if (!$c || $c->getClient()->getId() !== $client->getId()) {
            return $this->apiResponse->notFound('Commande');
        }

        if ($c->getStatut() === 'BROUILLON') {
            $c->setStatut('ANNULEE');
            $c->setCanceledAt(new \DateTimeImmutable());
            $em->flush();
        }

        return $this->apiResponse->success([
            'id' => $c->getId(),
            'statut' => $c->getStatut(),
            'status' => $c->getStatut(),
        ]);
    }

    // GET /api/commande/{id}/tracking
    #[Route('/commandes/{id<\d+>}/tracking', name: 'api_commandes_tracking', methods: ['GET'])]
    public function tracking(int $id): JsonResponse
    {
        $client = $this->requireClient();
        $c = $this->commandeRepo->find($id);
    
        if (!$c || $c->getClient()->getId() !== $client->getId()) {
            return $this->apiResponse->notFound('Commande');
        }

        $sousCommandes = $this->sousCommandeRepo->createQueryBuilder('sc')
            ->leftJoin('sc.enseigne', 'e')
            ->leftJoin('sc.livraison', 'l')
            ->leftJoin('l.livreur', 'liv')
            ->where('sc.commande = :commande')
            ->setParameter('commande', $c)
            ->getQuery()
            ->getResult();

        $trackingData = [
            'orderId' => $c->getId(),
            'orderStatus' => $c->getStatut(),
            'totalSteps' => 5,
            'currentStep' => $this->calculateCurrentStep($c),
            'steps' => [
                [
                    'key' => 'created',
                    'label' => 'Commande créée',
                    'status' => 'completed',
                    'timestamp' => $c->getCreatedAt()->format(DATE_ATOM),
                ],
                [
                    'key' => 'paid',
                    'label' => 'Paiement confirmé',
                    'status' => $c->getPaidAt() ? 'completed' : 'pending',
                    'timestamp' => $c->getPaidAt()?->format(DATE_ATOM),
                ],
                [
                    'key' => 'preparation',
                    'label' => 'Préparation en cours',
                    'status' => $this->getPreparationStatus($sousCommandes),
                    'timestamp' => null,
                    'details' => $this->getPreparationDetails($sousCommandes),
                ],
                [
                    'key' => 'delivery',
                    'label' => 'En livraison',
                    'status' => $this->getDeliveryStatus($sousCommandes),
                    'timestamp' => null,
                    'details' => $this->getDeliveryDetails($sousCommandes),
                ],
                [
                    'key' => 'delivered',
                    'label' => 'Livrée',
                    'status' => $c->getStatut() === 'LIVREE' ? 'completed' : 'pending',
                    'timestamp' => null,
                ],
            ],
            'deliveryInfo' => $this->getDeliveryTrackingInfo($sousCommandes),
        ];

        return $this->apiResponse->success($trackingData);
    }

    // ------------- helpers -------------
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

    private function calculateCurrentStep(Commande $commande): int
    {
        $status = $commande->getStatut();
    
        if ($status === 'LIVREE') return 5;
        if (in_array($status, ['EN_LIVRAISON', 'REMISE_LIVREUR'])) return 4;
        if (in_array($status, ['EN_PREPARATION', 'PRETE'])) return 3;
        if (in_array($status, ['PAYEE', 'VALIDEE'])) return 2;
        return 1;
    }

    private function getPreparationStatus(array $sousCommandes): string
    {
        $total = count($sousCommandes);
        $ready = 0;
        $inProgress = 0;

        foreach ($sousCommandes as $sc) {
            $statut = $sc->getStatut();
            if ($statut === 'PRETE') $ready++;
            if (in_array($statut, ['EN_PREPARATION', 'VALIDEE'])) $inProgress++;
        }

        if ($ready === $total) return 'completed';
        if ($inProgress > 0 || $ready > 0) return 'in_progress';
        return 'pending';
    }

    private function getPreparationDetails(array $sousCommandes): array
    {
        return array_map(function($sc) {
            return [
                'enseigne' => $sc->getEnseigne()->getTradeName(),
                'status' => $sc->getStatut(),
                'eta' => $sc->getPrepEtaMinutes() . ' min',
        ]   ;
        }, $sousCommandes);
    }

    private function getDeliveryStatus(array $sousCommandes): string
    {
        foreach ($sousCommandes as $sc) {
            $livraison = $sc->getLivraison();
            if ($livraison) {
                $statut = $livraison->getStatut();
                if (in_array($statut, ['EN_ROUTE_CLIENT', 'RECUPERATION_EN_COURS', 'ATTENTE_CLIENT'])) {
                    return 'in_progress';
                }
                if ($statut === 'LIVREE') {
                    return 'completed';
                }
            }
        }
        return 'pending';
    }

    private function getDeliveryDetails(array $sousCommandes): ?array
    {
        foreach ($sousCommandes as $sc) {
            $livraison = $sc->getLivraison();
            if ($livraison) {
                $livreur = $livraison->getLivreur();
                return [
                    'livraisonId' => $livraison->getId(),
                    'statut' => $livraison->getStatut(),
                    'livreur' => $livreur ? [
                        'id' => $livreur->getId(),
                        'vehiculeType' => $livreur->getVehiculeType(),
                    ] : null,
                    'pickupAt' => $livraison->getPickupAt()?->format(DATE_ATOM),
                ];
            }
        }
        return null;
    }

    private function getDeliveryTrackingInfo(array $sousCommandes): ?array
    {
        foreach ($sousCommandes as $sc) {
            $livraison = $sc->getLivraison();
            if ($livraison && $livraison->getLastLat() && $livraison->getLastLng()) {
                return [
                    'currentPosition' => [
                        'lat' => (float)$livraison->getLastLat(),
                        'lng' => (float)$livraison->getLastLng(),
                    ],
                    'status' => $livraison->getStatut(),
                    'updatedAt' => new \DateTimeImmutable(),
                ];
            }
        }
        return null;
    }
}