<?php

namespace App\Controller;

use App\Service\FcmService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

class TestFcmController extends AbstractController
{
    #[Route('/test-fcm', name: 'test_fcm', methods: ['GET'])]
    public function test(FcmService $fcmService): JsonResponse
    {
        $isEnabled = $fcmService->isEnabled();

        return $this->json([
            'fcm_enabled' => $isEnabled,
            'message' => $isEnabled 
                ? '✅ Firebase est configuré et prêt' 
                : '❌ Firebase n\'est pas configuré (vérifiez FIREBASE_CREDENTIALS_BASE64)',
            'timestamp' => date('Y-m-d H:i:s'),
        ]);
    }
}