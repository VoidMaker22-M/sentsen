<?php

namespace App\Controller\Admin;

use App\Repository\EnseigneRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin/enseignes')]
#[IsGranted('ROLE_ADMIN')]
class AdminEnseigneController extends AbstractController
{
    private const DEFAULT_LIMIT = 20;
    private const MAX_LIMIT = 100;

    public function __construct(
        private EnseigneRepository $enseigneRepository
    ) {}

    #[Route('', name: 'api_admin_enseignes_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page = max(1, (int)$request->query->get('page', 1));
        $limit = min(self::MAX_LIMIT, max(1, (int)$request->query->get('limit', self::DEFAULT_LIMIT)));
        $offset = ($page - 1) * $limit;

        $qb = $this->enseigneRepository->createQueryBuilder('e')
            ->leftJoin('e.user', 'u')
            ->leftJoin('e.category', 'c')
            ->addSelect('u', 'c');

        $isActive = $request->query->get('isActive');
        if ($isActive !== null) {
            $qb->andWhere('e.isOpen = :isActive')
                ->setParameter('isActive', filter_var($isActive, FILTER_VALIDATE_BOOLEAN));
        }

        $q = $request->query->get('q');
        if ($q) {
            $qb->andWhere('e.tradeName LIKE :q OR e.address LIKE :q')
                ->setParameter('q', '%' . $q . '%');
        }

        $total = (clone $qb)->select('COUNT(e.id)')->getQuery()->getSingleScalarResult();

        $enseignes = $qb->orderBy('e.id', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();

        return $this->json([
            'items' => array_map(fn($e) => $this->formatEnseigne($e), $enseignes),
            'page' => $page,
            'limit' => $limit,
            'total' => (int)$total,
            'totalPages' => (int)ceil($total / $limit),
        ]);
    }

    private function formatEnseigne($enseigne): array
    {
        return [
            'id' => $enseigne->getId(),
            'tradeName' => $enseigne->getTradeName(),
            'isOpen' => $enseigne->isOpen(),
            'address' => $enseigne->getAddress(),
            'latitude' => $enseigne->getLatitude(),
            'longitude' => $enseigne->getLongitude(),
            'avgPreparationsMinutes' => $enseigne->getAvgPreparationsMinutes(),
            'user' => [
                'id' => $enseigne->getUser()->getId(),
                'email' => $enseigne->getUser()->getEmail(),
            ],
            'category' => $enseigne->getCategory() ? [
                'id' => $enseigne->getCategory()->getId(),
                'name' => $enseigne->getCategory()->getName(),
            ] : null,
        ];
    }
}
