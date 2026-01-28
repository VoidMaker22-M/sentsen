<?php

namespace App\Service;

use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as FcmNotification;
use Psr\Log\LoggerInterface;

class FcmService
{
    private $messaging;
    private bool $isEnabled = false;

    public function __construct(
        private readonly LoggerInterface $logger,
        string $projectDir,
        ?string $firebaseCredsBase64 = null
    ) {
        try {
            // RAILWAY : Via variable base64
            if (!empty($firebaseCredsBase64)) {
                $this->logger->info('🔧 Init Firebase via base64 (Railway)');
                
                $decoded = base64_decode($firebaseCredsBase64, true);
                if ($decoded === false) {
                    throw new \RuntimeException('Erreur décodage base64');
                }
                
                $tempFile = sys_get_temp_dir() . '/firebase-' . uniqid() . '.json';
                file_put_contents($tempFile, $decoded);
                
                $factory = (new Factory)->withServiceAccount($tempFile);
                $this->messaging = $factory->createMessaging();
                $this->isEnabled = true;
                
                @unlink($tempFile);
                
                $this->logger->info('✅ Firebase initialisé (Railway)');
                return;
            }

            // LOCAL : Via fichier
            $credentialsPath = $projectDir . '/config/firebase/sent-sen-firebase-credentials.json';
            
            if (!file_exists($credentialsPath)) {
                $this->logger->warning('⚠️ Firebase credentials introuvable');
                return;
            }

            $this->logger->info('🔧 Init Firebase via fichier (Local)');
            
            $factory = (new Factory)->withServiceAccount($credentialsPath);
            $this->messaging = $factory->createMessaging();
            $this->isEnabled = true;
            
            $this->logger->info('✅ Firebase initialisé (Local)');
            
        } catch (\Throwable $e) {
            $this->logger->error('❌ Erreur init Firebase', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function isEnabled(): bool
    {
        return $this->isEnabled;
    }

    public function sendNotification(
        string $fcmToken,
        string $title,
        string $body,
        ?array $data = null
    ): bool {
        if (!$this->isEnabled) {
            $this->logger->warning('⚠️ FCM désactivé');
            return false;
        }

        if (empty($fcmToken)) {
            $this->logger->warning('⚠️ Token FCM vide');
            return false;
        }

        try {
            $notification = FcmNotification::create($title, $body);
            
            $messageBuilder = CloudMessage::withTarget('token', $fcmToken)
                ->withNotification($notification);

            if ($data && !empty($data)) {
                $stringData = [];
                foreach ($data as $key => $value) {
                    $stringData[$key] = (string)$value;
                }
                $messageBuilder = $messageBuilder->withData($stringData);
            }

            $result = $this->messaging->send($messageBuilder);

            $this->logger->info('✅ Notif FCM envoyée', [
                'token_prefix' => substr($fcmToken, 0, 20) . '...',
                'title' => $title,
            ]);

            return true;
        } catch (\Throwable $e) {
            $this->logger->error('❌ Erreur envoi FCM', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    public function sendMulticast(
        array $fcmTokens,
        string $title,
        string $body,
        ?array $data = null
    ): array {
        if (!$this->isEnabled) {
            return ['success' => 0, 'failure' => 0];
        }

        $fcmTokens = array_filter($fcmTokens);

        if (empty($fcmTokens)) {
            return ['success' => 0, 'failure' => 0];
        }

        try {
            $notification = FcmNotification::create($title, $body);
            $messageBuilder = CloudMessage::new()->withNotification($notification);

            if ($data && !empty($data)) {
                $stringData = [];
                foreach ($data as $key => $value) {
                    $stringData[$key] = (string)$value;
                }
                $messageBuilder = $messageBuilder->withData($stringData);
            }

            $report = $this->messaging->sendMulticast($messageBuilder, $fcmTokens);

            $this->logger->info('📤 Multicast envoyé', [
                'total' => count($fcmTokens),
                'success' => $report->successes()->count(),
            ]);

            return [
                'success' => $report->successes()->count(),
                'failure' => $report->failures()->count(),
            ];
        } catch (\Throwable $e) {
            $this->logger->error('❌ Erreur multicast', [
                'error' => $e->getMessage(),
            ]);
            return ['success' => 0, 'failure' => count($fcmTokens)];
        }
    }
}