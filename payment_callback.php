<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/payment.php';
require_role(['admin', 'teacher', 'parent', 'super_admin', 'school_admin']);

$reference = trim((string) ($_GET['reference'] ?? ''));
$message = '';

if ($reference === '') {
    flash('error', 'Missing payment reference.');
    redirect('parent_portal.php');
}

$stmt = $pdo->prepare('SELECT * FROM payment_transactions WHERE reference = :reference LIMIT 1');
$stmt->execute(['reference' => $reference]);
$tx = $stmt->fetch();

if (!$tx) {
    flash('error', 'Payment transaction not found.');
    redirect('parent_portal.php');
}

if ($tx['status'] !== 'pending') {
    flash('info', 'This payment has already been processed.');
    redirect('parent_portal.php');
}

$result = verify_paystack_transaction($reference);

if ($result['status'] && $result['transaction_status'] === 'success') {
    $pdo->prepare('UPDATE payment_transactions SET status = "success", paid_at = NOW(), external_reference = :external_reference, gateway_response = :gateway_response WHERE id = :id')
        ->execute([
            'external_reference' => $reference,
            'gateway_response' => $result['gateway_response'],
            'id' => (int) $tx['id'],
        ]);

    $stmt = $pdo->prepare('SELECT paid_amount, amount FROM fees WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => (int) $tx['fee_id']]);
    $fee = $stmt->fetch();

    if ($fee) {
        $newPaid = (float) $fee['paid_amount'] + (float) $tx['amount'];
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

    $message = 'Payment successful! Your fee has been updated.';
} elseif ($result['status'] && $result['transaction_status'] === 'failed') {
    $pdo->prepare('UPDATE payment_transactions SET status = "failed", gateway_response = :gateway_response WHERE id = :id')
        ->execute([
            'gateway_response' => $result['gateway_response'],
            'id' => (int) $tx['id'],
        ]);

    $message = 'Payment failed. Please try again.';
} else {
    $message = 'Payment could not be verified. Please contact support if amount was deducted.';
}

require_once __DIR__ . '/config/sms.php';

$stmt = $pdo->prepare('SELECT s.name, s.admission_no, u.phone FROM students s JOIN users u ON u.id = s.guardian_id WHERE s.id = :id LIMIT 1');
$stmt->execute(['id' => (int) $tx['student_id']]);
$student = $stmt->fetch();

if ($student && !empty($student['phone'])) {
    $phone = preg_replace('/[^0-9+]/', '', $student['phone']);
    $smsText = "Payment " . ($result['transaction_status'] === 'success' ? 'confirmed' : 'failed') . " for " . $student['name'] . " (" . $student['admission_no'] . "). Ref: " . $reference . ". Amount: GHS " . number_format($tx['amount'], 2) . ".";
    send_sms($phone, $smsText, ['reference' => $reference, 'fee_id' => $tx['fee_id']]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Result - Nkroful Agric SHS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 font-sans antialiased">
    <div class="max-w-lg mx-auto p-6">
        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-8 text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full mb-4 <?= ($result['transaction_status'] ?? '') === 'success' ? 'bg-emerald-100 text-emerald-600' : 'bg-red-100 text-red-600' ?>">
                <i class="fa-solid <?= ($result['transaction_status'] ?? '') === 'success' ? 'fa-check' : 'fa-xmark' ?> text-2xl"></i>
            </div>
            <h1 class="text-xl font-bold text-gray-900 mb-2"><?= e($message) ?></h1>
            <p class="text-sm text-gray-500 mb-6">Reference: <strong><?= e($reference) ?></strong></p>
            <a href="parent_portal.php" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-lg hover:bg-blue-700 transition">
                Back to Parent Portal
            </a>
        </div>
    </div>
</body>
</html>
