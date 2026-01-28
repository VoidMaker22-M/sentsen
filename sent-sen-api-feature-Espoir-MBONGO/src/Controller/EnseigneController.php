<?php

namespace App\Controller;

use App\Entity\Enseigne;
use App\Entity\Produit;
use App\Entity\User;
use App\Repository\ProduitRepository;
use App\Service\CloudinaryService;
use App\Service\GeocodingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api')]
class EnseigneController extends AbstractController
{
    public function __construct(
        private GeocodingService $geocodingService,
        private CloudinaryService $cloudinaryService
    ) {}

    // =============== LISTE PUBLIQUE DES ENSEIGNES ===============

    // GET /api/enseignes
    #[Route('/enseignes', name: 'api_enseignes_list', methods: ['GET'])]
    public function listAllEnseignes(EntityManagerInterface $em): JsonResponse
    {
        $enseignes = $em->getRepository(Enseigne::class)->findAll();

        $data = array_map(function (Enseigne $ens) {
            $category = $ens->getCategory();
            return [
                'id' => $ens->getId(),
                'tradeName' => $ens->getTradeName(),
                'address' => $ens->getAddress(),
                'latitude' => $ens->getLatitude(),
                'longitude' => $ens->getLongitude(),
                'isOpen' => $ens->isOpen(),
                'avgPreparationsMinutes' => $ens->getAvgPreparationsMinutes(),
                'logoUrl' => $ens->getLogoUrl(),
                'coverImageUrl' => $ens->getCoverImageUrl(),
                'category' => $category ? [
                    'id' => $category->getId(),
                    'name' => $category->getName(),
                    'slug' => $category->getSlug(),
                    'type' => $category->getType(),
                ] : null,
            ];
        }, $enseignes);

        return $this->json($data);
    }

    // =============== HELPERS PRIVÉS ===============

    private function requireEnseigne(): Enseigne
    {
        $user = $this->getUser();
        if (!$user instanceof User) throw $this->createAccessDeniedException('Auth requise');
        $ens = $user->getEnseigne();
        if (!$ens) throw $this->createAccessDeniedException('Profil enseigne requis');
        return $ens;
    }

    // =============== PROFIL ENSEIGNE ===============

    // GET /api/enseigne/profile 
    #[Route('/enseigne/profile', name: 'api_enseigne_profile', methods: ['GET'])]
    public function getProfile(): JsonResponse
    {
        $ens = $this->requireEnseigne();
        $category = $ens->getCategory();
        
        return $this->json([
            'success' => true,
            'data' => [
                'id' => $ens->getId(),
                'tradeName' => $ens->getTradeName(),
                'address' => $ens->getAddress(),
                'latitude' => $ens->getLatitude(),
                'longitude' => $ens->getLongitude(),
                'isOpen' => $ens->isOpen(),
                'avgPreparationsMinutes' => $ens->getAvgPreparationsMinutes(),
                'logoUrl' => $ens->getLogoUrl(), 
                'coverImageUrl' => $ens->getCoverImageUrl(),
                'category' => $category ? [
                    'id' => $category->getId(),
                    'name' => $category->getName(),
                    'type' => $category->getType(),
                    'iconUrl' => $category->getIconUrl(),
                ] : null,
            ]
        ]);
    }

    // PATCH /api/enseigne/profile 
    #[Route('/enseigne/profile', name: 'api_enseigne_profile_update', methods: ['PATCH'])]
    public function updateProfile(Request $req, EntityManagerInterface $em): JsonResponse
    {
        $ens = $this->requireEnseigne();
        $d = $req->toArray();

        if (isset($d['tradeName'])) $ens->setTradeName((string)$d['tradeName']);
        if (isset($d['address'])) $ens->setAddress((string)$d['address']);
        if (isset($d['avgPreparationsMinutes'])) $ens->setAvgPreparationsMinutes((int)$d['avgPreparationsMinutes']);
        if (isset($d['isOpen'])) $ens->setIsOpen((bool)$d['isOpen']);
        
        // Gestion du logo
        if (isset($d['logoUrl'])) {
            // Supprimer l'ancien logo si différent
            $oldLogoUrl = $ens->getLogoUrl();
            if ($oldLogoUrl && $oldLogoUrl !== $d['logoUrl']) {
                $oldPublicId = $this->cloudinaryService->extractPublicId($oldLogoUrl);
                if ($oldPublicId) {
                    try {
                        $this->cloudinaryService->deleteImage($oldPublicId);
                    } catch (\Exception $e) {
                        // Log error but continue
                    }
                }
            }
            $ens->setLogoUrl((string)$d['logoUrl']);
        }

        // Gestion de l'image de couverture
        if (isset($d['coverImageUrl'])) {
            // Supprimer l'ancienne image si différente
            $oldCoverImageUrl = $ens->getCoverImageUrl();
            if ($oldCoverImageUrl && $oldCoverImageUrl !== $d['coverImageUrl']) {
                $oldPublicId = $this->cloudinaryService->extractPublicId($oldCoverImageUrl);
                if ($oldPublicId) {
                    try {
                        $this->cloudinaryService->deleteImage($oldPublicId);
                    } catch (\Exception $e) {
                        // Log error but continue
                    }
                }
            }
            $ens->setCoverImageUrl((string)$d['coverImageUrl']);
        }

        // Mise à jour de la catégorie
        if (isset($d['categoryId'])) {
            if ($d['categoryId'] === null) {
                $ens->setCategory(null);
            } else {
                $category = $em->getRepository(\App\Entity\Category::class)->find((int)$d['categoryId']);
                if ($category) {
                    $ens->setCategory($category);
                }
            }
        }

        $em->flush();

        $category = $ens->getCategory();

        return $this->json([
            'success' => true,
            'data' => [
                'id' => $ens->getId(),
                'tradeName' => $ens->getTradeName(),
                'address' => $ens->getAddress(),
                'latitude' => $ens->getLatitude(),
                'longitude' => $ens->getLongitude(),
                'isOpen' => $ens->isOpen(),
                'avgPreparationsMinutes' => $ens->getAvgPreparationsMinutes(),
                'logoUrl' => $ens->getLogoUrl(),
                'coverImageUrl' => $ens->getCoverImageUrl(),
                'category' => $category ? [
                    'id' => $category->getId(),
                    'name' => $category->getName(),
                    'type' => $category->getType(),
                    'iconUrl' => $category->getIconUrl(),
                ] : null,
            ]
        ]);
    }

    // POST /api/enseigne/address 
    #[Route('/enseigne/address', name: 'api_enseigne_update_address', methods: ['POST'])]
    public function updateAddress(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $enseigne = $this->requireEnseigne();
        
        $data = $request->toArray();
        $address = $data['address'] ?? '';
        
        if (empty($address)) {
            return $this->json(['success' => false, 'error' => 'Adresse requise'], 422);
        }
        
        // Mettre à jour l'adresse
        $enseigne->setAddress($address);
        
        // Géocoder automatiquement
        $geocoded = $this->geocodingService->geocode($address);
        
        if ($geocoded) {
            $enseigne->setLatitude($geocoded['latitude']);
            $enseigne->setLongitude($geocoded['longitude']);
        }
        
        $em->flush();
        
        return $this->json([
            'success' => true,
            'data' => [
                'address' => $enseigne->getAddress(),
                'latitude' => $enseigne->getLatitude(),
                'longitude' => $enseigne->getLongitude(),
                'geocoded' => $geocoded !== null,
            ]
        ]);
    }

    // POST /api/enseigne/position 
    #[Route('/enseigne/position', name: 'api_enseigne_update_position', methods: ['POST'])]
    public function updatePosition(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $enseigne = $this->requireEnseigne();
        
        $data = $request->toArray();
        $lat = (float)($data['latitude'] ?? 0);
        $lng = (float)($data['longitude'] ?? 0);
        
        if ($lat === 0.0 || $lng === 0.0) {
            return $this->json(['success' => false, 'error' => 'Coordonnées invalides'], 422);
        }
        
        $enseigne->setLatitude($lat);
        $enseigne->setLongitude($lng);
        
        // Optionnel : Reverse geocoding pour obtenir l'adresse
        if (empty($enseigne->getAddress())) {
            $address = $this->geocodingService->reverseGeocode($lat, $lng);
            if ($address) {
                $enseigne->setAddress($address);
            }
        }
        
        $em->flush();
        
        return $this->json([
            'success' => true,
            'data' => [
                'latitude' => $enseigne->getLatitude(),
                'longitude' => $enseigne->getLongitude(),
                'address' => $enseigne->getAddress(),
            ]
        ]);
    }

    // GET /api/enseigne/search-places 
    #[Route('/enseigne/search-places', name: 'api_enseigne_search_places', methods: ['GET'])]
    public function searchPlaces(Request $request): JsonResponse
    {
        $query = $request->query->get('q', '');
        
        if (strlen($query) < 3) {
            return $this->json(['success' => true, 'data' => []]);
        }
        
        $places = $this->geocodingService->searchPlaces($query);
        
        return $this->json([
            'success' => true,
            'data' => $places
        ]);
    }

    // =============== PRODUITS ===============

    // GET /api/enseigne/produits 
    #[Route('/enseigne/produits', name: 'api_ens_produits', methods: ['GET'])]
    public function list(ProduitRepository $repo): JsonResponse
    {
        $ens = $this->requireEnseigne();
        $items = $repo->findBy(['enseigne' => $ens], ['createdAt' => 'DESC'], 100);

        $out = array_map(function (Produit $p) {
            $category = $p->getCategory();
            return [
                'id' => $p->getId(),
                'name' => $p->getName(),
                'description' => $p->getDescription(),
                'price' => $p->getPrice(),
                'stock' => $p->getStock(),
                'isAvailable' => $p->isAvailable(),
                'imageUrl' => $p->getImageUrl(),
                // CategoryId direct
                'categoryId' => $category?->getId(),
                // Catégorie du produit
                'category' => $category ? [
                    'id' => $category->getId(),
                    'name' => $category->getName(),
                    'type' => $category->getType(),
                ] : null,
            ];
        }, $items);

        return $this->json(['items' => $out]);
    }

    // POST /api/enseigne/produits 
    #[Route('/enseigne/produits', name: 'api_ens_produits_create', methods: ['POST'])]
    public function create(Request $req, EntityManagerInterface $em): JsonResponse
    {
        $ens = $this->requireEnseigne();
        $d = $req->toArray();

        $p = (new Produit())
            ->setEnseigne($ens)
            ->setName((string)($d['name'] ?? 'Sans nom'))
            ->setDescription((string)($d['description'] ?? ''))
            ->setPrice((string)($d['price'] ?? '0.00'))
            ->setImageUrl($d['imageUrl'] ?? null)
            ->setStock((int)($d['stock'] ?? 0))
            ->setIsAvailable(true)
            ->setCreatedAt(new \DateTimeImmutable());

        //Catégorie du produit
        if (!empty($d['categoryId'])) {
            $category = $em->getRepository(\App\Entity\Category::class)->find((int)$d['categoryId']);
            if ($category) {
                $p->setCategory($category);
            }
        }

        $em->persist($p);
        $em->flush();

        return $this->json([
            'id' => $p->getId(),
            'success' => true,
        ], 201);
    }

    // PATCH /api/enseigne/produits/{id} 
    #[Route('/enseigne/produits/{id<\d+>}', name: 'api_ens_produits_update', methods: ['PATCH'])]
    public function update(int $id, Request $req, ProduitRepository $repo, EntityManagerInterface $em): JsonResponse
    {
        $ens = $this->requireEnseigne();
        $p = $repo->find($id);
        
        if (!$p || $p->getEnseigne()->getId() !== $ens->getId()) {
            return $this->json(['error' => 'Introuvable'], 404);
        }

        $d = $req->toArray();
        
        if (isset($d['name'])) $p->setName((string)$d['name']);
        if (isset($d['description'])) $p->setDescription((string)$d['description']);
        if (isset($d['price'])) $p->setPrice((string)$d['price']);
        if (isset($d['stock'])) $p->setStock((int)$d['stock']);
        if (isset($d['isAvailable'])) $p->setIsAvailable((bool)$d['isAvailable']);
        
        // Gestion de l'image : Si nouvelle imageUrl, supprimer l'ancienne
        if (isset($d['imageUrl'])) {
            $oldImageUrl = $p->getImageUrl();
            $newImageUrl = $d['imageUrl'];
            
            // Si l'URL a changé et qu'il y avait une ancienne image
            if ($oldImageUrl && $oldImageUrl !== $newImageUrl) {
                $oldPublicId = $this->cloudinaryService->extractPublicId($oldImageUrl);
                if ($oldPublicId) {
                    try {
                        $this->cloudinaryService->deleteImage($oldPublicId);
                    } catch (\Exception $e) {
                        // Log error but continue - ne pas bloquer la mise à jour
                    }
                }
            }
            
            $p->setImageUrl($newImageUrl);
        }

        // Mise à jour de la catégorie
        if (isset($d['categoryId'])) {
            if ($d['categoryId'] === null) {
                $p->setCategory(null);
            } else {
                $category = $em->getRepository(\App\Entity\Category::class)->find((int)$d['categoryId']);
                if ($category) {
                    $p->setCategory($category);
                }
            }
        }

        $em->flush();
        
        return $this->json([
            'id' => $p->getId(),
            'success' => true,
        ]);
    }

    // DELETE /api/enseigne/produits/{id} 
    #[Route('/enseigne/produits/{id<\d+>}', name: 'api_ens_produits_delete', methods: ['DELETE'])]
    public function delete(int $id, ProduitRepository $repo, EntityManagerInterface $em): JsonResponse
    {
        $ens = $this->requireEnseigne();
        $p = $repo->find($id);
        
        if (!$p || $p->getEnseigne()->getId() !== $ens->getId()) {
            return $this->json(['error' => 'Introuvable'], 404);
        }
        
        //  Supprimer l'image Cloudinary avant de supprimer le produit
        $imageUrl = $p->getImageUrl();
        if ($imageUrl) {
            $publicId = $this->cloudinaryService->extractPublicId($imageUrl);
            if ($publicId) {
                try {
                    $this->cloudinaryService->deleteImage($publicId);
                } catch (\Exception $e) {
                    // Log error but continue - ne pas bloquer la suppression
                }
            }
        }
        
        $em->remove($p);
        $em->flush();
        
        return $this->json(['success' => true]);
    }
}