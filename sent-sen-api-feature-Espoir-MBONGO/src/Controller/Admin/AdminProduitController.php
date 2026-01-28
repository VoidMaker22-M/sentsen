<?php

namespace App\Controller\Admin;

use App\Repository\ProduitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin/produits')]
#[IsGranted('ROLE_ADMIN')]
class AdminProduitController extends AbstractController
{
    private const DEFAULT_LIMIT = 20;
    private const MAX_LIMIT = 100;

    public function __construct(
        private ProduitRepository $produitRepository
    ) {}

    #[Route('', name: 'api_admin_produits_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page = max(1, (int)$request->query->get('page', 1));
        $limit = min(self::MAX_LIMIT, max(1, (int)$request->query->get('limit', self::DEFAULT_LIMIT)));
        $offset = ($page - 1) * $limit;

        $qb = $this->produitRepository->createQueryBuilder('p')
            ->leftJoin('p.enseigne', 'e')
            ->leftJoin('p.category', 'c')
            ->addSelect('e', 'c');

        $enseigneId = $request->query->get('enseigneId');
        if ($enseigneId) {
            $qb->andWhere('p.enseigne = :enseigneId')->setParameter('enseigneId', (int)$enseigneId);
        }

        $isActive = $request->query->get('isActive');
        if ($isActive !== null) {
            $qb->andWhere('p.isAvailable = :isActive')
                ->setParameter('isActive', filter_var($isActive, FILTER_VALIDATE_BOOLEAN));
        }

        $q = $request->query->get('q');
        if ($q) {
            $qb->andWhere('p.name LIKE :q OR p.description LIKE :q')
                ->setParameter('q', '%' . $q . '%');
        }

        $total = (clone $qb)->select('COUNT(p.id)')->getQuery()->getSingleScalarResult();

        $produits = $qb->orderBy('p.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();

        return $this->json([
            'items' => array_map(fn($p) => $this->formatProduit($p), $produits),
            'page' => $page,
            'limit' => $limit,
            'total' => (int)$total,
            'totalPages' => (int)ceil($total / $limit),
        ]);
    }

    private function formatProduit($produit): array
    {
        return [
            'id' => $produit->getId(),
            'name' => $produit->getName(),
            'description' => $produit->getDescription(),
            'price' => $produit->getPrice(),
            'stock' => $produit->getStock(),
            'isAvailable' => $produit->isAvailable(),
            'imageUrl' => $produit->getImageUrl(),
            'enseigne' => [
                'id' => $produit->getEnseigne()->getId(),
                'tradeName' => $produit->getEnseigne()->getTradeName(),
            ],
            'category' => $produit->getCategory() ? [
                'id' => $produit->getCategory()->getId(),
                'name' => $produit->getCategory()->getName(),
            ] : null,
        ];
    }
}
