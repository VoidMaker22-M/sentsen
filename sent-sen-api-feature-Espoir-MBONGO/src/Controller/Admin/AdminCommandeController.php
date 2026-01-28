<?php

namespace App\Controller\Admin;

use App\Repository\CommandeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin/commandes')]
#[IsGranted('ROLE_ADMIN')]
class AdminCommandeController extends AbstractController
{
    private const DEFAULT_LIMIT = 20;
    private const MAX_LIMIT = 100;

    public function __construct(
        private CommandeRepository $commandeRepository
    ) {}

    /**
     * GET /api/admin/commandes
     */
    #[Route('', name: 'api_admin_commandes_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page = max(1, (int)$request->query->get('page', 1));
        $limit = min(self::MAX_LIMIT, max(1, (int)$request->query->get('limit', self::DEFAULT_LIMIT)));
        $offset = ($page - 1) * $limit;

        $qb = $this->commandeRepository->createQueryBuilder('c')
            ->leftJoin('c.client', 'cli')
            ->leftJoin('cli.user', 'u')
            ->leftJoin('c.paiement', 'p');

        // Filtres
        $statut = $request->query->get('statut');
        if ($statut) {
            $qb->andWhere('c.statut = :statut')
                ->setParameter('statut', $statut);
        }

        $clientId = $request->query->get('clientId');
        if ($clientId) {
            $qb->andWhere('c.client = :clientId')
                ->setParameter('clientId', (int)$clientId);
        }

        $dateFrom = $request->query->get('dateFrom');
        if ($dateFrom) {
            $qb->andWhere('c.createdAt >= :dateFrom')
                ->setParameter('dateFrom', new \DateTimeImmutable($dateFrom));
        }

        $dateTo = $request->query->get('dateTo');
        if ($dateTo) {
            $qb->andWhere('c.createdAt <= :dateTo')
                ->setParameter('dateTo', new \DateTimeImmutable($dateTo));
        }

        $enseigneId = $request->query->get('enseigneId');
        if ($enseigneId) {
            $qb->innerJoin('c.sousCommandes', 'sc')
                ->andWhere('sc.enseigne = :enseigneId')
                ->setParameter('enseigneId', (int)$enseigneId);
        }

        // Comptage total
        $total = (clone $qb)->select('COUNT(DISTINCT c.id)')->getQuery()->getSingleScalarResult();

        // Tri et pagination
        $commandes = $qb->distinct()
            ->orderBy('c.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();

        $items = array_map(fn($c) => $this->formatCommande($c), $commandes);

        return $this->json([
            'items' => $items,
            'page' => $page,
            'limit' => $limit,
            'total' => (int)$total,
            'totalPages' => (int)ceil($total / $limit),
        ]);
    }

    /**
     * GET /api/admin/commandes/{id}
     */
    #[Route('/{id<\d+>}', name: 'api_admin_commandes_detail', methods: ['GET'])]
    public function detail(int $id): JsonResponse
    {
        $commande = $this->commandeRepository->createQueryBuilder('c')
            ->leftJoin('c.client', 'cli')
            ->leftJoin('cli.user', 'u')
            ->leftJoin('c.paiement', 'p')
            ->leftJoin('c.sousCommandes', 'sc')
            ->leftJoin('sc.enseigne', 'e')
            ->leftJoin('sc.livraison', 'l')
            ->leftJoin('sc.lignes', 'ligne')
            ->leftJoin('ligne.produit', 'prod')
            ->addSelect('cli', 'u', 'p', 'sc', 'e', 'l', 'ligne', 'prod')
            ->where('c.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();

        if (!$commande) {
            throw new NotFoundHttpException('Commande introuvable');
        }

        return $this->json($this->formatCommande($commande, true));
    }

    private function formatCommande($commande, bool $detailed = false): array
    {
        $data = [
            'id' => $commande->getId(),
            'statut' => $commande->getStatut(),
            'total' => (float)$commande->getTotal(),
            'totalProduits' => (float)$commande->getTotalProduits(),
            'totalLivraison' => (float)$commande->getTotalLivraison(),
            'deliveryAddress' => $commande->getDeliveryAddress(),
            'deliveryCoordinates' => $commande->getDeliveryLat() && $commande->getDeliveryLng() ? [
                'lat' => (float)$commande->getDeliveryLat(),
                'lng' => (float)$commande->getDeliveryLng(),
            ] : null,
            'createdAt' => $commande->getCreatedAt()->format(DATE_ATOM),
            'paidAt' => $commande->getPaidAt()?->format(DATE_ATOM),
            'canceledAt' => $commande->getCanceledAt()?->format(DATE_ATOM),
            'client' => [
                'id' => $commande->getClient()->getId(),
                'fullName' => $commande->getClient()->getFullName(),
                'email' => $commande->getClient()->getUser()->getEmail(),
            ],
            'paiement' => null,
        ];

        $paiement = $commande->getPaiement();
        if ($paiement) {
            $data['paiement'] = [
                'id' => $paiement->getId(),
                'methode' => $paiement->getMethode(),
                'statut' => $paiement->getStatut(),
                'reference' => $paiement->getReference(),
            ];
        }

        if ($detailed) {
            $sousCommandes = [];
            foreach ($commande->getSousCommandes() as $sc) {
                $lignes = [];
                foreach ($sc->getLignes() as $ligne) {
                    $lignes[] = [
                        'id' => $ligne->getId(),
                        'produit' => [
                            'id' => $ligne->getProduit()->getId(),
                            'name' => $ligne->getProduit()->getName(),
                        ],
                        'quantity' => $ligne->getQuantity(),
                        'unitPrice' => (float)$ligne->getUnitPrice(),
                        'totalLigne' => (float)$ligne->getTotalLigne(),
                    ];
                }

                $sousCommandes[] = [
                    'id' => $sc->getId(),
                    'statut' => $sc->getStatut(),
                    'prepEtaMinutes' => $sc->getPrepEtaMinutes(),
                    'enseigne' => [
                        'id' => $sc->getEnseigne()->getId(),
                        'tradeName' => $sc->getEnseigne()->getTradeName(),
                    ],
                    'livraison' => $sc->getLivraison() ? [
                        'id' => $sc->getLivraison()->getId(),
                        'statut' => $sc->getLivraison()->getStatut(),
                    ] : null,
                    'lignes' => $lignes,
                ];
            }

            $data['sousCommandes'] = $sousCommandes;
        }

        return $data;
    }
}