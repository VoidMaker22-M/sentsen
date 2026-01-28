<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\ApiResponseService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Psr\Log\LoggerInterface;


#[Route('/api')]
class FcmController extends AbstractController
{
    public function __construct(
        private readonly ApiResponseService $apiResponse,
        private readonly LoggerInterface $logger
    ) {}

    // POST /api/fcm/register
    #[Route('/fcm/register', name: 'api_fcm_register', methods: ['POST'])]
    public function register(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $user = $this->requireUser();
        $data = $request->toArray();

        // Récupérer le token depuis le body
        $fcmToken = $data['fcmToken'] ?? $data['token'] ?? null;

        if (!$fcmToken) {
            return $this->apiResponse->error('Token FCM manquant', 400);
        }

        $this->logger->info('📱 Enregistrement token FCM', [
            'user_id' => $user->getId(),
            'user_email' => $user->getEmail(),
            'token_prefix' => substr($fcmToken, 0, 20) . '...',
        ]);

        // Sauvegarder le token dans la base
        $user->setFcmToken($fcmToken);
        $em->flush();

        return $this->apiResponse->success([
            'message' => 'Token FCM enregistré avec succès'
        ]);
    }

    // POST /api/fcm/unregister
    #[Route('/fcm/unregister', name: 'api_fcm_unregister', methods: ['POST'])]
    public function unregister(EntityManagerInterface $em): JsonResponse
    {
        $user = $this->requireUser();

        $this->logger->info('📱 Suppression token FCM', [
            'user_id' => $user->getId(),
            'user_email' => $user->getEmail(),
        ]);

        // Supprimer le token
        $user->setFcmToken(null);
        $em->flush();

        return $this->apiResponse->success([
            'message' => 'Token FCM supprimé avec succès'
        ]);
    }

    // GET /api/fcm/status
    #[Route('/fcm/status', name: 'api_fcm_status', methods: ['GET'])]
    public function status(): JsonResponse
    {
        $user = $this->requireUser();
        $hasToken = !empty($user->getFcmToken());

        return $this->apiResponse->success([
            'hasToken' => $hasToken,
            'tokenPrefix' => $hasToken ? substr($user->getFcmToken(), 0, 20) . '...' : null,
        ]);
    }

    // Récupère l'utilisateur authentifié ou lance une exception
    private function requireUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Authentification requise');
        }
        return $user;
    }
}