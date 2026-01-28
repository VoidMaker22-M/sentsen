<?php

namespace App\Controller\Admin;

use App\Entity\Commande;
use App\Repository\CommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin/commandes')]
#[IsGranted('ROLE_ADMIN')]
class AdminCommandesController extends AbstractController
{
    private const DEFAULT_LIMIT = 20;
    private const MAX_LIMIT = 100;

    public function __construct(
        private CommandeRepository $commandeRepository,
        private EntityManagerInterface $entityManager
    ) {}

    /**
     * GET /api/admin/commandes
     * Liste paginée des commandes avec filtres
     *
     * Query params:
     * - page (int, default 1)
     * - limit (int, default 20, max 100)
     * - statut (string, optionnel)
     * - dateFrom (string ISO8601, optionnel)
     * - dateTo (string ISO8601, optionnel)
     * - clientId (int, optionnel)
     * - enseigneId (int, optionnel)
     * - q (string, recherche libre: id commande, nom/email/téléphone client)
     */
    #[Route('', name: 'api_admin_commandes_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page = max(1, (int)$request->query->get('page', 1));
        $limit = min(self::MAX_LIMIT, max(1, (int)$request->query->get('limit', self::DEFAULT_LIMIT)));
        $offset = ($page - 1) * $limit;

        $qb = $this->commandeRepository->createQueryBuilder('c')
            ->leftJoin('c.client', 'cl')
            ->leftJoin('cl.user', 'u')
            ->leftJoin('c.sousCommandes', 'sc')
            ->leftJoin('sc.enseigne', 'e')
            ->leftJoin('c.paiement', 'p')
            ->addSelect('cl', 'u', 'sc', 'e', 'p');

        // Filtre par statut
        $statut = $request->query->get('statut');
        if ($statut) {
            $qb->andWhere('c.statut = :statut')
                ->setParameter('statut', $statut);
        }

        // Filtre par date (from)
        $dateFrom = $request->query->get('dateFrom');
        if ($dateFrom) {
            try {
                $dateFromObj = new \DateTimeImmutable($dateFrom);
                $qb->andWhere('c.createdAt >= :dateFrom')
                    ->setParameter('dateFrom', $dateFromObj);
            } catch (\Exception $e) {
                // Date invalide, on ignore
            }
        }

        // Filtre par date (to)
        $dateTo = $request->query->get('dateTo');
        if ($dateTo) {
            try {
                $dateToObj = new \DateTimeImmutable($dateTo);
                $qb->andWhere('c.createdAt <= :dateTo')
                    ->setParameter('dateTo', $dateToObj);
            } catch (\Exception $e) {
                // Date invalide, on ignore
            }
        }

        // Filtre par client
        $clientId = $request->query->get('clientId');
        if ($clientId) {
            $qb->andWhere('cl.id = :clientId')
                ->setParameter('clientId', (int)$clientId);
        }

        // Filtre par enseigne (recherche dans les sous-commandes)
        $enseigneId = $request->query->get('enseigneId');
        if ($enseigneId) {
            $qb->andWhere('e.id = :enseigneId')
                ->setParameter('enseigneId', (int)$enseigneId);
        }

        // Recherche libre (q)
        $q = $request->query->get('q');
        if ($q) {
            $qb->andWhere(
                $qb->expr()->orX(
                    $qb->expr()->like('CAST(c.id AS text)', ':q'),
                    $qb->expr()->like('cl.fullName', ':q'),
                    $qb->expr()->like('u.email', ':q'),
                    $qb->expr()->like('u.telephone', ':q')
                )
            )->setParameter('q', '%' . $q . '%');
        }

        // Comptage total - créer un QueryBuilder séparé pour éviter les conflits avec groupBy
        $countQb = $this->commandeRepository->createQueryBuilder('c2')
            ->select('COUNT(DISTINCT c2.id)')
            ->leftJoin('c2.client', 'cl2')
            ->leftJoin('cl2.user', 'u2')
            ->leftJoin('c2.sousCommandes', 'sc2')
            ->leftJoin('sc2.enseigne', 'e2');

        // Réappliquer tous les filtres
        if ($statut) {
            $countQb->andWhere('c2.statut = :statut')->setParameter('statut', $statut);
        }
        if ($dateFrom) {
            try {
                $dateFromObj = new \DateTimeImmutable($dateFrom);
                $countQb->andWhere('c2.createdAt >= :dateFrom')->setParameter('dateFrom', $dateFromObj);
            } catch (\Exception $e) {}
        }
        if ($dateTo) {
            try {
                $dateToObj = new \DateTimeImmutable($dateTo);
                $countQb->andWhere('c2.createdAt <= :dateTo')->setParameter('dateTo', $dateToObj);
            } catch (\Exception $e) {}
        }
        if ($clientId) {
            $countQb->andWhere('cl2.id = :clientId')->setParameter('clientId', (int)$clientId);
        }
        if ($enseigneId) {
            $countQb->andWhere('e2.id = :enseigneId')->setParameter('enseigneId', (int)$enseigneId);
        }
        if ($q) {
            $countQb->andWhere(
                $countQb->expr()->orX(
                    $countQb->expr()->like('CAST(c2.id AS text)', ':q'),
                    $countQb->expr()->like('cl2.fullName', ':q'),
                    $countQb->expr()->like('u2.email', ':q'),
                    $countQb->expr()->like('u2.telephone', ':q')
                )
            )->setParameter('q', '%' . $q . '%');
        }

        $total = $countQb->getQuery()->getSingleScalarResult();

        // Tri et pagination
        $commandes = $qb->orderBy('c.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();

        $items = array_map(fn(Commande $c) => $this->formatCommandeForList($c), $commandes);

        return $this->json([
            'items' => $items,
            'total' => (int)$total,
            'page' => $page,
            'limit' => $limit,
            'totalPages' => (int)ceil($total / $limit),
        ]);
    }

    /**
     * GET /api/admin/commandes/{id}
     * Détail complet d'une commande
     */
    #[Route('/{id}', name: 'api_admin_commandes_detail', methods: ['GET'])]
    public function detail(int $id): JsonResponse
    {
        $commande = $this->commandeRepository->createQueryBuilder('c')
            ->leftJoin('c.client', 'cl')
            ->leftJoin('cl.user', 'u')
            ->leftJoin('c.sousCommandes', 'sc')
            ->leftJoin('sc.enseigne', 'e')
            ->leftJoin('sc.lignes', 'lc')
            ->leftJoin('lc.produit', 'pr')
            ->leftJoin('sc.livraison', 'liv')
            ->leftJoin('liv.livreur', 'livreur')
            ->leftJoin('livreur.user', 'livreurUser')
            ->leftJoin('c.paiement', 'p')
            ->addSelect('cl', 'u', 'sc', 'e', 'lc', 'pr', 'liv', 'livreur', 'livreurUser', 'p')
            ->where('c.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();

        if (!$commande) {
            return $this->json(['error' => 'Commande introuvable'], 404);
        }

        return $this->json($this->formatCommandeDetail($commande));
    }

    /**
     * PATCH /api/admin/commandes/{id}/cancel
     * Annulation administrative d'une commande
     */
    #[Route('/{id}/cancel', name: 'api_admin_commandes_cancel', methods: ['PATCH', 'POST'])]
    public function cancel(int $id, Request $request): JsonResponse
    {
        $commande = $this->commandeRepository->find($id);

        if (!$commande) {
            return $this->json(['error' => 'Commande introuvable'], 404);
        }

        // Validation du motif
        $data = json_decode($request->getContent(), true);
        $motif = $data['motif'] ?? '';

        if (strlen($motif) < 10) {
            return $this->json([
                'error' => 'Validation échouée',
                'details' => ['motif' => ['Le motif doit contenir au moins 10 caractères']],
            ], 422);
        }

        // Vérifier que la commande est annulable
        $nonAnnulableStatuts = ['LIVREE', 'ANNULEE'];
        if (in_array($commande->getStatut(), $nonAnnulableStatuts, true)) {
            return $this->json([
                'error' => 'Cette commande ne peut pas être annulée',
                'details' => ['statut' => ['Impossible d\'annuler une commande déjà livrée ou annulée']],
            ], 422);
        }

        // TODO: Créer un log d'audit via AuditService (si disponible)
        // $this->auditService->log('COMMANDE_ANNULEE', 'Commande', $id, ['motif' => $motif]);

        // Annuler la commande
        $commande->setStatut('ANNULEE');
        $commande->setCanceledAt(new \DateTimeImmutable());

        // Annuler toutes les sous-commandes
        foreach ($commande->getSousCommandes() as $sc) {
            if ($sc->getStatut() !== 'LIVREE') {
                $sc->setStatut('ANNULEE');
            }
        }

        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'Commande annulée avec succès',
            'commande' => $this->formatCommandeDetail($commande),
        ]);
    }

    /**
     * GET /api/admin/commandes/stats
     * Statistiques pour le Command Center
     *
     * Query params:
     * - range (string): 7d, 30d, custom (default: 7d)
     * - from (string ISO8601, requis si range=custom)
     * - to (string ISO8601, requis si range=custom)
     */
    #[Route('/stats', name: 'api_admin_commandes_stats', methods: ['GET'], priority: 2)]
    public function stats(Request $request): JsonResponse
    {
        $range = $request->query->get('range', '7d');

        // Déterminer la période
        $now = new \DateTimeImmutable();
        $from = null;
        $to = $now;

        switch ($range) {
            case '7d':
                $from = $now->modify('-7 days');
                break;
            case '30d':
                $from = $now->modify('-30 days');
                break;
            case 'custom':
                $fromStr = $request->query->get('from');
                $toStr = $request->query->get('to');
                if ($fromStr && $toStr) {
                    try {
                        $from = new \DateTimeImmutable($fromStr);
                        $to = new \DateTimeImmutable($toStr);
                    } catch (\Exception $e) {
                        return $this->json(['error' => 'Dates invalides'], 400);
                    }
                } else {
                    return $this->json(['error' => 'Paramètres from et to requis pour range=custom'], 400);
                }
                break;
            default:
                $from = $now->modify('-7 days');
        }

        // Série temporelle (groupé par jour)
        $seriesQb = $this->commandeRepository->createQueryBuilder('c')
            ->select('DATE(c.createdAt) as date', 'COUNT(c.id) as count', 'SUM(CAST(c.total AS FLOAT)) as ca')
            ->where('c.createdAt >= :from')
            ->andWhere('c.createdAt <= :to')
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->groupBy('date')
            ->orderBy('date', 'ASC');

        $seriesData = $seriesQb->getQuery()->getResult();

        // KPIs globaux
        $kpisQb = $this->commandeRepository->createQueryBuilder('c')
            ->select('COUNT(c.id) as total', 'SUM(CAST(c.total AS FLOAT)) as ca', 'AVG(CAST(c.total AS FLOAT)) as avg')
            ->where('c.createdAt >= :from')
            ->andWhere('c.createdAt <= :to')
            ->setParameter('from', $from)
            ->setParameter('to', $to);

        $kpisData = $kpisQb->getQuery()->getSingleResult();

        // Répartition par statut
        $byStatusQb = $this->commandeRepository->createQueryBuilder('c')
            ->select('c.statut as status', 'COUNT(c.id) as count')
            ->where('c.createdAt >= :from')
            ->andWhere('c.createdAt <= :to')
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->groupBy('c.statut');

        $byStatusData = $byStatusQb->getQuery()->getResult();

        // Mapper les statuts vers ceux attendus par le frontend
        $byStatus = [];
        foreach ($byStatusData as $row) {
            $status = $this->mapStatutToFrontend($row['status']);
            $byStatus[$status] = isset($byStatus[$status]) ? $byStatus[$status] + (int)$row['count'] : (int)$row['count'];
        }

        // Formater la série
        $series = array_map(function ($row) {
            return [
                'date' => $row['date'],
                'count' => (int)$row['count'],
                'ca' => (float)($row['ca'] ?? 0),
            ];
        }, $seriesData);

        return $this->json([
            'series' => $series,
            'kpis' => [
                'total' => (int)$kpisData['total'],
                'ca' => (float)($kpisData['ca'] ?? 0),
                'avg' => (float)($kpisData['avg'] ?? 0),
            ],
            'byStatus' => $byStatus,
        ]);
    }

    /**
     * Formatte une commande pour la liste
     */
    private function formatCommandeForList(Commande $commande): array
    {
        $client = $commande->getClient();
        $user = $client ? $client->getUser() : null;

        // Compter les enseignes distinctes
        $enseignes = [];
        foreach ($commande->getSousCommandes() as $sc) {
            if ($sc->getEnseigne()) {
                $enseignes[$sc->getEnseigne()->getId()] = true;
            }
        }

        // Utiliser "statut" pour correspondre au frontend
        return [
            'id' => $commande->getId(),
            'statut' => $commande->getStatut(), // Statut brut backend
            'total' => (float)$commande->getTotal(),
            'totalProduits' => (float)$commande->getTotalProduits(),
            'totalLivraison' => (float)$commande->getTotalLivraison(),
            'deliveryAddress' => $commande->getDeliveryAddress(),
            'deliveryCoordinates' => $commande->getDeliveryLat() && $commande->getDeliveryLng() ? [
                'lat' => $commande->getDeliveryLat(),
                'lng' => $commande->getDeliveryLng(),
            ] : null,
            'createdAt' => $commande->getCreatedAt()->format(DATE_ATOM),
            'paidAt' => $commande->getPaidAt() ? $commande->getPaidAt()->format(DATE_ATOM) : null,
            'canceledAt' => $commande->getCanceledAt() ? $commande->getCanceledAt()->format(DATE_ATOM) : null,
            'client' => [
                'id' => $client ? $client->getId() : null,
                'fullName' => $client ? $client->getFullName() : 'Client supprimé',
                'email' => $user ? $user->getEmail() : null,
            ],
            'paiement' => null, // TODO: inclure si nécessaire
        ];
    }

    /**
     * Formatte une commande pour le détail complet
     */
    private function formatCommandeDetail(Commande $commande): array
    {
        $client = $commande->getClient();
        $user = $client ? $client->getUser() : null;

        $sousCommandes = [];

        foreach ($commande->getSousCommandes() as $sc) {
            $lignes = [];
            foreach ($sc->getLignes() as $ligne) {
                $produit = $ligne->getProduit();
                $lignes[] = [
                    'id' => $ligne->getId(),
                    'produit' => [
                        'id' => $produit ? $produit->getId() : null,
                        'name' => $produit ? $produit->getName() : 'Produit supprimé',
                    ],
                    'quantity' => $ligne->getQuantity(),
                    'unitPrice' => (float)$ligne->getUnitPrice(),
                    'totalLigne' => (float)$ligne->getTotalLigne(),
                ];
            }

            $enseigne = $sc->getEnseigne();
            $livraison = $sc->getLivraison();

            $sousCommandes[] = [
                'id' => $sc->getId(),
                'statut' => $sc->getStatut(), // Statut brut backend
                'prepEtaMinutes' => $sc->getPrepEtaMinutes(),
                'enseigne' => [
                    'id' => $enseigne ? $enseigne->getId() : null,
                    'tradeName' => $enseigne ? $enseigne->getTradeName() : 'Enseigne supprimée',
                ],
                'livraison' => $livraison ? [
                    'id' => $livraison->getId(),
                    'statut' => $livraison->getStatut(),
                ] : null,
                'lignes' => $lignes,
            ];
        }

        $paiement = $commande->getPaiement();

        return [
            'id' => $commande->getId(),
            'statut' => $commande->getStatut(), // Statut brut backend
            'total' => (float)$commande->getTotal(),
            'totalProduits' => (float)$commande->getTotalProduits(),
            'totalLivraison' => (float)$commande->getTotalLivraison(),
            'deliveryAddress' => $commande->getDeliveryAddress(),
            'deliveryCoordinates' => $commande->getDeliveryLat() && $commande->getDeliveryLng() ? [
                'lat' => $commande->getDeliveryLat(),
                'lng' => $commande->getDeliveryLng(),
            ] : null,
            'createdAt' => $commande->getCreatedAt()->format(DATE_ATOM),
            'paidAt' => $commande->getPaidAt() ? $commande->getPaidAt()->format(DATE_ATOM) : null,
            'canceledAt' => $commande->getCanceledAt() ? $commande->getCanceledAt()->format(DATE_ATOM) : null,
            'client' => [
                'id' => $client ? $client->getId() : null,
                'fullName' => $client ? $client->getFullName() : 'Client supprimé',
                'email' => $user ? $user->getEmail() : null,
            ],
            'paiement' => $paiement ? [
                'id' => $paiement->getId(),
                'methode' => $paiement->getMethode(),
                'statut' => $paiement->getStatut(),
                'reference' => $paiement->getReference() ?? '',
            ] : null,
            'sousCommandes' => $sousCommandes,
        ];
    }

    /**
     * Mappe les statuts backend vers le format frontend
     *
     * Mapping:
     * - BROUILLON, A_VALIDER, VALIDEE, EN_PREPARATION, PRETE → IN_PROGRESS
     * - EN_LIVRAISON → IN_DELIVERY
     * - LIVREE → DELIVERED
     * - ANNULEE → CANCELLED
     */
    private function mapStatutToFrontend(string $statut): string
    {
        return match ($statut) {
            'BROUILLON', 'A_VALIDER', 'VALIDEE', 'EN_PREPARATION', 'PRETE' => 'IN_PROGRESS',
            'EN_LIVRAISON' => 'IN_DELIVERY',
            'LIVREE' => 'DELIVERED',
            'ANNULEE' => 'CANCELLED',
            // Livraison
            'A_AFFECTER', 'ASSIGNEE', 'RECUPEREE', 'EN_ROUTE_CLIENT', 'EN_ATTENTE_CLIENT' => 'IN_PROGRESS',
            'ECHEC' => 'FAILED',
            default => $statut,
        };
    }

    /**
     * Extrait le prénom d'un fullName
     */
    private function extractFirstName(?string $fullName): ?string
    {
        if (!$fullName) return null;
        $parts = explode(' ', trim($fullName), 2);
        return $parts[0] ?? null;
    }

    /**
     * Extrait le nom de famille d'un fullName
     */
    private function extractLastName(?string $fullName): ?string
    {
        if (!$fullName) return null;
        $parts = explode(' ', trim($fullName), 2);
        return $parts[1] ?? '';
    }
}
