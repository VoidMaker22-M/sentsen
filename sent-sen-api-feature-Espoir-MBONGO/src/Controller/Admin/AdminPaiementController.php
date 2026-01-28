<?php

namespace App\Controller\Admin;

use App\Repository\PaiementRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin/paiements')]
#[IsGranted('ROLE_ADMIN')]
class AdminPaiementController extends AbstractController
{
    private const DEFAULT_LIMIT = 20;
    private const MAX_LIMIT = 100;

    public function __construct(
        private PaiementRepository $paiementRepository
    ) {}

    #[Route('', name: 'api_admin_paiements_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page = max(1, (int)$request->query->get('page', 1));
        $limit = min(self::MAX_LIMIT, max(1, (int)$request->query->get('limit', self::DEFAULT_LIMIT)));
        $offset = ($page - 1) * $limit;

        $qb = $this->paiementRepository->createQueryBuilder('p')
            ->leftJoin('p.commande', 'c')
            ->addSelect('c');

        $statut = $request->query->get('statut');
        if ($statut) {
            $qb->andWhere('p.statut = :statut')->setParameter('statut', $statut);
        }

        $methode = $request->query->get('methode');
        if ($methode) {
            $qb->andWhere('p.methode = :methode')->setParameter('methode', $methode);
        }

        $dateFrom = $request->query->get('dateFrom');
        if ($dateFrom) {
            $qb->andWhere('p.updatedAt >= :dateFrom')->setParameter('dateFrom', new \DateTimeImmutable($dateFrom));
        }

        $dateTo = $request->query->get('dateTo');
        if ($dateTo) {
            $qb->andWhere('p.updatedAt <= :dateTo')->setParameter('dateTo', new \DateTimeImmutable($dateTo));
        }

        $total = (clone $qb)->select('COUNT(p.id)')->getQuery()->getSingleScalarResult();

        $paiements = $qb->orderBy('p.updatedAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();

        return $this->json([
            'items' => array_map(fn($p) => $this->formatPaiement($p), $paiements),
            'page' => $page,
            'limit' => $limit,
            'total' => (int)$total,
            'totalPages' => (int)ceil($total / $limit),
        ]);
    }

    #[Route('/{id<\d+>}', name: 'api_admin_paiements_detail', methods: ['GET'])]
    public function detail(int $id): JsonResponse
    {
        $paiement = $this->paiementRepository->find($id);
        if (!$paiement) {
            throw new NotFoundHttpException('Paiement introuvable');
        }

        return $this->json($this->formatPaiement($paiement, true));
    }

    private function formatPaiement($paiement, bool $detailed = false): array
    {
        $data = [
            'id' => $paiement->getId(),
            'methode' => $paiement->getMethode(),
            'statut' => $paiement->getStatut(),
            'reference' => $paiement->getReference(),
            'updatedAt' => $paiement->getUpdatedAt()->format(DATE_ATOM),
            'commande' => [
                'id' => $paiement->getCommande()->getId(),
                'statut' => $paiement->getCommande()->getStatut(),
                'total' => (float)$paiement->getCommande()->getTotal(),
            ],
        ];

        if ($detailed && $paiement->getPayload()) {
            $data['payload'] = $paiement->getPayload();
        }

        return $data;
    }
}
