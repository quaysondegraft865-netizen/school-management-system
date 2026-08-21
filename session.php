<?php

$config = require __DIR__ . '/../config.php';

session_start();

function redirect(string $url): void
{
    header("Location: {$url}");
    exit;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function require_login(): void
{
    if (empty($_SESSION['user_id']) && empty($_SESSION['school_id'])) {
        redirect('login.php');
    }
}

function current_user(): array
{
    global $pdo;

    if (!empty($_SESSION['user']['id'] ?? null) && !isset($_SESSION['user']['passport_picture'])) {
        try {
            $stmt = $pdo->prepare('SELECT passport_picture FROM users WHERE id = :id');
            $stmt->execute(['id' => (int) $_SESSION['user']['id']]);
            $row = $stmt->fetch();
            if ($row) {
                $_SESSION['user']['passport_picture'] = $row['passport_picture'] ?? null;
            }
        } catch (Throwable $e) {
            $_SESSION['user']['passport_picture'] = null;
        }
    }

    return $_SESSION['user'] ?? [];
}

function require_role(array|string $role): void
{
    if (empty($_SESSION['user_id']) && empty($_SESSION['school_id'])) {
        flash('error', 'Please log in first.');
        redirect('login.php');
    }

    $user = current_user();
    $roles = is_array($role) ? $role : [$role];
    if (!in_array(($user['role'] ?? ''), $roles, true)) {
        flash('error', 'Access denied.');
        redirect('dashboard.php');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function generate_reset_token(int $userId, string $userType = 'user'): string
{
    global $pdo;
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', time() + 3600);

    try {
        $stmt = $pdo->prepare('INSERT INTO password_resets (user_type, user_id, token, expires_at) VALUES (:user_type, :user_id, :token, :expires_at)');
        $stmt->execute([
            'user_type' => $userType,
            'user_id' => $userId,
            'token' => $token,
            'expires_at' => $expires,
        ]);
    } catch (PDOException $e) {
        $stmt = $pdo->prepare('INSERT INTO password_resets (user_id, token, expires_at) VALUES (:user_id, :token, :expires_at)');
        $stmt->execute([
            'user_id' => $userId,
            'token' => $token,
            'expires_at' => $expires,
        ]);
    }

    return $token;
}

function validate_reset_token(string $token): ?array
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT id, user_type, user_id, expires_at, used FROM password_resets WHERE token = :token LIMIT 1');
    $stmt->execute(['token' => $token]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    if ((int) $row['used'] === 1 || strtotime($row['expires_at']) < time()) {
        return null;
    }
    return ['user_type' => $row['user_type'] ?? 'user', 'user_id' => (int) $row['user_id']];
}

function consume_reset_token(string $token): bool
{
    global $pdo;
    $stmt = $pdo->prepare('UPDATE password_resets SET used = 1 WHERE token = :token AND used = 0');
    $stmt->execute(['token' => $token]);
    return $stmt->rowCount() > 0;
}

function send_mail(string $to, string $subject, string $body): bool
{
    $headers = [];
    if (!empty($config['mail_from'])) {
        $headers[] = 'From: ' . $config['mail_from'];
    }
    $headers[] = 'Content-Type: text/html; charset=UTF-8';

    return mail($to, $subject, $body, implode("\r\n", $headers));
}

function render_flashes(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }

    foreach ($_SESSION['flash'] as $item) {
        printf(
            '<div class="alert alert-%s">%s</div>',
            e($item['type']),
            e($item['message'])
        );
    }

    $_SESSION['flash'] = [];
}

function get_school_subscription_status(int $schoolId): array
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT subscription_status, trial_started_at, trial_ends_at, grace_period_ends_at, subscription_cancelled_at FROM schools WHERE id = :id');
    $stmt->execute(['id' => $schoolId]);
    $row = $stmt->fetch();
    if (!$row) {
        return ['status' => 'unknown', 'is_active' => false];
    }

    $now = new DateTime();
    $trialStart = $row['trial_started_at'] ? new DateTime($row['trial_started_at']) : null;
    $trialEnd = $row['trial_ends_at'] ? new DateTime($row['trial_ends_at']) : null;
    $graceEnd = $row['grace_period_ends_at'] ? new DateTime($row['grace_period_ends_at']) : null;
    $cancelledAt = $row['subscription_cancelled_at'] ? new DateTime($row['subscription_cancelled_at']) : null;

    $status = $row['subscription_status'];
    $isActive = true;

    if ($status === 'trial') {
        $isActive = $now < $graceEnd;
    } elseif ($status === 'active') {
        $isActive = !$cancelledAt || $now < $graceEnd;
    } elseif (in_array($status, ['expired', 'cancelled'], true)) {
        $isActive = false;
    }

    return [
        'status' => $status,
        'is_active' => $isActive,
        'trial_started_at' => $row['trial_started_at'],
        'trial_ends_at' => $row['trial_ends_at'],
        'grace_period_ends_at' => $row['grace_period_ends_at'],
    ];
}

function require_active_subscription(): void
{
    $user = current_user();
    if (isset($user['role']) && $user['role'] === 'super_admin') {
        return;
    }

    if (empty($_SESSION['school_id'])) {
        return;
    }

    $status = get_school_subscription_status((int) $_SESSION['school_id']);
    if (!$status['is_active']) {
        flash('error', 'Your trial has expired. Please subscribe to continue using the system.');
        redirect('subscription.php');
    }
}

function start_trial_for_school(int $schoolId, int $days = 7): void
{
    global $pdo;
    $now = new DateTime();
    $trialEnd = (clone $now)->modify("+{$days} days");
    $graceEnd = (clone $trialEnd)->modify('+2 days');
    $stmt = $pdo->prepare('UPDATE schools SET subscription_status = "trial", trial_started_at = :trial_started_at, trial_ends_at = :trial_ends_at, grace_period_ends_at = :grace_period_ends_at, subscription_cancelled_at = NULL WHERE id = :id');
    $stmt->execute(['trial_started_at' => $now->format('Y-m-d H:i:s'), 'trial_ends_at' => $trialEnd->format('Y-m-d H:i:s'), 'grace_period_ends_at' => $graceEnd->format('Y-m-d H:i:s'), 'id' => $schoolId]);
}

function activate_subscription(int $schoolId, string $plan = 'basic'): void
{
    global $pdo;
    $now = date('Y-m-d H:i:s');
    $graceEnd = date('Y-m-d H:i:s', strtotime('+32 days'));
    $stmt = $pdo->prepare('UPDATE schools SET subscription_status = "active", subscription_plan = :plan, trial_started_at = :trial_start, trial_ends_at = :trial_end, grace_period_ends_at = :grace_end, subscription_cancelled_at = NULL WHERE id = :id');
    $stmt->execute(['plan' => $plan, 'trial_start' => $now, 'trial_end' => $now, 'grace_end' => $graceEnd, 'id' => $schoolId]);
}

function get_school_by_id(int $schoolId): ?array
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT id, name FROM schools WHERE id = :id');
    $stmt->execute(['id' => $schoolId]);
    return $stmt->fetch() ?: null;
}

