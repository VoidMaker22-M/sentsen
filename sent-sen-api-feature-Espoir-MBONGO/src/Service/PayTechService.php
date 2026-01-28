<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;

class PayTechService
{
    private const API_URL      = 'https://paytech.sn/api/payment/request-payment';
    private const CHECK_URL    = 'https://paytech.sn/api/payment/check/';
    private const CHECKOUT_URL = 'https://paytech.sn/payment/checkout/';

    private string $apiKey;
    private string $apiSecret;
    private string $env;
    private string $successUrl;
    private string $cancelUrl;
    private string $ipnUrl;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        string $paytechApiKey,
        string $paytechApiSecret,
        string $paytechEnv,
        string $appUrl
    ) {
        $this->apiKey    = $paytechApiKey;
        $this->apiSecret = $paytechApiSecret;
        $this->env       = $paytechEnv;

        $baseUrl = rtrim($appUrl, '/');

        $this->successUrl = $baseUrl . '/api/paiement/success';
        $this->cancelUrl  = $baseUrl . '/api/paiement/cancel';
        $this->ipnUrl     = $baseUrl . '/webhooks/paiement/paytech';

        $this->logger->info('PayTechService initialized', [
            'env'         => $this->env,
            'success_url' => $this->successUrl,
            'cancel_url'  => $this->cancelUrl,
            'ipn_url'     => $this->ipnUrl,
        ]);
    }

    /**
     * Initialise un paiement PayTech
     */
    public function initPayment(array $data): array
    {
        try {
            $this->logger->info('🔵 PayTech - DÉBUT initPayment', [
                'data_received' => $data,
                'env'           => $this->env,
            ]);

            // Validation
            if (empty($data['amount']) || empty($data['ref_command'])) {
                return [
                    'success' => false,
                    'error'   => 'Paramètres manquants (amount, ref_command)',
                ];
            }

            $amount = (int) round((float) $data['amount']);
            if ($amount <= 0) {
                return [
                    'success' => false,
                    'error'   => 'Montant invalide',
                ];
            }

            // Payload PayTech
            $payload = [
                'item_name'    => $data['item_name'] ?? 'Commande SENT SEN',
                'item_price'   => $amount,
                'currency'     => $data['currency'] ?? 'XOF',
                'ref_command'  => $data['ref_command'],
                'command_name' => $data['item_name'] ?? 'Commande',
                'env'          => $this->env,
                'ipn_url'      => $this->ipnUrl,
                'success_url'  => $this->successUrl,
                'cancel_url'   => $this->cancelUrl,
            ];

            $headers = [
                'Accept'       => 'application/json',
                'Content-Type' => 'application/x-www-form-urlencoded',
                'API_KEY'      => $this->apiKey,
                'API_SECRET'   => $this->apiSecret,
            ];

            $response = $this->httpClient->request('POST', self::API_URL, [
                'headers' => $headers,
                'body'    => http_build_query($payload),
                'timeout' => 30,
            ]);

            $statusCode = $response->getStatusCode();
            $content    = $response->getContent(false);
            $dataResp   = json_decode($content, true) ?? [];

            if ($statusCode === 200 && isset($dataResp['success']) && (int) $dataResp['success'] === 1) {
                $token       = $dataResp['token'] ?? null;
                $redirectUrl = self::CHECKOUT_URL . $token;

                return [
                    'success'      => true,
                    'token'        => $token,
                    'redirect_url' => $redirectUrl,
                    'success_url'  => $this->successUrl,
                    'cancel_url'   => $this->cancelUrl,
                ];
            }

            $errorMsg = $dataResp['message'] ?? $dataResp['error'] ?? 'Erreur PayTech inconnue';

            return [
                'success' => false,
                'error'   => $errorMsg,
            ];
        } catch (\Throwable $e) {
            $this->logger->error('❌ PayTech - Exception', [
                'message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error'   => 'Erreur technique: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Vérifie le statut d'un paiement via le token PayTech
     */
    public function checkPaymentStatus(string $token): array
    {
        try {
            $url = self::CHECK_URL . $token;

            $this->logger->info('🔍 Vérification statut PayTech', [
                'token' => $token,
                'url' => $url,
            ]);

            $response = $this->httpClient->request('GET', $url, [
                'headers' => [
                    'Accept'     => 'application/json',
                    'API_KEY'    => $this->apiKey,
                    'API_SECRET' => $this->apiSecret,
                ],
                'timeout' => 30,
            ]);

            $statusCode = $response->getStatusCode();
            $data       = $response->toArray(false);

            $this->logger->info('📥 Réponse statut PayTech', [
                'status_code' => $statusCode,
                'data' => $data,
            ]);

            if ($statusCode === 200) {
                return [
                    'success' => true,
                    'status'  => $data['status'] ?? 'unknown',
                    'data'    => $data,
                ];
            }

            return [
                'success' => false,
                'error'   => $data['message'] ?? 'Erreur lors de la vérification',
            ];
        } catch (\Throwable $e) {
            $this->logger->error('❌ Erreur vérification statut PayTech', [
                'token' => $token,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error'   => $e->getMessage(),
            ];
        }
    }

    /**
     * Vérifie la signature d'un webhook PayTech
     */
    public function verifyWebhookSignature(Request $request): bool
    {
        // 1. Récupérer la signature (PayTech peut l'envoyer de différentes façons)
        $signature = $request->headers->get('X-PayTech-Signature')
            ?? $request->headers->get('X-Signature')
            ?? $request->request->get('signature')
            ?? $request->query->get('signature');

        // 2. Si pas de signature en mode test, accepter quand même
        if (!$signature) {
            if ($this->env === 'test') {
                $this->logger->warning('⚠️ Mode test : webhook sans signature accepté');
                return true;
            }
            
            $this->logger->error('❌ Webhook sans signature en production');
            return false;
        }

        // 3. Calculer la signature attendue
        $payload = $request->getContent();
        $expectedSignature = hash_hmac('sha256', $payload, $this->apiSecret);

        // 4. Comparer les signatures
        if (!hash_equals($expectedSignature, $signature)) {
            $this->logger->error('❌ Signature webhook invalide', [
                'expected_prefix' => substr($expectedSignature, 0, 20),
                'received_prefix' => substr($signature, 0, 20),
            ]);
            return false;
        }

        $this->logger->info('✅ Signature webhook valide');
        return true;
    }

    /**
     * Parse les données d'un webhook PayTech
     */
    public function parseWebhookData(array $data): array
    {
        return [
            'status'         => $this->mapPayTechStatus($data['status'] ?? ''),
            'ref_command'    => $data['ref_command'] ?? null,
            'token'          => $data['token'] ?? null,
            'amount'         => (int) ($data['item_price'] ?? 0),
            'currency'       => $data['currency'] ?? 'XOF',
            'payment_method' => $data['payment_method'] ?? 'unknown',
            'transaction_id' => $data['transaction_id'] ?? null,
            'custom_field'   => $data['custom_field'] ?? null,
            'raw_data'       => $data,
        ];
    }

    private function mapPayTechStatus(string $paytechStatus): string
    {
        return match (strtolower($paytechStatus)) {
            'success', 'completed'           => 'SUCCES',
            'failed', 'cancelled', 'expired' => 'ECHEC',
            'pending', 'processing'          => 'EN_ATTENTE',
            default                          => 'INITIE',
        };
    }

    public static function generateReference(int $commandeId): string
    {
        return 'CMD-' . $commandeId . '-' . time();
    }

    public function getEnvironment(): string
    {
        return $this->env;
    }

    public function isTestMode(): bool
    {
        return $this->env === 'test';
    }
}