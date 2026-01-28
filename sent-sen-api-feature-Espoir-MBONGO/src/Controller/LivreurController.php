<?php

namespace App\Controller;

use App\Entity\Livreur;
use App\Entity\User;
use App\Service\CloudinaryService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api')]
class LivreurController extends AbstractController
{
    public function __construct(
        private CloudinaryService $cloudinaryService
    ) {}

    private function requireLivreur(): Livreur
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Auth requise');
        }
        
        $livreur = $user->getLivreur();
        if (!$livreur) {
            throw $this->createAccessDeniedException('Profil livreur requis');
        }
        
        return $livreur;
    }

    // GET /api/livreur/profile - Récupérer le profil livreur
    #[Route('/livreur/profile', name: 'api_livreur_profile', methods: ['GET'])]
    public function getProfile(): JsonResponse
    {
        $livreur = $this->requireLivreur();
        
        return $this->json([
            'success' => true,
            'data' => [
                'id' => $livreur->getId(),
                'vehiculeType' => $livreur->getVehiculeType(),
                'licenseId' => $livreur->getLicenseId(),
                'isAvailable' => $livreur->isAvailable(),
                'avatarUrl' => $livreur->getAvatarUrl(),
            ]
        ]);
    }

    /// PATCH /api/livreur/profile - Mettre à jour le profil livreur
    #[Route('/livreur/profile', name: 'api_livreur_profile_update', methods: ['PATCH'])]
    public function updateProfile(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $livreur = $this->requireLivreur();
        $data = $request->toArray();

        // Mise à jour des informations
        if (isset($data['vehiculeType'])) {
            $livreur->setVehiculeType((string)$data['vehiculeType']);
        }

        if (isset($data['licenseId'])) {
            $livreur->setLicenseId((string)$data['licenseId']);
        }

        if (isset($data['isAvailable'])) {
            $livreur->setIsAvailable((bool)$data['isAvailable']);
        }

        // Gestion de l'avatar
        if (isset($data['avatarUrl'])) {
            // Supprimer l'ancien avatar si différent
            $oldAvatarUrl = $livreur->getAvatarUrl();
            if ($oldAvatarUrl && $oldAvatarUrl !== $data['avatarUrl']) {
                $oldPublicId = $this->cloudinaryService->extractPublicId($oldAvatarUrl);
                if ($oldPublicId) {
                    try {
                        $this->cloudinaryService->deleteImage($oldPublicId);
                    } catch (\Exception $e) {
                        // Log error but continue
                    }
                }
            }
            $livreur->setAvatarUrl((string)$data['avatarUrl']);
        }

        $em->flush();

        return $this->json([
            'success' => true,
            'data' => [
                'id' => $livreur->getId(),
                'vehiculeType' => $livreur->getVehiculeType(),
                'licenseId' => $livreur->getLicenseId(),
                'isAvailable' => $livreur->isAvailable(),
                'avatarUrl' => $livreur->getAvatarUrl(),
            ]
        ]);
    }

    // DELETE /api/livreur/avatar - Supprimer l'avatar
    #[Route('/livreur/avatar', name: 'api_livreur_avatar_delete', methods: ['DELETE'])]
    public function deleteAvatar(EntityManagerInterface $em): JsonResponse
    {
        $livreur = $this->requireLivreur();
        
        $avatarUrl = $livreur->getAvatarUrl();
        if ($avatarUrl) {
            $publicId = $this->cloudinaryService->extractPublicId($avatarUrl);
            if ($publicId) {
                try {
                    $this->cloudinaryService->deleteImage($publicId);
                } catch (\Exception $e) {
                    // Log error but continue
                }
            }
            
            $livreur->setAvatarUrl(null);
            $em->flush();
        }

        return $this->json(['success' => true]);
    }

    // PATCH /api/livreur/availability - Basculer la disponibilité
    #[Route('/livreur/availability', name: 'api_livreur_toggle_availability', methods: ['PATCH'])]
    public function toggleAvailability(EntityManagerInterface $em): JsonResponse
    {
        $livreur = $this->requireLivreur();
        
        $livreur->setIsAvailable(!$livreur->isAvailable());
        $em->flush();

        return $this->json([
            'success' => true,
            'isAvailable' => $livreur->isAvailable()
        ]);
    }
}