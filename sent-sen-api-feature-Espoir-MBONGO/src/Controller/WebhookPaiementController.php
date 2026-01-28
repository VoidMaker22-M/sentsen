<?php

namespace App\Controller;

use App\Service\ApiResponseService;
use App\Service\PaymentWebhookService;
use App\Service\PayTechService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Psr\Log\LoggerInterface;

#[Route('/webhooks')]
class WebhookPaiementController extends AbstractController
{
    public function __construct(
        private readonly PaymentWebhookService $webhookService,
        private readonly PayTechService $payTechService,
        private readonly ApiResponseService $apiResponse,
        private readonly LoggerInterface $logger
    ) {}

    // POST /webhooks/paiement/{provider}
    #[Route('/paiement/{provider}', name: 'webhook_paiement', methods: ['POST', 'GET'])]
    public function webhook(string $provider, Request $request): JsonResponse
    {
        $this->logger->info('🔵 Webhook reçu', [
            'provider' => $provider,
            'method' => $request->getMethod(),
            'content_type' => $request->headers->get('Content-Type'),
        ]);

        try {
            // Récupérer le payload
            $payload = $request->getContent();
            
            // Gérer les webhooks GET
            if ($request->getMethod() === 'GET' || empty($payload)) {
                $payload = json_encode($request->query->all());
                $this->logger->info('Webhook GET converti en JSON', [
                    'query_params' => $request->query->all(),
                ]);
            }

            // Gérer form-urlencoded
            $contentType = $request->headers->get('Content-Type', '');
            if (str_contains($contentType, 'application/x-www-form-urlencoded')) {
                $payload = json_encode($request->request->all());
                $this->logger->info('Payload form-urlencoded converti en JSON');
            }

            // Vérifier la signature (seulement pour PayTech)
            if (strtolower($provider) === 'paytech') {
                if (!$this->payTechService->verifyWebhookSignature($request)) {
                    $this->logger->error('❌ Signature webhook invalide');
                    return $this->apiResponse->error('Signature invalide', 401);
                }
            }

            // Traiter le webhook
            $result = $this->webhookService->handle($provider, $payload);

            if ($result->ok) {
                return $this->apiResponse->success([
                    'message' => 'Webhook traité avec succès'
                ]);
            }

            return $this->apiResponse->error(
                $result->message ?? 'Erreur lors du traitement',
                400
            );

        } catch (\Throwable $e) {
            $this->logger->error('❌ Exception webhook', [
                'provider' => $provider,
                'error' => $e->getMessage(),
            ]);

            return $this->apiResponse->error(
                'Erreur serveur: ' . $e->getMessage(),
                500
            );
        }
    }

    // GET /webhooks/paiement/test
    #[Route('/paiement/test', name: 'webhook_paiement_test', methods: ['GET'])]
    public function test(): JsonResponse
    {
        return $this->apiResponse->success([
            'message' => 'Webhook endpoint opérationnel',
            'timestamp' => (new \DateTimeImmutable())->format(DATE_ATOM),
            'supported_providers' => [
                'paytech' => 'Orange Money, Wave, Free Money',
            ],
        ]);
    }
}