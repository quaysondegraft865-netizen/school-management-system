<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['school_id'])) {
    redirect('school_login.php');
}

$schoolId = (int) $_SESSION['school_id'];

$stmt = $pdo->prepare('SELECT * FROM schools WHERE id = :id');
$stmt->execute(['id' => $schoolId]);
$school = $stmt->fetch();

if (!$school) {
    flash('error', 'School not found.');
    redirect('school_login.php');
}

$subscription = get_school_subscription_status($schoolId);

if (is_post() && isset($_POST['activate'])) {
    $plan = strtolower(trim((string) ($_POST['plan'] ?? 'basic')));
    if (!in_array($plan, ['basic', 'premium', 'enterprise'], true)) {
        $plan = 'basic';
    }
    activate_subscription($schoolId, $plan);
    flash('success', 'Subscription activated successfully! You can now access all features.');
    redirect('dashboard.php');
}

$now = new DateTime();
$trialEnd = $subscription['trial_ends_at'] ? new DateTime($subscription['trial_ends_at']) : null;
$graceEnd = $subscription['grace_period_ends_at'] ? new DateTime($subscription['grace_period_ends_at']) : null;

$daysRemaining = null;
if ($graceEnd) {
    $daysRemaining = (int) $now->diff($graceEnd)->format('%a');
}
if ($daysRemaining < 0) {
    $daysRemaining = 0;
}

$isExpired = !$subscription['is_active'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription - Nkroful Agric SHS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f3f6fb; }
        .container { max-width: 800px; margin: 0 auto; padding: 32px; }
        .card { background: #fff; border-radius: 14px; box-shadow: 0 8px 24px rgba(15, 23, 42, .08); padding: 24px; margin-bottom: 24px; }
        .status-badge { display: inline-block; border-radius: 999px; padding: 4px 12px; font-size: 12px; font-weight: 700; text-transform: uppercase; }
        .status-trial { background: #dbeafe; color: #1e40af; }
        .status-active { background: #dcfce7; color: #166534; }
        .status-expired { background: #fee2e2; color: #991b1b; }
        .status-cancelled { background: #fef3c7; color: #92400e; }
        .price-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-top: 16px; }
        .price-card { border: 2px solid #e2e8f0; border-radius: 12px; padding: 20px; text-align: center; }
        .price-card h3 { margin: 0 0 8px 0; }
        .price-card .price { font-size: 24px; font-weight: bold; color: #2563eb; }
        .button { border: 0; border-radius: 10px; padding: 10px 16px; background: #2563eb; color: #fff; font: inherit; font-weight: 700; cursor: pointer; display: inline-block; text-decoration: none; }
        .button.success { background: #16a34a; }
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 16px; }
        .alert-success { background: #dcfce7; color: #166534; }
        .alert-error { background: #fee2e2; color: #991b1b; }
        .alert-warning { background: #fef3c7; color: #92400e; }
        .muted { color: #64748b; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1><i class="fa-solid fa-credit-card"></i> Subscription Management</h1>
            <p class="muted" style="margin-top: 8px;">Manage your school subscription and billing.</p>

            <?php if ($subscription['status'] === 'trial'): ?>
                <span class="status-badge status-trial"><i class="fa-solid fa-clock"></i> Trial Period</span>
            <?php elseif ($subscription['status'] === 'active'): ?>
                <span class="status-badge status-active"><i class="fa-solid fa-check-circle"></i> Active</span>
            <?php elseif ($subscription['status'] === 'expired'): ?>
                <span class="status-badge status-expired"><i class="fa-solid fa-times-circle"></i> Expired</span>
            <?php else: ?>
                <span class="status-badge status-cancelled"><i class="fa-solid fa-ban"></i> Cancelled</span>
            <?php endif; ?>
        </div>

        <?php if ($isExpired): ?>
            <div class="alert alert-error">
                <strong><i class="fa-solid fa-triangle-exclamation"></i> Access Restricted</strong><br>
                Your trial or grace period has ended. Please subscribe to continue using the system.
            </div>
        <?php elseif ($daysRemaining !== null && $daysRemaining <= 3): ?>
            <div class="alert alert-warning">
                <strong><i class="fa-solid fa-hourglass-half"></i> Your trial ends in <?= e($daysRemaining) ?> day(s)</strong><br>
                Grace period ends on <?= $graceEnd ? e($graceEnd->format('d M Y')) : '-' ?>. Subscribe now to avoid interruption.
            </div>
        <?php else: ?>
            <div class="alert alert-success">
                <strong><i class="fa-solid fa-check"></i> System Access Active</strong><br>
                <?php if ($subscription['status'] === 'trial'): ?>
                    You are on a free trial. <?= $trialEnd ? ('Trial ends on ' . e($trialEnd->format('d M Y')) . '.') : '' ?>
                    Grace period ends on <?= $graceEnd ? e($graceEnd->format('d M Y')) : '-' ?>.
                <?php else: ?>
                    Your subscription is active. Next billing date: <?= $graceEnd ? e($graceEnd->format('d M Y')) : '-' ?>.
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <h2><i class="fa-solid fa-list-check"></i> Current Plan</h2>
            <table style="width: 100%;">
                <tr><th>Plan</th><td><?= e(ucfirst($school['subscription_plan'])) ?></td></tr>
                <tr><th>Status</th><td style="text-transform: capitalize;"><?= e($subscription['status']) ?></td></tr>
                <?php if ($subscription['trial_started_at']): ?>
                    <tr><th>Trial Started</th><td><?= e((new DateTime($subscription['trial_started_at']))->format('d M Y H:i')) ?></td></tr>
                <?php endif; ?>
                <?php if ($subscription['trial_ends_at']): ?>
                    <tr><th>Trial Ends</th><td><?= e((new DateTime($subscription['trial_ends_at']))->format('d M Y H:i')) ?></td></tr>
                <?php endif; ?>
                <?php if ($subscription['grace_period_ends_at']): ?>
                    <tr><th>Grace Period Ends</th><td><?= e((new DateTime($subscription['grace_period_ends_at']))->format('d M Y H:i')) ?></td></tr>
                <?php endif; ?>
            </table>
        </div>

        <div class="card">
            <h2><i class="fa-solid fa-tags"></i> Choose a Plan</h2>
            <p class="muted">Select a plan to activate your subscription. Payment is simulated for demo purposes.</p>

            <form method="post">
                <div class="price-grid">
                    <div class="price-card">
                        <h3>Basic</h3>
                        <div class="price">GHS 199<span style="font-size:14px;">/mo</span></div>
                        <p class="muted" style="font-size: 12px;">Up to 200 students</p>
                        <label style="display: flex; align-items: center; gap: 8px; font-weight: 400;">
                            <input type="radio" name="plan" value="basic" checked> Select
                        </label>
                    </div>
                    <div class="price-card">
                        <h3>Premium</h3>
                        <div class="price">GHS 399<span style="font-size:14px;">/mo</span></div>
                        <p class="muted" style="font-size: 12px;">Up to 500 students</p>
                        <label style="display: flex; align-items: center; gap: 8px; font-weight: 400;">
                            <input type="radio" name="plan" value="premium"> Select
                        </label>
                    </div>
                    <div class="price-card">
                        <h3>Enterprise</h3>
                        <div class="price">GHS 799<span style="font-size:14px;">/mo</span></div>
                        <p class="muted" style="font-size: 12px;">Unlimited students</p>
                        <label style="display: flex; align-items: center; gap: 8px; font-weight: 400;">
                            <input type="radio" name="plan" value="enterprise"> Select
                        </label>
                    </div>
                </div>
                <div style="margin-top: 24px;">
                    <button type="submit" name="activate" value="1" class="button success"><i class="fa-solid fa-lock-open"></i> Activate Subscription</button>
                </div>
            </form>
        </div>

        <div class="card">
            <p class="muted" style="font-size: 12px;">
                <i class="fa-solid fa-circle-info"></i> 
                Free trial lasts 7 days with a 2-day grace period. After trial expires, payment is required to continue using the system.
                Contact support for payment gateway integration.
            </p>
        </div>
    </div>
</body>
</html>
