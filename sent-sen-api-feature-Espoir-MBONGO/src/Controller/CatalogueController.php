<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Produit;
use App\Repository\CategoryRepository;
use App\Repository\ProduitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api')]
class CatalogueController extends AbstractController
{
   
    private const DEFAULT_LIMIT = 50;   // Limite par défaut
    private const MAX_LIMIT = 5000;     // Limite maximale de sécurité

    //GET /api/categories

    // Retourne UNIQUEMENT les catégories globales (admin)
    #[Route('/categories', name: 'api_categories', methods: ['GET'])]
    public function categories(Request $req, CategoryRepository $repo): JsonResponse
    {
        $asTree = (bool) $req->query->get('tree', false);
        $type = $req->query->get('type'); // 'primary' ou 'secondary'

        // Filtrer uniquement les catégories globales (enseigne = null)
        $qb = $repo->createQueryBuilder('c')
            ->where('c.enseigne IS NULL')  //Seulement catégories admin
            ->andWhere('c.isActive = :active')
            ->setParameter('active', true)
            ->orderBy('c.position', 'ASC')
            ->addOrderBy('c.name', 'ASC');

        // Filtrer par type si demandé
        if ($type && in_array($type, ['primary', 'secondary'])) {
            $qb->andWhere('c.type = :type')->setParameter('type', $type);
        }

        $cats = $qb->getQuery()->getResult();

        $flat = array_map(fn(Category $c) => [
            'id'          => $c->getId(),
            'name'        => $c->getName(),
            'description' => $c->getDescription(),
            'slug'        => $c->getSlug(),
            'type'        => $c->getType(),  
            'position'    => $c->getPosition(),
            'isActive'    => $c->isActive(),
            'iconUrl'     => $c->getIconUrl(),
            'parentId'    => $c->getParent()?->getId(),
            'isGlobal'    => $c->isGlobal(),  
        ], $cats);

        if (!$asTree) {
            return $this->json(['items' => $flat]);
        }

        // Construction de l'arbre côté PHP
        $tree = $this->buildTree($flat);

        return $this->json(['items' => $tree]);
    }

    // GET /api/produits
    #[Route('/produits', name: 'api_produits', methods: ['GET'])]
    public function produits(Request $req, ProduitRepository $repo): JsonResponse
    {
        $page   = max(1, (int) $req->query->get('page', 1));
        
        // LIMITE DYNAMIQUE ET SCALABLE
        $requestedLimit = (int) $req->query->get('limit', self::DEFAULT_LIMIT);
        $limit = min(self::MAX_LIMIT, max(1, $requestedLimit));
        
        $search = trim((string) $req->query->get('search', ''));
        $catId  = $req->query->get('cat') ? (int)$req->query->get('cat') : null;
        $ensId  = $req->query->get('enseigne') ? (int)$req->query->get('enseigne') : null;

        // Calcul de l'offset pour la pagination
        $offset = ($page - 1) * $limit;

        // Utilisation des requêtes optimisées avec jointures
        $items = $repo->findWithFilters(
            search: $search !== '' ? $search : null,
            categoryId: $catId,
            enseigneId: $ensId,
            availableOnly: true,
            limit: $limit,
            offset: $offset
        );

        // Comptage total pour la pagination
        $total = $repo->countWithFilters(
            search: $search !== '' ? $search : null,
            categoryId: $catId,
            enseigneId: $ensId,
            availableOnly: true
        );

        // Mapping
        $data = array_map(function (Produit $p) {
            $cat = $p->getCategory();
            $ens = $p->getEnseigne();
            $ensCategory = $ens?->getCategory();  // Category Enseigne
            
            return [
                'id'          => $p->getId(),
                'name'        => $p->getName(),
                'description' => $p->getDescription(),
                'price'       => $p->getPrice(),
                'imageUrl'    => $p->getImageUrl(),
                'stock'       => $p->getStock(),
                'isAvailable' => $p->isAvailable(),
                'createdAt'   => $p->getCreatedAt()->format(DATE_ATOM),
                'categoryId'  => $cat?->getId(),
                'enseigneId'  => $ens?->getId(),
                'category'    => $cat ? [
                    'id'          => $cat->getId(),
                    'name'        => $cat->getName(),
                    'description' => $cat->getDescription(),
                    'slug'        => $cat->getSlug(),
                    'type'        => $cat->getType(),  
                    'position'    => $cat->getPosition(),
                    'isActive'    => $cat->isActive(),
                    'isGlobal'    => $cat->isGlobal(),  
                ] : null,
                // Enseigne
                'enseigne'    => $ens ? [
                    'id'                     => $ens->getId(),
                    'tradeName'              => $ens->getTradeName(),
                    'address'                => $ens->getAddress(),
                    'isOpen'                 => $ens->isOpen(),
                    'avgPreparationsMinutes' => $ens->getAvgPreparationsMinutes(),
                    'logoUrl'                => $ens->getLogoUrl(),
                    'coverImageUrl'          => $ens->getCoverImageUrl(),
                    // Catégorie principale de l'enseigne
                    'category'               => $ensCategory ? [
                        'id'   => $ensCategory->getId(),
                        'name' => $ensCategory->getName(),
                        'type' => $ensCategory->getType(),
                    ] : null,
                ] : null,
            ];
        }, $items);

        // Calcul des informations de pagination
        $totalPages = ceil($total / $limit);

        return $this->json([
            'page'        => $page,
            'limit'       => $limit,
            'total'       => $total,
            'totalPages'  => $totalPages,
            'count'       => count($data),
            'hasNext'     => $page < $totalPages,
            'hasPrevious' => $page > 1,
            'items'       => $data,
        ]);
    }

    // GET /api/produits/{id}
    #[Route('/produits/{id<\d+>}', name: 'api_produit_show', methods: ['GET'])]
    public function produit(int $id, ProduitRepository $repo): JsonResponse
    {
        // Utilisation de la requête optimisée avec jointures
        $p = $repo->findOneWithRelations($id);
        if (!$p) {
            return $this->json(['error' => 'Produit introuvable'], 404);
        }

        $cat = $p->getCategory();
        $ens = $p->getEnseigne();
        $ensCategory = $ens?->getCategory();  

        // Retour complet des données
        return $this->json([
            'id'          => $p->getId(),
            'name'        => $p->getName(),
            'description' => $p->getDescription(),
            'price'       => $p->getPrice(),
            'imageUrl'    => $p->getImageUrl(),
            'stock'       => $p->getStock(),
            'isAvailable' => $p->isAvailable(),
            'createdAt'   => $p->getCreatedAt()->format(DATE_ATOM),
            'categoryId'  => $cat?->getId(),
            'enseigneId'  => $ens?->getId(),
            'category'    => $cat ? [
                'id'          => $cat->getId(),
                'name'        => $cat->getName(),
                'description' => $cat->getDescription(),
                'slug'        => $cat->getSlug(),
                'type'        => $cat->getType(),  
                'position'    => $cat->getPosition(),
                'isActive'    => $cat->isActive(),
                'isGlobal'    => $cat->isGlobal(), 
            ] : null,
            // Enseigne
            'enseigne'    => $ens ? [
                'id'                     => $ens->getId(),
                'tradeName'              => $ens->getTradeName(),
                'address'                => $ens->getAddress(),
                'isOpen'                 => $ens->isOpen(),
                'avgPreparationsMinutes' => $ens->getAvgPreparationsMinutes(),
                'logoUrl'                => $ens->getLogoUrl(),
                'coverImageUrl'          => $ens->getCoverImageUrl(),
                //  Catégorie principale de l'enseigne
                'category'               => $ensCategory ? [
                    'id'   => $ensCategory->getId(),
                    'name' => $ensCategory->getName(),
                    'type' => $ensCategory->getType(),
                ] : null,
            ] : null,
        ]);
    }

    // =============== HELPER ===============

    private function buildTree(array $items): array
    {
        $byId = [];
        foreach ($items as $item) {
            $byId[$item['id']] = $item + ['children' => []];
        }

        $tree = [];
        foreach ($byId as $id => &$node) {
            $parentId = $node['parentId'];
            if ($parentId && isset($byId[$parentId])) {
                $byId[$parentId]['children'][] = &$node;
            } else {
                $tree[] = &$node;
            }
        }

        return $tree;
    }
}