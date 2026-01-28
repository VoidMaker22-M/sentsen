<?php

namespace App\Controller\Admin;

use App\Repository\LivraisonRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin/livraisons')]
#[IsGranted('ROLE_ADMIN')]
class AdminLivraisonController extends AbstractController
{
    private const DEFAULT_LIMIT = 20;
    private const MAX_LIMIT = 100;

    public function __construct(
        private LivraisonRepository $livraisonRepository
    ) {}

    #[Route('', name: 'api_admin_livraisons_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page = max(1, (int)$request->query->get('page', 1));
        $limit = min(self::MAX_LIMIT, max(1, (int)$request->query->get('limit', self::DEFAULT_LIMIT)));
        $offset = ($page - 1) * $limit;

        $qb = $this->livraisonRepository->createQueryBuilder('l')
            ->leftJoin('l.commande', 'c')
            ->leftJoin('l.livreur', 'liv')
            ->addSelect('c', 'liv');

        $statut = $request->query->get('statut');
        if ($statut) {
            $qb->andWhere('l.statut = :statut')->setParameter('statut', $statut);
        }

        $livreurId = $request->query->get('livreurId');
        if ($livreurId) {
            $qb->andWhere('l.livreur = :livreurId')->setParameter('livreurId', (int)$livreurId);
        }

        $dateFrom = $request->query->get('dateFrom');
        if ($dateFrom) {
            $qb->andWhere('l.createdAt >= :dateFrom')->setParameter('dateFrom', new \DateTimeImmutable($dateFrom));
        }

        $dateTo = $request->query->get('dateTo');
        if ($dateTo) {
            $qb->andWhere('l.createdAt <= :dateTo')->setParameter('dateTo', new \DateTimeImmutable($dateTo));
        }

        $total = (clone $qb)->select('COUNT(l.id)')->getQuery()->getSingleScalarResult();

        $livraisons = $qb->orderBy('l.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();

        return $this->json([
            'items' => array_map(fn($l) => $this->formatLivraison($l), $livraisons),
            'page' => $page,
            'limit' => $limit,
            'total' => (int)$total,
            'totalPages' => (int)ceil($total / $limit),
        ]);
    }

    #[Route('/{id<\d+>}', name: 'api_admin_livraisons_detail', methods: ['GET'])]
    public function detail(int $id): JsonResponse
    {
        $livraison = $this->livraisonRepository->find($id);
        if (!$livraison) {
            throw new NotFoundHttpException('Livraison introuvable');
        }

        return $this->json($this->formatLivraison($livraison, true));
    }

    private function formatLivraison($livraison, bool $detailed = false): array
    {
        $data = [
            'id' => $livraison->getId(),
            'statut' => $livraison->getStatut(),
            'pickupAt' => $livraison->getPickupAt()?->format(DATE_ATOM),
            'deliveredAt' => $livraison->getDeliveredAt()?->format(DATE_ATOM),
            'createdAt' => $livraison->getCreatedAt()?->format(DATE_ATOM),
            'vehiculeRequis' => $livraison->getVehiculeRequis(),
            'distanceTotaleKm' => $livraison->getDistanceTotaleKm(),
            'commande' => [
                'id' => $livraison->getCommande()->getId(),
                'statut' => $livraison->getCommande()->getStatut(),
                'total' => (float)$livraison->getCommande()->getTotal(),
            ],
            'livreur' => null,
        ];

        if ($livraison->getLivreur()) {
            $data['livreur'] = [
                'id' => $livraison->getLivreur()->getId(),
                'vehiculeType' => $livraison->getLivreur()->getVehiculeType(),
                'isAvailable' => $livraison->getLivreur()->isAvailable(),
            ];
        }

        return $data;
    }
}
