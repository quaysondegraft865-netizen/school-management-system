<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/payment.php';
require_role(['admin', 'teacher', 'parent', 'super_admin', 'school_admin']);

$parentId = current_user()['id'] ?? null;
$error = '';
$success = '';
$paymentUrl = null;

if ($parentId === null) {
    flash('error', 'Please login as a parent to make payments.');
    redirect('login.php');
}

if (is_post()) {
    $feeId = (int) ($_POST['fee_id'] ?? 0);
    $amount = (float) ($_POST['amount'] ?? 0);

    if ($feeId <= 0 || $amount <= 0) {
        $error = 'Invalid fee or amount.';
    } else {
        $stmt = $pdo->prepare('SELECT f.*, s.name AS student_name, s.admission_no FROM fees f JOIN students s ON s.id = f.student_id WHERE f.id = :id AND (s.guardian_id = :guardian_id OR s.id IN (SELECT student_id FROM student_guardians WHERE guardian_user_id = :guardian_id2))');
        $stmt->execute(['id' => $feeId, 'guardian_id' => $parentId, 'guardian_id2' => $parentId]);
        $fee = $stmt->fetch();

        if (!$fee) {
            $error = 'Fee not found or access denied.';
        } elseif ((float) $fee['amount'] <= 0) {
            $error = 'This fee has no amount due.';
        } elseif ($amount > ((float) $fee['amount'] - (float) $fee['paid_amount'])) {
            $error = 'Amount exceeds remaining balance.';
        } else {
            $reference = 'PAY-' . strtoupper(uniqid()) . '-' . $parentId;
            $email = current_user()['username'] ?? 'parent@example.com';

            if (!str_contains($email, '@')) {
                $email = 'parent' . $parentId . '@school.local';
            }

            $callbackUrl = rtrim((string) ($config['app_url'] ?? 'http://localhost/school3'), '/') . '/payment_callback.php';
            $result = initiate_payment([
                'email' => $email,
                'amount' => $amount,
                'reference' => $reference,
                'callback_url' => $callbackUrl,
                'fee_id' => $fee['id'],
                'student_id' => $fee['student_id'],
                'guardian_user_id' => $parentId,
                'fee_title' => $fee['title'],
            ]);

            if ($result['status']) {
                $stmt = $pdo->prepare('INSERT INTO payment_transactions (fee_id, student_id, guardian_user_id, amount, currency, provider, reference, status) VALUES (:fee_id, :student_id, :guardian_user_id, :amount, :currency, :provider, :reference, "pending")');
                $stmt->execute([
                    'fee_id' => $fee['id'],
                    'student_id' => $fee['student_id'],
                    'guardian_user_id' => $parentId,
                    'amount' => $amount,
                    'currency' => get_payment_config()['currency'],
                    'provider' => get_payment_config()['provider'],
                    'reference' => $reference,
                ]);

                $paymentUrl = $result['authorization_url'];
            } else {
                $error = $result['message'] ?? 'Payment initialization failed.';
            }
        }
    }
}

$stmt = $pdo->prepare('SELECT * FROM students WHERE guardian_id = :guardian_id OR id IN (SELECT student_id FROM student_guardians WHERE guardian_user_id = :guardian_user_id)');
$stmt->execute(['guardian_id' => $parentId, 'guardian_user_id' => $parentId]);
$children = $stmt->fetchAll();

$childId = $_GET['student_id'] ?? ($children[0]['id'] ?? 0);
$fees = [];

if ($childId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM fees WHERE student_id = :id ORDER BY due_date DESC');
    $stmt->execute(['id' => $childId]);
    $fees = $stmt->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-title">
    <h1><i class="fa-solid fa-credit-card"></i> Pay School Fees</h1>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>

<?php if ($paymentUrl): ?>
    <div class="card">
        <h2>Complete Payment</h2>
        <p>You are being redirected to the payment gateway. If you are not redirected automatically, click the button below.</p>
        <a href="<?= e($paymentUrl) ?>" class="button primary" target="_blank" rel="noopener">Pay Now</a>
        <script>setTimeout(function(){ window.location.href = <?= json_encode($paymentUrl) ?>; }, 3000);</script>
    </div>
<?php endif; ?>

<?php if ($children): ?>
    <div class="card" style="margin-top: 24px;">
        <h2>Select Child</h2>
        <form method="get" style="display: flex; gap: 12px; align-items: flex-end;">
            <label>
                Student
                <select name="student_id" onchange="this.form.submit()">
                    <?php foreach ($children as $child): ?>
                        <option value="<?= e($child['id']) ?>" <?= (int) $child['id'] === (int) $childId ? 'selected' : '' ?>><?= e($child['name']) ?> (<?= e($child['admission_no']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </label>
        </form>
    </div>
<?php endif; ?>

<?php if ($fees): ?>
    <div class="card" style="margin-top: 24px;">
        <h2>Fee Records</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Amount</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($fees as $fee): ?>
                        <?php
                            $balance = max(0, (float) $fee['amount'] - (float) $fee['paid_amount']);
                            $canPay = $balance > 0 && in_array($fee['status'], ['unpaid', 'partial', 'overdue'], true);
                        ?>
                        <tr>
                            <td><?= e($fee['title']) ?></td>
                            <td>GHS <?= e(number_format($fee['amount'], 2)) ?></td>
                            <td>GHS <?= e(number_format($fee['paid_amount'], 2)) ?></td>
                            <td><strong>GHS <?= e(number_format($balance, 2)) ?></strong></td>
                            <td><?= e($fee['due_date']) ?></td>
                            <td><span class="badge"><?= e($fee['status']) ?></span></td>
                            <td>
                                <?php if ($canPay): ?>
                                    <form method="post" style="display: inline;">
                                        <input type="hidden" name="fee_id" value="<?= e($fee['id']) ?>">
                                        <input type="hidden" name="amount" value="<?= e(number_format($balance, 2)) ?>">
                                        <button type="submit" class="button primary">Pay GHS <?= e(number_format($balance, 2)) ?></button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted">No payment due</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php elseif ($childId > 0): ?>
    <div class="card" style="margin-top: 24px;">
        <p class="muted">No fee records found for this student.</p>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
