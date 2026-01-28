<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Enseigne;
use App\Entity\User;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api')]
class CategoryController extends AbstractController
{

    // GET /api/categories
    #[Route('/categories', name: 'api_categories_list', methods: ['GET'])]
    public function list(Request $request, CategoryRepository $repo): JsonResponse
    {
        $type = $request->query->get('type');
        $asTree = (bool) $request->query->get('tree', false);

        $qb = $repo->createQueryBuilder('c')
            ->where('c.enseigne IS NULL')  // Seulement catégories globales
            ->andWhere('c.isActive = :active')
            ->setParameter('active', true)
            ->orderBy('c.position', 'ASC')
            ->addOrderBy('c.name', 'ASC');

        if ($type && in_array($type, ['primary', 'secondary'])) {
            $qb->andWhere('c.type = :type')->setParameter('type', $type);
        }

        $categories = $qb->getQuery()->getResult();

        $data = array_map(fn(Category $c) => $this->serializeCategory($c), $categories);

        if (!$asTree) {
            return $this->json(['items' => $data]);
        }

        // Construction de l'arbre
        $tree = $this->buildTree($data);
        return $this->json(['items' => $tree]);
    }

    // GET /api/categories/{id}
    #[Route('/categories/{id<\d+>}', name: 'api_categories_show', methods: ['GET'])]
    public function show(int $id, CategoryRepository $repo): JsonResponse
    {
        $category = $repo->find($id);
        
        if (!$category) {
            return $this->json(['error' => 'Catégorie introuvable'], 404);
        }

        return $this->json($this->serializeCategory($category));
    }

    // POST /api/admin/categories
    #[Route('/admin/categories', name: 'api_admin_categories_create', methods: ['POST'])]
    public function adminCreate(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $data = $request->toArray();

        $category = new Category();
        $category->setName($data['name'] ?? 'Sans nom');
        $category->setDescription($data['description'] ?? null);
        $category->setSlug($data['slug'] ?? null);
        $category->setType($data['type'] ?? 'secondary');
        $category->setPosition($data['position'] ?? 0);
        $category->setIsActive($data['isActive'] ?? true);
        $category->setIconUrl($data['iconUrl'] ?? null);
        $category->setEnseigne(null);  // Catégorie globale

        // Parent optionnel
        if (!empty($data['parentId'])) {
            $parent = $em->getRepository(Category::class)->find($data['parentId']);
            if ($parent) {
                $category->setParent($parent);
            }
        }

        $em->persist($category);
        $em->flush();

        return $this->json([
            'success' => true,
            'data' => $this->serializeCategory($category)
        ], 201);
    }

    // PATCH /api/admin/categories/{id}
    #[Route('/admin/categories/{id<\d+>}', name: 'api_admin_categories_update', methods: ['PATCH'])]
    public function adminUpdate(int $id, Request $request, CategoryRepository $repo, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $category = $repo->find($id);
        
        if (!$category || $category->isCustom()) {
            return $this->json(['error' => 'Catégorie introuvable ou personnalisée'], 404);
        }

        $data = $request->toArray();

        if (isset($data['name'])) $category->setName($data['name']);
        if (isset($data['description'])) $category->setDescription($data['description']);
        if (isset($data['slug'])) $category->setSlug($data['slug']);
        if (isset($data['type'])) $category->setType($data['type']);
        if (isset($data['position'])) $category->setPosition($data['position']);
        if (isset($data['isActive'])) $category->setIsActive($data['isActive']);
        if (isset($data['iconUrl'])) $category->setIconUrl($data['iconUrl']);

        if (isset($data['parentId'])) {
            if ($data['parentId'] === null) {
                $category->setParent(null);
            } else {
                $parent = $repo->find($data['parentId']);
                if ($parent) $category->setParent($parent);
            }
        }

        $em->flush();

        return $this->json([
            'success' => true,
            'data' => $this->serializeCategory($category)
        ]);
    }

    // DELETE /api/admin/categories/{id}
    #[Route('/admin/categories/{id<\d+>}', name: 'api_admin_categories_delete', methods: ['DELETE'])]
    public function adminDelete(int $id, CategoryRepository $repo, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $category = $repo->find($id);
        
        if (!$category || $category->isCustom()) {
            return $this->json(['error' => 'Catégorie introuvable ou personnalisée'], 404);
        }

        $em->remove($category);
        $em->flush();

        return $this->json(['success' => true]);
    }

    // GET /api/enseignes/categories
    #[Route('/enseigne/categories', name: 'api_enseigne_categories_list', methods: ['GET'])]
    public function enseigneList(CategoryRepository $repo): JsonResponse
    {
        $enseigne = $this->requireEnseigne();

        $categories = $repo->findBy(
            ['enseigne' => $enseigne, 'isActive' => true],
            ['position' => 'ASC', 'name' => 'ASC']
        );

        $data = array_map(fn(Category $c) => $this->serializeCategory($c), $categories);

        return $this->json(['items' => $data]);
    }

    // POST /api/enseignes/categories
    #[Route('/enseigne/categories', name: 'api_enseigne_categories_create', methods: ['POST'])]
    public function enseigneCreate(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $enseigne = $this->requireEnseigne();
        $data = $request->toArray();

        $category = new Category();
        $category->setName($data['name'] ?? 'Sans nom');
        $category->setDescription($data['description'] ?? null);
        $category->setType('secondary');  // Toujours secondary pour catégories enseigne
        $category->setPosition($data['position'] ?? 0);
        $category->setIsActive(true);
        $category->setEnseigne($enseigne);  // Catégorie personnalisée

        $em->persist($category);
        $em->flush();

        return $this->json([
            'success' => true,
            'data' => $this->serializeCategory($category)
        ], 201);
    }

    // PATCH /api/enseignes/categories/{id}
    #[Route('/enseigne/categories/{id<\d+>}', name: 'api_enseigne_categories_update', methods: ['PATCH'])]
    public function enseigneUpdate(int $id, Request $request, CategoryRepository $repo, EntityManagerInterface $em): JsonResponse
    {
        $enseigne = $this->requireEnseigne();
        $category = $repo->find($id);
        
        if (!$category || $category->getEnseigne()?->getId() !== $enseigne->getId()) {
            return $this->json(['error' => 'Catégorie introuvable'], 404);
        }

        $data = $request->toArray();

        if (isset($data['name'])) $category->setName($data['name']);
        if (isset($data['description'])) $category->setDescription($data['description']);
        if (isset($data['position'])) $category->setPosition($data['position']);
        if (isset($data['isActive'])) $category->setIsActive($data['isActive']);

        $em->flush();

        return $this->json([
            'success' => true,
            'data' => $this->serializeCategory($category)
        ]);
    }

    // DELETE /api/enseines/categories/{id}
    #[Route('/enseigne/categories/{id<\d+>}', name: 'api_enseigne_categories_delete', methods: ['DELETE'])]
    public function enseigneDelete(int $id, CategoryRepository $repo, EntityManagerInterface $em): JsonResponse
    {
        $enseigne = $this->requireEnseigne();
        $category = $repo->find($id);
        
        if (!$category || $category->getEnseigne()?->getId() !== $enseigne->getId()) {
            return $this->json(['error' => 'Catégorie introuvable'], 404);
        }

        $em->remove($category);
        $em->flush();

        return $this->json(['success' => true]);
    }

    // =============== HELPERS ===============

    private function requireEnseigne(): Enseigne
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Authentification requise');
        }
        
        $enseigne = $user->getEnseigne();
        if (!$enseigne) {
            throw $this->createAccessDeniedException('Profil enseigne requis');
        }
        
        return $enseigne;
    }

    private function serializeCategory(Category $category): array
    {
        return [
            'id' => $category->getId(),
            'name' => $category->getName(),
            'description' => $category->getDescription(),
            'slug' => $category->getSlug(),
            'type' => $category->getType(),
            'position' => $category->getPosition(),
            'isActive' => $category->isActive(),
            'iconUrl' => $category->getIconUrl(),
            'parentId' => $category->getParent()?->getId(),
            'enseigneId' => $category->getEnseigne()?->getId(),
            'isGlobal' => $category->isGlobal(),
            'isCustom' => $category->isCustom(),
        ];
    }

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