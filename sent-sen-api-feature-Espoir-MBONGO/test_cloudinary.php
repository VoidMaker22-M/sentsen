<?php

namespace App\Service;

use Cloudinary\Cloudinary;
use Cloudinary\Api\Upload\UploadApi;

class CloudinaryService
{
    private Cloudinary $cloudinary;
    private string $cloudName;

    public function __construct(string $cloudinaryUrl
    ) {
        $this->cloudinary = new Cloudinary($cloudinaryUrl);
        $parts = parse_url($cloudinaryUrl);
        $this->cloudName = $parts['host'] ?? '';
    }

    public function uploadImage(string $base64Image, string $folder = 'general', array $options = []): string
    {
        try {
            $uploadOptions = array_merge([
                'folder' => $folder,
                'resource_type' => 'image',
                'quality' => 'auto:good',
                'fetch_format' => 'auto',
                'overwrite' => false,
                'unique_filename' => true,
            ], $options);

            // ✅ CHANGEMENT : Utiliser l'instance cloudinary
            $result = $this->cloudinary->uploadApi()->upload($base64Image, $uploadOptions);

            return $result['secure_url'];
            
        } catch (\Exception $e) {
            throw new \Exception("Erreur lors de l'upload Cloudinary: " . $e->getMessage());
        }
    }

    public function uploadFile(string $filePath, string $folder = 'general', array $options = []): string
    {
        if (!file_exists($filePath)) {
            throw new \Exception("Le fichier n'existe pas: " . $filePath);
        }

        return $this->uploadImage('data:image/jpeg;base64,' . base64_encode(file_get_contents($filePath)), $folder, $options);
    }

    public function deleteImage(string $publicId): bool
    {
        try {
            // ✅ CHANGEMENT : Utiliser l'instance cloudinary
            $result = $this->cloudinary->uploadApi()->destroy($publicId, ['resource_type' => 'image']);
            
            return $result['result'] === 'ok';
        } catch (\Exception $e) {
            throw new \Exception("Erreur lors de la suppression: " . $e->getMessage());
        }
    }

    public function extractPublicId(string $url): ?string
    {
        $pattern = '/\/upload\/(?:v\d+\/)?(.+)\.\w+$/';
        
        if (preg_match($pattern, $url, $matches)) {
            return $matches[1];
        }
        
        return null;
    }

    public function getTransformedUrl(string $publicId, array $transformations = []): string
    {
        $defaultTransformations = [
            'quality' => 'auto:good',
            'fetch_format' => 'auto',
        ];

        $transformations = array_merge($defaultTransformations, $transformations);

        return $this->cloudinary->image($publicId)
            ->delivery(\Cloudinary\Transformation\Delivery::quality(\Cloudinary\Transformation\Quality::auto()))
            ->delivery(\Cloudinary\Transformation\Delivery::format(\Cloudinary\Transformation\Format::auto()))
            ->toUrl();
    }

    public function getThumbnailUrl(string $url, int $width = 300, int $height = 300): string
    {
        $publicId = $this->extractPublicId($url);
        
        if (!$publicId) {
            return $url;
        }

        return $this->getTransformedUrl($publicId, [
            'width' => $width,
            'height' => $height,
            'crop' => 'fill',
            'gravity' => 'auto',
        ]);
    }

    public function isCloudinaryUrl(string $url): bool
    {
        return str_contains($url, 'res.cloudinary.com/' . $this->cloudName);
    }
}