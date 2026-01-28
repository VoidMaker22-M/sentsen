<?php

namespace App\Service;

use Cloudinary\Cloudinary;
use Cloudinary\Api\Upload\UploadApi;

class CloudinaryService
{
    private Cloudinary $cloudinary;
    private string $cloudName;

    public function __construct(string $cloudinaryUrl)
    {
        // On initialise Cloudinary avec l'URL complète
        $this->cloudinary = new Cloudinary($cloudinaryUrl);

        // Extraire le cloud_name depuis CLOUDINARY_URL (cloudinary://KEY:SECRET@CLOUD_NAME)
        $parts = parse_url($cloudinaryUrl);
        $this->cloudName = $parts['host'] ?? '';
    }

    /**
     * Upload une image base64 vers Cloudinary
     *
     * @param string $base64Image Image au format data:image/...;base64,...
     * @param string $folder Dossier Cloudinary (ex: 'products', 'profiles', 'enseignes')
     * @param array  $options Options supplémentaires (transformation, tags, etc.)
     * @return string URL sécurisée de l'image uploadée
     * @throws \Exception
     */
    public function uploadImage(string $base64Image, string $folder = 'general', array $options = []): string
    {
        try {
            // Options par défaut
            $uploadOptions = array_merge([
                'folder'         => $folder,
                'resource_type'  => 'image',
                'quality'        => 'auto:good', // compression auto
                'overwrite'      => false,
                'unique_filename'=> true,
            ], $options);

            // Utiliser l'UploadApi liée à l'instance Cloudinary configurée
            /** @var UploadApi $uploadApi */
            $uploadApi = $this->cloudinary->uploadApi();

            $result = $uploadApi->upload($base64Image, $uploadOptions);

            return $result['secure_url'];

        } catch (\Exception $e) {
            throw new \Exception("Erreur lors de l'upload Cloudinary : " . $e->getMessage());
        }
    }

    /**
     * Upload un fichier depuis un chemin local
     */
    public function uploadFile(string $filePath, string $folder = 'general', array $options = []): string
    {
        if (!file_exists($filePath)) {
            throw new \Exception("Le fichier n'existe pas : " . $filePath);
        }

        $base64 = 'data:image/jpeg;base64,' . base64_encode(file_get_contents($filePath));

        return $this->uploadImage($base64, $folder, $options);
    }

    /**
     * Supprimer une image de Cloudinary
     */
    public function deleteImage(string $publicId): bool
    {
        try {
            /** @var UploadApi $uploadApi */
            $uploadApi = $this->cloudinary->uploadApi();

            $result = $uploadApi->destroy($publicId, ['resource_type' => 'image']);

            return $result['result'] === 'ok';

        } catch (\Exception $e) {
            throw new \Exception("Erreur lors de la suppression Cloudinary : " . $e->getMessage());
        }
    }

    /**
     * Extraire le public_id depuis une URL Cloudinary
     */
    public function extractPublicId(string $url): ?string
    {
        // Format : https://res.cloudinary.com/{cloud_name}/image/upload/v{version}/{folder}/{public_id}.{format}
        $pattern = '/\/upload\/(?:v\d+\/)?(.+)\.\w+$/';

        if (preg_match($pattern, $url, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Générer une URL transformée (resize, crop, quality, etc.)
     */
    public function getTransformedUrl(string $publicId, array $transformations = []): string
    {
        // Transformations par défaut
        $defaultTransformations = [
            'quality'       => 'auto:good',
            'fetch_format'  => 'auto',
        ];

        $transformations = array_merge($defaultTransformations, $transformations);

        // Pour l’instant on applique surtout la qualité/format auto via l’API de transformation
        return $this->cloudinary
            ->image($publicId)
            ->delivery(\Cloudinary\Transformation\Delivery::quality(\Cloudinary\Transformation\Quality::auto()))
            ->delivery(\Cloudinary\Transformation\Delivery::format(\Cloudinary\Transformation\Format::auto()))
            ->toUrl();
    }

    /**
     * Obtenir une URL optimisée pour un thumbnail
     */
    public function getThumbnailUrl(string $url, int $width = 300, int $height = 300): string
    {
        $publicId = $this->extractPublicId($url);

        if (!$publicId) {
            return $url; // Retourner l'URL originale si extraction impossible
        }

        return $this->getTransformedUrl($publicId, [
            'width'   => $width,
            'height'  => $height,
            'crop'    => 'fill',
            'gravity' => 'auto',
        ]);
    }

    /**
     * Vérifier si une URL est une URL Cloudinary valide
     */
    public function isCloudinaryUrl(string $url): bool
    {
        if ($this->cloudName === '') {
            return false;
        }

        return str_contains($url, 'res.cloudinary.com/' . $this->cloudName);
    }
}
