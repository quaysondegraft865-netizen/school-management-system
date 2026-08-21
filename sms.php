<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/sms.php';
require_role(['admin', 'super_admin', 'school_admin']);

$message = '';
$messageType = '';
$sentCount = 0;
$failedCount = 0;

if (is_post()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'send_custom') {
        $phone = preg_replace('/[^0-9+]/', '', trim((string) ($_POST['phone'] ?? '')));
        $text = trim((string) ($_POST['message'] ?? ''));

        if ($phone === '' || $text === '') {
            $message = 'Phone number and message are required.';
            $messageType = 'error';
        } elseif (strlen($phone) < 10) {
            $message = 'Invalid phone number.';
            $messageType = 'error';
        } else {
            $sent = send_sms($phone, $text, ['type' => 'custom', 'admin_id' => current_user()['id']]);
            if ($sent) {
                $sentCount++;
                $message = 'SMS sent successfully to ' . $phone;
                $messageType = 'success';
            } else {
                $failedCount++;
                $message = 'Failed to send SMS to ' . $phone;
                $messageType = 'error';
            }
        }
    }

    if ($action === 'send_term_notification') {
        $termId = (int) ($_POST['term_id'] ?? 0);
        if ($termId <= 0) {
            $message = 'Please select a term.';
            $messageType = 'error';
        } else {
            require_once __DIR__ . '/approval.php';
            send_term_sms($termId, $pdo);
            $message = 'Term notification SMS sent to all parents.';
            $messageType = 'success';
        }
    }

    if ($action === 'run_cron') {
        ob_start();
        include __DIR__ . '/sms_cron.php';
        $output = ob_get_clean();
        $message = 'SMS cron executed. Check logs for details.';
        $messageType = 'success';
    }
}

$stmt = $pdo->query('SELECT id, name, academic_year, status, end_date FROM assessment_terms ORDER BY created_at DESC');
$terms = $stmt->fetchAll();

$stmt = $pdo->query('SELECT COUNT(*) as total FROM sms_notifications WHERE status = "sent"');
$totalSent = $stmt->fetchColumn();

$stmt = $pdo->query('SELECT COUNT(*) as total FROM sms_notifications WHERE status = "failed"');
$totalFailed = $stmt->fetchColumn();

$stmt = $pdo->query('SELECT COUNT(*) as total FROM sms_notifications WHERE status = "pending"');
$totalPending = $stmt->fetchColumn();

$stmt = $pdo->query('SELECT sn.*, s.name AS student_name, s.admission_no, u.full_name AS parent_name FROM sms_notifications sn JOIN students s ON s.id = sn.student_id LEFT JOIN users u ON u.id = sn.parent_user_id ORDER BY sn.created_at DESC LIMIT 50');
$recentSms = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-title">
    <h1><i class="fa-solid fa-message"></i> Nkroful Agric SHS - SMS Management</h1>
</div>

<?php if ($message !== ''): ?>
    <div class="alert alert-<?= e($messageType) ?>"><?= e($message) ?></div>
<?php endif; ?>

<div class="grid">
    <div class="card">
        <h2><i class="fa-solid fa-chart-simple"></i> SMS Statistics</h2>
        <div class="grid grid-cols-3 gap-4 mt-4">
            <div class="text-center p-4 bg-gray-50 rounded-lg">
                <p class="text-2xl font-bold text-gray-900"><?= e(number_format((int) $totalSent)) ?></p>
                <p class="text-xs text-gray-500 mt-1">Sent</p>
            </div>
            <div class="text-center p-4 bg-gray-50 rounded-lg">
                <p class="text-2xl font-bold text-gray-900"><?= e(number_format((int) $totalFailed)) ?></p>
                <p class="text-xs text-gray-500 mt-1">Failed</p>
            </div>
            <div class="text-center p-4 bg-gray-50 rounded-lg">
                <p class="text-2xl font-bold text-gray-900"><?= e(number_format((int) $totalPending)) ?></p>
                <p class="text-xs text-gray-500 mt-1">Pending</p>
            </div>
        </div>
    </div>

    <div class="card">
        <h2><i class="fa-solid fa-paper-plane"></i> Send Custom SMS</h2>
        <form method="post" class="mt-4">
            <input type="hidden" name="action" value="send_custom">
            <div class="form-grid">
                <label>
                    Phone Number
                    <input type="text" name="phone" placeholder="+233..." required>
                </label>
                <label>
                    Message
                    <textarea name="message" rows="3" placeholder="Enter your message..." required style="width: 100%; padding: 10px; border: 1px solid #e5e7eb; border-radius: 8px; font-family: inherit;"></textarea>
                </label>
            </div>
            <button type="submit" style="margin-top: 16px;">Send SMS</button>
        </form>
    </div>

    <div class="card">
        <h2><i class="fa-solid fa-bullhorn"></i> Send Term Notification</h2>
        <p class="muted">Send SMS to all parents of students with assessments in a selected term.</p>
        <form method="post" class="mt-4">
            <input type="hidden" name="action" value="send_term_notification">
            <div class="form-grid">
                <label>
                    Select Term
                    <select name="term_id" required>
                        <option value="">Select term</option>
                        <?php foreach ($terms as $term): ?>
                            <option value="<?= e($term['id']) ?>"><?= e($term['name']) ?> (<?= e($term['academic_year']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <button type="submit" style="margin-top: 16px;">Send Term SMS</button>
        </form>
    </div>

    <div class="card">
        <h2><i class="fa-solid fa-gears"></i> SMS Cron</h2>
        <p class="muted">Run the SMS cron manually to send notifications for all published terms that have ended.</p>
        <form method="post" class="mt-4">
            <input type="hidden" name="action" value="run_cron">
            <button type="submit">Run SMS Cron Now</button>
        </form>
    </div>
</div>

<div class="card" style="margin-top: 24px;">
    <h2><i class="fa-solid fa-clock-rotate-left"></i> Recent SMS Logs</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Student</th>
                    <th>Parent</th>
                    <th>Phone</th>
                    <th>Message</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($recentSms): ?>
                    <?php foreach ($recentSms as $sms): ?>
                        <tr>
                            <td><?= e(date('d/m/Y H:i', strtotime($sms['created_at']))) ?></td>
                            <td><?= e($sms['student_name']) ?><br><span class="muted"><?= e($sms['admission_no']) ?></span></td>
                            <td><?= e($sms['parent_name'] ?? '-') ?></td>
                            <td><?= e($sms['phone']) ?></td>
                            <td style="max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= e($sms['message']) ?></td>
                            <td>
                                <span class="badge <?= match($sms['status']) {
                                    'sent' => 'badge-success',
                                    'failed' => 'badge-danger',
                                    'pending' => 'badge-warning',
                                    'consumed' => 'badge-secondary',
                                    default => 'badge-secondary'
                                }; ?>">
                                    <?= e(ucfirst($sms['status'])) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="muted">No SMS records found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
