<?php

namespace App\Controller;

use App\Entity\Client;
use App\Entity\User;
use App\Service\CloudinaryService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api')]
class ClientController extends AbstractController
{
    public function __construct(
        private CloudinaryService $cloudinaryService
    ) {}

    private function requireClient(): Client
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Auth requise');
        }
        
        $client = $user->getClient();
        if (!$client) {
            throw $this->createAccessDeniedException('Profil client requis');
        }
        
        return $client;
    }

    // Formatte le profil client avec les données de User
    private function formatClientProfile(Client $client): array
    {
        $user = $client->getUser();
        
        return [
            'id' => $client->getId(),
            'fullName' => $client->getFullName(),
            'loyaltyPoints' => $client->getLoyaltyPoints(),
            'avatarUrl' => $client->getAvatarUrl(),
            'email' => $user->getEmail(),
            'phone' => $user->getTelephone(),
        ];
    }

    // GET /api/client/profile
    #[Route('/client/profile', name: 'api_client_profile', methods: ['GET'])]
    public function getProfile(): JsonResponse
    {
        $client = $this->requireClient();
        
        return $this->json([
            'success' => true,
            'data' => $this->formatClientProfile($client)
        ]);
    }

    // PATCH /api/client/profile
    #[Route('/client/profile', name: 'api_client_profile_update', methods: ['PATCH'])]
    public function updateProfile(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $client = $this->requireClient();
        $user = $client->getUser();
        $data = $request->toArray();

        //  Mise à jour du nom complet (Client)
        if (isset($data['fullName'])) {
            $client->setFullName((string)$data['fullName']);
        }

        //  AJOUT : Mise à jour de l'email (User)
        if (isset($data['email'])) {
            $user->setEmail((string)$data['email']);
        }

        //  AJOUT : Mise à jour du téléphone (User)
        if (isset($data['phone'])) {
            $user->setTelephone((string)$data['phone']);
        }

        // Gestion de l'avatar (Client)
        if (isset($data['avatarUrl'])) {
            // Supprimer l'ancien avatar si différent
            $oldAvatarUrl = $client->getAvatarUrl();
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
            $client->setAvatarUrl((string)$data['avatarUrl']);
        }

        $em->flush();

        return $this->json([
            'success' => true,
            'data' => $this->formatClientProfile($client)
        ]);
    }

    // DELETE /api/client/avatar
    #[Route('/client/avatar', name: 'api_client_avatar_delete', methods: ['DELETE'])]
    public function deleteAvatar(EntityManagerInterface $em): JsonResponse
    {
        $client = $this->requireClient();
        
        $avatarUrl = $client->getAvatarUrl();
        if ($avatarUrl) {
            $publicId = $this->cloudinaryService->extractPublicId($avatarUrl);
            if ($publicId) {
                try {
                    $this->cloudinaryService->deleteImage($publicId);
                } catch (\Exception $e) {
                    // Log error but continue
                }
            }
            
            $client->setAvatarUrl(null);
            $em->flush();
        }

        return $this->json(['success' => true]);
    }
}