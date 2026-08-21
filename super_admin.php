<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['super_admin']);
require_once __DIR__ . '/includes/header.php';

$user = current_user();
$fullName = $user['full_name'] ?? 'Super Admin';
$initials = strtoupper(substr($fullName, 0, 2));

$stats = [
    'Total Schools' => 0,
    'Active Schools' => 0,
    'Expired Schools' => 0,
    'Total Students' => 0,
    'Total Teachers' => 0,
    'Total Users' => 0,
];

$stats['Total Schools'] = (int) $pdo->query('SELECT COUNT(*) FROM schools')->fetchColumn();
$stats['Active Schools'] = (int) $pdo->query('SELECT COUNT(*) FROM schools WHERE status = "active"')->fetchColumn();
$stats['Expired Schools'] = (int) $pdo->query('SELECT COUNT(*) FROM schools WHERE subscription_status = "expired" OR subscription_status = "cancelled"')->fetchColumn();
$stats['Total Students'] = (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$stats['Total Teachers'] = (int) $pdo->query('SELECT COUNT(*) FROM teachers')->fetchColumn();
$stats['Total Users'] = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

$revenue = [
    'total' => 0,
    'month' => 0,
];

$revenueRows = $pdo->query('SELECT subscription_plan, subscription_status FROM schools')->fetchAll();
foreach ($revenueRows as $row) {
    $plan = strtolower($row['subscription_plan'] ?? 'free');
    $status = strtolower($row['subscription_status'] ?? '');
    if ($status === 'active') {
        $amount = match ($plan) {
            'premium' => 399,
            'enterprise' => 799,
            default => 199,
        };
        $revenue['total'] += $amount;
        $revenue['month'] += $amount;
    }
}

$stmt = $pdo->query('SELECT id, school_code, name, address, email, phone, status, subscription_plan, subscription_status, trial_ends_at, grace_period_ends_at, created_at FROM schools ORDER BY created_at DESC');
$schools = $stmt->fetchAll();

$action = $_GET['action'] ?? '';
$message = '';
$messageType = '';

if ($action === 'activate' && isset($_GET['id'])) {
    $schoolId = (int) $_GET['id'];
    $plan = strtolower(trim((string) ($_GET['plan'] ?? 'basic')));
    if (!in_array($plan, ['basic', 'premium', 'enterprise'], true)) {
        $plan = 'basic';
    }
    activate_subscription($schoolId, $plan);
    $message = 'Subscription activated successfully.';
    $messageType = 'success';
}

if ($action === 'suspend' && isset($_GET['id'])) {
    $schoolId = (int) $_GET['id'];
    $stmt = $pdo->prepare('UPDATE schools SET status = "suspended" WHERE id = :id');
    $stmt->execute(['id' => $schoolId]);
    $message = 'School suspended.';
    $messageType = 'warning';
}

if ($action === 'activate_school' && isset($_GET['id'])) {
    $schoolId = (int) $_GET['id'];
    $stmt = $pdo->prepare('UPDATE schools SET status = "active" WHERE id = :id');
    $stmt->execute(['id' => $schoolId]);
    $message = 'School activated.';
    $messageType = 'success';
}

if ($action === 'delete' && isset($_GET['id'])) {
    $schoolId = (int) $_GET['id'];
    $stmt = $pdo->prepare('DELETE FROM schools WHERE id = :id');
    $stmt->execute(['id' => $schoolId]);
    $message = 'School deleted permanently.';
    $messageType = 'success';
}
?>
<div class="page-title">
    <h1><i class="fa-solid fa-user-shield"></i> Super Admin Dashboard</h1>
    <div class="actions">
        <a href="find_school.php" class="button secondary" target="_blank"><i class="fa-solid fa-magnifying-glass"></i> Find School</a>
        <a href="register_school.php" class="button"><i class="fa-solid fa-plus"></i> Register School</a>
    </div>
</div>

<?php if ($message !== ''): ?>
    <div class="alert alert-<?= e($messageType) ?>"><?= e($message) ?></div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 24px;">
    <div class="card" style="margin: 0; text-align: center;">
        <p style="margin: 0; font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Total Schools</p>
        <p style="margin: 8px 0 0 0; font-size: 32px; font-weight: 700; color: #2563eb;"><?= e($stats['Total Schools']) ?></p>
    </div>
    <div class="card" style="margin: 0; text-align: center;">
        <p style="margin: 0; font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Active Schools</p>
        <p style="margin: 8px 0 0 0; font-size: 32px; font-weight: 700; color: #16a34a;"><?= e($stats['Active Schools']) ?></p>
    </div>
    <div class="card" style="margin: 0; text-align: center;">
        <p style="margin: 0; font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Expired Schools</p>
        <p style="margin: 8px 0 0 0; font-size: 32px; font-weight: 700; color: #dc2626;"><?= e($stats['Expired Schools']) ?></p>
    </div>
    <div class="card" style="margin: 0; text-align: center;">
        <p style="margin: 0; font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Total Students</p>
        <p style="margin: 8px 0 0 0; font-size: 32px; font-weight: 700; color: #2563eb;"><?= e($stats['Total Students']) ?></p>
    </div>
    <div class="card" style="margin: 0; text-align: center;">
        <p style="margin: 0; font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Total Teachers</p>
        <p style="margin: 8px 0 0 0; font-size: 32px; font-weight: 700; color: #2563eb;"><?= e($stats['Total Teachers']) ?></p>
    </div>
    <div class="card" style="margin: 0; text-align: center;">
        <p style="margin: 0; font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Revenue (Est.)</p>
        <p style="margin: 8px 0 0 0; font-size: 32px; font-weight: 700; color: #16a34a;">GH₵ <?= e(number_format($revenue['total'], 0)) ?></p>
        <p style="margin: 4px 0 0 0; font-size: 12px; color: #64748b;">This month: GH₵ <?= e(number_format($revenue['month'], 0)) ?></p>
    </div>
</div>

<div class="card">
    <h2><i class="fa-solid fa-building-columns"></i> All Schools</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>School Name</th>
                    <th>Contact</th>
                    <th>Status</th>
                    <th>Plan</th>
                    <th>Subscription</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($schools)): ?>
                    <tr><td colspan="7" class="muted">No schools registered yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($schools as $school): 
                        $subscriptionBadge = match ($school['subscription_status']) {
                            'active' => 'badge-success',
                            'trial' => 'badge-info',
                            'expired' => 'badge-danger',
                            'cancelled' => 'badge-warning',
                            default => 'badge-info',
                        };
                    ?>
                        <tr>
                            <td><span class="badge"><?= e($school['school_code']) ?></span></td>
                            <td>
                                <strong><?= e($school['name']) ?></strong>
                                <?php if ($school['address']): ?>
                                    <br><small class="muted"><?= e($school['address']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($school['email']): ?>
                                    <div><i class="fa-solid fa-envelope muted"></i> <?= e($school['email']) ?></div>
                                <?php endif; ?>
                                <?php if ($school['phone']): ?>
                                    <div><i class="fa-solid fa-phone muted"></i> <?= e($school['phone']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge badge-<?= $school['status'] === 'active' ? 'success' : ($school['status'] === 'suspended' ? 'danger' : 'warning') ?>"><?= e(ucfirst($school['status'])) ?></span></td>
                            <td><span class="badge badge-info"><?= e(ucfirst($school['subscription_plan'] ?? 'free')) ?></span></td>
                            <td><span class="badge <?= $subscriptionBadge ?>"><?= e(ucfirst($school['subscription_status'] ?? 'trial')) ?></span></td>
                            <td>
                                <div class="actions">
                                    <a href="?action=activate&id=<?= e($school['id']) ?>&plan=basic" class="button success" style="padding: 4px 10px; font-size: 0.78rem;" onclick="return confirm('Activate subscription for this school?');"><i class="fa-solid fa-check"></i> Activate</a>
                                    <?php if ($school['status'] === 'active'): ?>
                                        <a href="?action=suspend&id=<?= e($school['id']) ?>" class="button warning" style="padding: 4px 10px; font-size: 0.78rem;" onclick="return confirm('Suspend this school?');"><i class="fa-solid fa-pause"></i></a>
                                    <?php else: ?>
                                        <a href="?action=activate_school&id=<?= e($school['id']) ?>" class="button success" style="padding: 4px 10px; font-size: 0.78rem;" onclick="return confirm('Activate this school?');"><i class="fa-solid fa-play"></i></a>
                                    <?php endif; ?>
                                    <a href="view_school.php?id=<?= e($school['id']) ?>" class="button secondary" style="padding: 4px 10px; font-size: 0.78rem;"><i class="fa-solid fa-eye"></i></a>
                                    <a href="?action=delete&id=<?= e($school['id']) ?>" class="button danger" style="padding: 4px 10px; font-size: 0.78rem;" onclick="return confirm('Permanently delete this school and all its data? This cannot be undone.');"><i class="fa-solid fa-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
