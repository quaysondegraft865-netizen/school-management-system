<?php

$config = require __DIR__ . '/../config.php';

function get_payment_config(): array
{
    global $config;

    return [
        'provider' => $config['payment_provider'] ?? 'paystack',
        'public_key' => $config['payment_public_key'] ?? '',
        'secret_key' => $config['payment_secret_key'] ?? '',
        'currency' => $config['payment_currency'] ?? 'GHS',
        'base_url' => 'https://api.paystack.co',
    ];
}

function initiate_payment(array $payload): array
{
    $paymentConfig = get_payment_config();

    if ($paymentConfig['provider'] !== 'paystack') {
        return ['status' => false, 'message' => 'Unsupported payment provider.'];
    }

    return initiate_paystack_payment($payload, $paymentConfig);
}

function initiate_paystack_payment(array $payload, array $paymentConfig): array
{
    if (empty($paymentConfig['public_key']) || empty($paymentConfig['secret_key'])) {
        return ['status' => false, 'message' => 'Payment gateway is not configured.'];
    }

    $url = rtrim($paymentConfig['base_url'], '/') . '/transaction/initialize';

    $body = [
        'email' => $payload['email'],
        'amount' => (int) round((float) $payload['amount'] * 100),
        'currency' => $paymentConfig['currency'],
        'reference' => $payload['reference'],
        'callback_url' => $payload['callback_url'],
        'metadata' => [
            'fee_id' => (int) $payload['fee_id'],
            'student_id' => (int) $payload['student_id'],
            'guardian_user_id' => (int) $payload['guardian_user_id'],
            'custom_fields' => [
                ['display_name' => 'Fee Title', 'variable_name' => 'fee_title', 'value' => $payload['fee_title']],
            ],
        ],
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($body),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $paymentConfig['secret_key'],
        ],
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $decoded = json_decode($response, true);

    if ($httpCode >= 200 && $httpCode < 300 && !empty($decoded['data']['authorization_url'])) {
        return [
            'status' => true,
            'authorization_url' => $decoded['data']['authorization_url'],
            'access_code' => $decoded['data']['access_code'],
            'reference' => $decoded['data']['reference'],
        ];
    }

    $message = $decoded['message'] ?? 'Payment initialization failed.';
    return ['status' => false, 'message' => $message];
}

function verify_paystack_transaction(string $reference): array
{
    $paymentConfig = get_payment_config();

    if (empty($paymentConfig['secret_key'])) {
        return ['status' => false, 'message' => 'Payment gateway is not configured.'];
    }

    $url = rtrim($paymentConfig['base_url'], '/') . '/transaction/verify/' . urlencode($reference);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $paymentConfig['secret_key'],
        ],
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $decoded = json_decode($response, true);

    if ($httpCode >= 200 && $httpCode < 300 && !empty($decoded['data'])) {
        $data = $decoded['data'];
        $status = ($data['status'] === 'success') ? 'success' : (($data['status'] === 'failed') ? 'failed' : 'pending');

        return [
            'status' => true,
            'transaction_status' => $status,
            'amount' => ($data['amount'] ?? 0) / 100,
            'paid_at' => $data['paid_at'] ?? null,
            'gateway_response' => $response,
        ];
    }

    $message = $decoded['message'] ?? 'Transaction verification failed.';
    return ['status' => false, 'message' => $message];
}
