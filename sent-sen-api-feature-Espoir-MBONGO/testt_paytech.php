<?php

// Vos vraies clés de test
$apiKey = '**********';
$apiSecret = '***********';

$payload = [
    'item_name' => 'Test Commande',
    'item_price' => 1000,
    'currency' => 'XOF',
    'ref_command' => 'TEST-' . time(),
    'command_name' => 'Test',
    'env' => 'test',
    'ipn_url' => 'https://nondisciplinary-unprintably-shawnna.ngrok-free.dev/webhooks/paiement/paytech',
    'success_url' => 'https://nondisciplinary-unprintably-shawnna.ngrok-free.dev/api/paiement/success',
    'cancel_url' => 'https://nondisciplinary-unprintably-shawnna.ngrok-free.dev/api/paiement/cancel',
];

$ch = curl_init('https://paytech.sn/api/payment/request-payment');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query($payload),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Accept: application/json',
        'Content-Type: application/x-www-form-urlencoded',
        'API_KEY: ' . $apiKey,
        'API_SECRET: ' . $apiSecret,
    ],
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: $httpCode\n";
echo "Response:\n";
print_r(json_decode($response, true));