<?php

namespace App\Controller;

use App\Service\CloudinaryService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api')]
class ImageUploadController extends AbstractController
{
    public function __construct(
        private CloudinaryService $cloudinary
    ) {}

    // POST /api/upload/image
    #[Route('/upload/image', name: 'api_upload_image', methods: ['POST'])]
    public function uploadImage(Request $request): JsonResponse
    {
        $data = $request->toArray();
        
        if (!isset($data['image']) || empty($data['image'])) {
            return $this->json(['error' => 'Image requise'], 400);
        }

        $base64Image = $data['image'];
        
        // Validation basique du format base64
        if (!str_starts_with($base64Image, 'data:image/')) {
            return $this->json(['error' => 'Format d\'image invalide'], 400);
        }

        // Dossier optionnel (par défaut: 'general')
        $folder = $data['folder'] ?? 'general';
        
        // Valider le nom du dossier
        $allowedFolders = [
            'products', 
            'profiles',
            'enseignes',
            'general', 
            'categories', 
            'avatars'
        ];
        if (!in_array($folder, $allowedFolders)) {
            return $this->json(['error' => 'Dossier invalide'], 400);
        }

        try {
            $imageUrl = $this->cloudinary->uploadImage($base64Image, $folder);
            
            // Extraire le public_id pour référence future
            $publicId = $this->cloudinary->extractPublicId($imageUrl);
            
            return $this->json([
                'success' => true,
                'url' => $imageUrl,
                'publicId' => $publicId,
                'message' => 'Image uploadée avec succès'
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => 'Erreur lors de l\'upload',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    // POST /api/upload/images
    #[Route('/upload/images', name: 'api_upload_images', methods: ['POST'])]
    public function uploadMultipleImages(Request $request): JsonResponse
    {
        $data = $request->toArray();
        
        if (!isset($data['images']) || !is_array($data['images']) || empty($data['images'])) {
            return $this->json(['error' => 'Liste d\'images requise'], 400);
        }

        $folder = $data['folder'] ?? 'general';
        $results = [];
        $errors = [];

        foreach ($data['images'] as $index => $base64Image) {
            try {
                if (!str_starts_with($base64Image, 'data:image/')) {
                    $errors[] = ['index' => $index, 'error' => 'Format invalide'];
                    continue;
                }

                $imageUrl = $this->cloudinary->uploadImage($base64Image, $folder);
                $publicId = $this->cloudinary->extractPublicId($imageUrl);
                
                $results[] = [
                    'index' => $index,
                    'url' => $imageUrl,
                    'publicId' => $publicId,
                ];
            } catch (\Exception $e) {
                $errors[] = [
                    'index' => $index,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $this->json([
            'success' => count($errors) === 0,
            'uploaded' => $results,
            'errors' => $errors,
            'total' => count($data['images']),
            'succeeded' => count($results),
            'failed' => count($errors),
        ]);
    }

    // DELETE /api/upload/image
    #[Route('/upload/image', name: 'api_delete_image', methods: ['DELETE'])]
    public function deleteImage(Request $request): JsonResponse
    {
        $data = $request->toArray();
        
        if (!isset($data['publicId']) || empty($data['publicId'])) {
            return $this->json(['error' => 'publicId requis'], 400);
        }

        try {
            $success = $this->cloudinary->deleteImage($data['publicId']);
            
            if ($success) {
                return $this->json([
                    'success' => true,
                    'message' => 'Image supprimée avec succès'
                ]);
            } else {
                return $this->json([
                    'success' => false,
                    'error' => 'Échec de la suppression'
                ], 500);
            }
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => 'Erreur lors de la suppression',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    // GET /api/image/transform
    #[Route('/image/transform', name: 'api_transform_image', methods: ['GET'])]
    public function transformImage(Request $request): JsonResponse
    {
        $url = $request->query->get('url');
        
        if (!$url) {
            return $this->json(['error' => 'URL requise'], 400);
        }

        // Vérifier que c'est une URL Cloudinary
        if (!$this->cloudinary->isCloudinaryUrl($url)) {
            return $this->json(['error' => 'URL Cloudinary invalide'], 400);
        }

        $width = (int) ($request->query->get('width') ?? 300);
        $height = (int) ($request->query->get('height') ?? 300);

        try {
            $transformedUrl = $this->cloudinary->getThumbnailUrl($url, $width, $height);
            
            return $this->json([
                'success' => true,
                'originalUrl' => $url,
                'transformedUrl' => $transformedUrl,
                'width' => $width,
                'height' => $height,
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => 'Erreur lors de la transformation',
                'details' => $e->getMessage()
            ], 500);
        }
    }
}