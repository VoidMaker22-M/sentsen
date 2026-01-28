<?php

namespace App\Controller\Admin;

use App\Entity\Livraison;
use App\Repository\LivraisonRepository;
use App\Repository\LivreurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin/livraisons')]
#[IsGranted('ROLE_ADMIN')]
class AdminLivraisonsController extends AbstractController
{
    public function __construct(
        private LivraisonRepository $livraisonRepository,
        private LivreurRepository $livreurRepository,
        private EntityManagerInterface $em
    ) {}

    /**
     * Liste paginée des livraisons avec filtres
     *
     * Filtres disponibles:
     * - statut: PENDING|ASSIGNED|IN_PROGRESS|DELIVERED|FAILED
     * - livreurId: ID du livreur
     * - dateFrom: Date de début (ISO 8601)
     * - dateTo: Date de fin (ISO 8601)
     * - q: Recherche (ID commande, nom client, nom livreur)
     */
    #[Route('', name: 'api_admin_livraisons_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = max(1, min(100, (int) $request->query->get('limit', 20)));
        $offset = ($page - 1) * $limit;

        // Récupérer les filtres
        $statut = $request->query->get('statut');
        $livreurId = $request->query->get('livreurId');
        $dateFrom = $request->query->get('dateFrom');
        $dateTo = $request->query->get('dateTo');
        $q = $request->query->get('q');

        // QueryBuilder principal pour les items
        $qb = $this->livraisonRepository->createQueryBuilder('l')
            ->leftJoin('l.commande', 'c')
            ->leftJoin('c.client', 'cl')
            ->leftJoin('cl.user', 'u')
            ->leftJoin('l.livreur', 'livreur')
            ->leftJoin('livreur.user', 'livreurUser')
            ->addSelect('c', 'cl', 'u', 'livreur', 'livreurUser')
            ->orderBy('l.createdAt', 'DESC');

        // Appliquer les filtres
        if ($statut) {
            $backendStatut = $this->mapAdminStatusToBackend($statut);
            if ($backendStatut) {
                if (is_array($backendStatut)) {
                    $qb->andWhere('l.statut IN (:statut)')
                       ->setParameter('statut', $backendStatut);
                } else {
                    $qb->andWhere('l.statut = :statut')
                       ->setParameter('statut', $backendStatut);
                }
            }
        }

        if ($livreurId) {
            $qb->andWhere('l.livreur = :livreurId')
               ->setParameter('livreurId', $livreurId);
        }

        if ($dateFrom) {
            try {
                $dateFromObj = new \DateTimeImmutable($dateFrom);
                $qb->andWhere('l.createdAt >= :dateFrom')
                   ->setParameter('dateFrom', $dateFromObj);
            } catch (\Exception $e) {
                // Ignorer si format invalide
            }
        }

        if ($dateTo) {
            try {
                $dateToObj = new \DateTimeImmutable($dateTo);
                $qb->andWhere('l.createdAt <= :dateTo')
                   ->setParameter('dateTo', $dateToObj);
            } catch (\Exception $e) {
                // Ignorer si format invalide
            }
        }

        if ($q) {
            $searchTerm = '%' . $q . '%';
            $qb->andWhere(
                $qb->expr()->orX(
                    $qb->expr()->like('CAST(c.id AS TEXT)', ':search'),
                    $qb->expr()->like('cl.fullName', ':search'),
                    $qb->expr()->like('livreur.fullName', ':search')
                )
            )->setParameter('search', $searchTerm);
        }

        // Compter le total (QueryBuilder séparé pour éviter problème avec groupBy)
        $countQb = $this->livraisonRepository->createQueryBuilder('l2')
            ->select('COUNT(DISTINCT l2.id)')
            ->leftJoin('l2.commande', 'c2')
            ->leftJoin('c2.client', 'cl2')
            ->leftJoin('l2.livreur', 'livreur2');

        // Réappliquer les mêmes filtres
        if ($statut) {
            $backendStatut = $this->mapAdminStatusToBackend($statut);
            if ($backendStatut) {
                if (is_array($backendStatut)) {
                    $countQb->andWhere('l2.statut IN (:statut)')
                           ->setParameter('statut', $backendStatut);
                } else {
                    $countQb->andWhere('l2.statut = :statut')
                           ->setParameter('statut', $backendStatut);
                }
            }
        }

        if ($livreurId) {
            $countQb->andWhere('l2.livreur = :livreurId')
                   ->setParameter('livreurId', $livreurId);
        }

        if ($dateFrom) {
            try {
                $dateFromObj = new \DateTimeImmutable($dateFrom);
                $countQb->andWhere('l2.createdAt >= :dateFrom')
                       ->setParameter('dateFrom', $dateFromObj);
            } catch (\Exception $e) {
                // Ignorer
            }
        }

        if ($dateTo) {
            try {
                $dateToObj = new \DateTimeImmutable($dateTo);
                $countQb->andWhere('l2.createdAt <= :dateTo')
                       ->setParameter('dateTo', $dateToObj);
            } catch (\Exception $e) {
                // Ignorer
            }
        }

        if ($q) {
            $searchTerm = '%' . $q . '%';
            $countQb->andWhere(
                $countQb->expr()->orX(
                    $countQb->expr()->like('CAST(c2.id AS TEXT)', ':search'),
                    $countQb->expr()->like('cl2.fullName', ':search'),
                    $countQb->expr()->like('livreur2.fullName', ':search')
                )
            )->setParameter('search', $searchTerm);
        }

        $total = $countQb->getQuery()->getSingleScalarResult();

        // Récupérer les items paginés
        $qb->setFirstResult($offset)->setMaxResults($limit);
        $livraisons = $qb->getQuery()->getResult();

        $items = array_map(
            fn(Livraison $l) => $this->formatLivraisonForList($l),
            $livraisons
        );

        return $this->json([
            'items' => $items,
            'total' => (int) $total,
            'page' => $page,
            'limit' => $limit,
            'totalPages' => (int) ceil($total / $limit),
        ]);
    }

    /**
     * Détail complet d'une livraison
     */
    #[Route('/{id<\d+>}', name: 'api_admin_livraisons_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $livraison = $this->livraisonRepository->find($id);

        if (!$livraison) {
            return $this->json(['error' => 'Livraison introuvable'], 404);
        }

        return $this->json($this->formatLivraisonDetail($livraison));
    }

    /**
     * Réassigner une livraison à un autre livreur
     *
     * Body: { "livreurId": 123 }
     */
    #[Route('/{id<\d+>}/reassign', name: 'api_admin_livraisons_reassign', methods: ['PATCH'])]
    public function reassign(int $id, Request $request): JsonResponse
    {
        $livraison = $this->livraisonRepository->find($id);

        if (!$livraison) {
            return $this->json(['error' => 'Livraison introuvable'], 404);
        }

        // Vérifier que la livraison peut être réassignée
        if (in_array($livraison->getStatut(), ['LIVREE', 'ECHEC'])) {
            return $this->json([
                'error' => 'Impossible de réassigner une livraison terminée ou en échec'
            ], 422);
        }

        $data = $request->toArray();
        $livreurId = $data['livreurId'] ?? null;

        if (!$livreurId) {
            return $this->json(['error' => 'livreurId requis'], 422);
        }

        $newLivreur = $this->livreurRepository->find($livreurId);

        if (!$newLivreur) {
            return $this->json(['error' => 'Livreur introuvable'], 404);
        }

        // Vérifier que le livreur est actif
        if (!$newLivreur->getUser()->isActive()) {
            return $this->json(['error' => 'Ce livreur n\'est pas actif'], 422);
        }

        // Vérifier que l'utilisateur a ROLE_LIVREUR
        if (!in_array('ROLE_LIVREUR', $newLivreur->getUser()->getRoles())) {
            return $this->json(['error' => 'Cet utilisateur n\'a pas le rôle LIVREUR'], 422);
        }

        $oldLivreur = $livraison->getLivreur();
        $livraison->setLivreur($newLivreur);

        // Si la livraison n'était pas encore assignée, passer au statut ASSIGNEE
        if ($livraison->getStatut() === 'A_AFFECTER') {
            $livraison->setStatut('ASSIGNEE');
        }

        $livraison->setUpdatedAt(new \DateTimeImmutable());

        $this->em->flush();

        // TODO: Ajouter audit trail via AuditService
        // $this->auditService->log('livraison.reassign', [
        //     'livraison_id' => $livraison->getId(),
        //     'old_livreur_id' => $oldLivreur?->getId(),
        //     'new_livreur_id' => $newLivreur->getId(),
        //     'admin_id' => $this->getUser()->getId(),
        // ]);

        return $this->json([
            'success' => true,
            'message' => 'Livraison réassignée avec succès',
            'livraison' => $this->formatLivraisonDetail($livraison),
        ]);
    }

    /**
     * Suivi GPS d'une livraison
     *
     * Retourne la dernière position connue du livreur
     */
    #[Route('/{id<\d+>}/tracking', name: 'api_admin_livraisons_tracking', methods: ['GET'])]
    public function tracking(int $id): JsonResponse
    {
        $livraison = $this->livraisonRepository->find($id);

        if (!$livraison) {
            return $this->json(['error' => 'Livraison introuvable'], 404);
        }

        // TODO: Si un système de stockage de positions GPS existe (table tracking_points),
        // récupérer l'historique complet des positions
        // Pour l'instant, on retourne uniquement la dernière position connue

        return $this->json([
            'livraison_id' => $livraison->getId(),
            'statut' => $this->mapBackendStatusToAdmin($livraison->getStatut()),
            'current_position' => [
                'latitude' => $livraison->getLastLat(),
                'longitude' => $livraison->getLastLng(),
                'updated_at' => $livraison->getUpdatedAt()->format(DATE_ATOM),
            ],
            'livreur' => $livraison->getLivreur() ? [
                'id' => $livraison->getLivreur()->getId(),
                'fullName' => $livraison->getLivreur()->getFullName(),
                'vehiculeType' => $livraison->getLivreur()->getVehiculeType(),
            ] : null,
            'destination' => [
                'address' => $livraison->getCommande()->getDeliveryAddress(),
                'latitude' => $livraison->getCommande()->getDeliveryLat(),
                'longitude' => $livraison->getCommande()->getDeliveryLng(),
            ],
            // TODO: Ajouter un tableau d'historique si stockage disponible
            // 'history' => $trackingPoints,
        ]);
    }

    // ===================== HELPER METHODS =====================

    /**
     * Convertit le statut admin vers le(s) statut(s) backend
     */
    private function mapAdminStatusToBackend(string $adminStatus): string|array|null
    {
        return match (strtoupper($adminStatus)) {
            'PENDING' => 'A_AFFECTER',
            'ASSIGNED' => 'ASSIGNEE',
            'IN_PROGRESS' => ['EN_COURS', 'RECUPEREE', 'EN_ROUTE_CLIENT', 'EN_ATTENTE_CLIENT'],
            'DELIVERED' => 'LIVREE',
            'FAILED' => 'ECHEC',
            default => null,
        };
    }

    /**
     * Convertit le statut backend vers le statut admin
     */
    private function mapBackendStatusToAdmin(string $backendStatus): string
    {
        return match ($backendStatus) {
            'A_AFFECTER' => 'PENDING',
            'ASSIGNEE' => 'ASSIGNED',
            'EN_COURS', 'RECUPEREE', 'EN_ROUTE_CLIENT', 'EN_ATTENTE_CLIENT' => 'IN_PROGRESS',
            'LIVREE' => 'DELIVERED',
            'ECHEC' => 'FAILED',
            default => 'PENDING',
        };
    }

    /**
     * Format une livraison pour la liste
     */
    private function formatLivraisonForList(Livraison $livraison): array
    {
        $commande = $livraison->getCommande();
        $client = $commande->getClient();
        $livreur = $livraison->getLivreur();

        return [
            'id' => $livraison->getId(),
            'statut' => $this->mapBackendStatusToAdmin($livraison->getStatut()),
            'commandeId' => $commande->getId(),
            'client' => [
                'id' => $client->getId(),
                'fullName' => $client->getFullName(),
                'phone' => $client->getUser()->getTelephone(),
            ],
            'livreur' => $livreur ? [
                'id' => $livreur->getId(),
                'fullName' => $livreur->getFullName(),
                'vehiculeType' => $livreur->getVehiculeType(),
            ] : null,
            'deliveryAddress' => $commande->getDeliveryAddress(),
            'distanceKm' => $livraison->getDistanceTotaleKm(),
            'vehiculeRequis' => $livraison->getVehiculeRequis(),
            'createdAt' => $livraison->getCreatedAt()->format(DATE_ATOM),
            'pickupAt' => $livraison->getPickupAt()?->format(DATE_ATOM),
            'deliveredAt' => $livraison->getDeliveredAt()?->format(DATE_ATOM),
        ];
    }

    /**
     * Format une livraison avec tous les détails
     */
    private function formatLivraisonDetail(Livraison $livraison): array
    {
        $commande = $livraison->getCommande();
        $client = $commande->getClient();
        $livreur = $livraison->getLivreur();

        // Points de collecte (enseignes)
        $pickupPoints = [];
        foreach ($commande->getSousCommandes() as $sc) {
            $enseigne = $sc->getEnseigne();
            $pickupPoints[] = [
                'id' => $sc->getId(),
                'statut' => $sc->getStatut(),
                'ordreCollecte' => $sc->getOrdreCollecte(),
                'isRecuperee' => $sc->isRecuperee(),
                'recupereeAt' => $sc->getRecupereeAt()?->format(DATE_ATOM),
                'enseigne' => [
                    'id' => $enseigne->getId(),
                    'tradeName' => $enseigne->getTradeName(),
                    'address' => $enseigne->getAddress(),
                    'latitude' => $enseigne->getLatitude(),
                    'longitude' => $enseigne->getLongitude(),
                    'phone' => $enseigne->getUser()->getTelephone(),
                ],
            ];
        }

        // Trier par ordre de collecte
        usort($pickupPoints, fn($a, $b) =>
            ($a['ordreCollecte'] ?? PHP_INT_MAX) <=> ($b['ordreCollecte'] ?? PHP_INT_MAX)
        );

        return [
            'id' => $livraison->getId(),
            'statut' => $this->mapBackendStatusToAdmin($livraison->getStatut()),
            'vehiculeRequis' => $livraison->getVehiculeRequis(),
            'distanceTotaleKm' => $livraison->getDistanceTotaleKm(),
            'pickupAt' => $livraison->getPickupAt()?->format(DATE_ATOM),
            'deliveredAt' => $livraison->getDeliveredAt()?->format(DATE_ATOM),
            'createdAt' => $livraison->getCreatedAt()->format(DATE_ATOM),
            'updatedAt' => $livraison->getUpdatedAt()->format(DATE_ATOM),

            // Position GPS actuelle
            'position' => [
                'latitude' => $livraison->getLastLat(),
                'longitude' => $livraison->getLastLng(),
            ],

            // Codes de vérification pickup
            'pickupCodes' => [
                'qrCode' => $livraison->getPickupQrCode(),
                'pinCode' => $livraison->getPickupPinCode(),
                'expiresAt' => $livraison->getPickupCodeExpiresAt()?->format(DATE_ATOM),
                'attempts' => $livraison->getPickupAttempts(),
            ],

            // Commande associée
            'commande' => [
                'id' => $commande->getId(),
                'statut' => $commande->getStatut(),
                'total' => (float) $commande->getTotal(),
                'totalProduits' => (float) $commande->getTotalProduits(),
                'totalLivraison' => (float) $commande->getTotalLivraison(),
                'deliveryAddress' => $commande->getDeliveryAddress(),
                'deliveryLat' => $commande->getDeliveryLat(),
                'deliveryLng' => $commande->getDeliveryLng(),
                'createdAt' => $commande->getCreatedAt()->format(DATE_ATOM),
            ],

            // Client
            'client' => [
                'id' => $client->getId(),
                'fullName' => $client->getFullName(),
                'phone' => $client->getUser()->getTelephone(),
                'email' => $client->getUser()->getEmail(),
            ],

            // Livreur
            'livreur' => $livreur ? [
                'id' => $livreur->getId(),
                'fullName' => $livreur->getFullName(),
                'phone' => $livreur->getUser()->getTelephone(),
                'email' => $livreur->getUser()->getEmail(),
                'vehiculeType' => $livreur->getVehiculeType(),
                'isAvailable' => $livreur->isAvailable(),
            ] : null,

            // Points de collecte
            'pickupPoints' => $pickupPoints,
        ];
    }
}
