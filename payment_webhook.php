<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/payment.php';

$payload = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';

$paymentConfig = get_payment_config();
$expectedSignature = hash_hmac('sha512', $payload, $paymentConfig['secret_key']);

if ($signature !== $expectedSignature) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Invalid signature.']);
    exit;
}

$event = json_decode($payload, true);

if (empty($event['data']['reference']) || empty($event['event']) || $event['event'] !== 'charge.success') {
    http_response_code(200);
    echo json_encode(['status' => 'success', 'message' => 'Event ignored.']);
    exit;
}

$reference = $event['data']['reference'];
$status = $event['data']['status'] ?? 'pending';
$gatewayResponse = json_encode($event['data']);

$stmt = $pdo->prepare('SELECT * FROM payment_transactions WHERE reference = :reference LIMIT 1');
$stmt->execute(['reference' => $reference]);
$tx = $stmt->fetch();

if (!$tx) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'Transaction not found.']);
    exit;
}

if ($tx['status'] !== 'pending') {
    http_response_code(200);
    echo json_encode(['status' => 'success', 'message' => 'Already processed.']);
    exit;
}

$newStatus = ($status === 'success') ? 'success' : (($status === 'failed') ? 'failed' : 'pending');

$pdo->prepare('UPDATE payment_transactions SET status = :status, paid_at = NOW(), gateway_response = :gateway_response WHERE id = :id')
    ->execute([
        'status' => $newStatus,
        'gateway_response' => $gatewayResponse,
        'id' => (int) $tx['id'],
    ]);

if ($newStatus === 'success') {
    $stmt = $pdo->prepare('SELECT paid_amount, amount FROM fees WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => (int) $tx['fee_id']]);
    $fee = $stmt->fetch();

    if ($fee) {
        $amountPaid = (float) ($event['data']['amount'] ?? $tx['amount'] * 100) / 100;
        $newPaid = (float) $fee['paid_amount'] + $amountPaid;
        $status = $newPaid >= (float) $fee['amount'] ? 'paid' : 'partial';
        $paymentDate = date('Y-m-d');

        $pdo->prepare('UPDATE fees SET paid_amount = :paid_amount, payment_date = :payment_date, payment_method = "online", status = :status WHERE id = :id')
            ->execute([
                'paid_amount' => $newPaid,
                'payment_date' => $paymentDate,
                'status' => $status,
                'id' => (int) $tx['fee_id'],
            ]);
    }
}

http_response_code(200);
echo json_encode(['status' => 'success', 'message' => 'Webhook processed.']);
