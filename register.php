<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

$error = '';
$success = '';

if (is_post()) {
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $username = trim((string) ($_POST['username'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    $admissionNo = trim((string) ($_POST['admission_no'] ?? ''));
    $linkCode = trim((string) ($_POST['link_code'] ?? ''));

    if ($fullName === '' || $username === '' || $password === '') {
        $error = 'Full name, username, and password are required.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = :username');
        $stmt->execute(['username' => $username]);
        if ($stmt->fetch()) {
            $error = 'That username is already taken.';
        } else {
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, full_name, role) VALUES (:username, :password_hash, :full_name, :role)');
                $stmt->execute([
                    'username' => $username,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'full_name' => $fullName,
                    'role' => 'parent',
                ]);
                $parentId = (int) $pdo->lastInsertId();

                $linkedStudent = null;
                if ($admissionNo !== '' || $linkCode !== '') {
                    if ($admissionNo === '' || $linkCode === '') {
                        throw new Exception('Provide both admission number and link code to connect a child.');
                    }
                    $stmt = $pdo->prepare('SELECT id, name FROM students WHERE admission_no = :admission_no AND link_code = :link_code AND (link_code_expires_at IS NULL OR link_code_expires_at > NOW())');
                    $stmt->execute(['admission_no' => $admissionNo, 'link_code' => $linkCode]);
                    $linkedStudent = $stmt->fetch();
                    if (!$linkedStudent) {
                        throw new Exception('That admission number and link code do not match, or the code has expired.');
                    }
                    $stmt = $pdo->prepare('INSERT IGNORE INTO student_guardians (student_id, guardian_user_id, relationship) VALUES (:student_id, :guardian_user_id, :relationship)');
                    $stmt->execute(['student_id' => $linkedStudent['id'], 'guardian_user_id' => $parentId, 'relationship' => 'parent']);
                    $stmt = $pdo->prepare('UPDATE students SET guardian_id = :guardian_id WHERE id = :id AND guardian_id IS NULL');
                    $stmt->execute(['guardian_id' => $parentId, 'id' => $linkedStudent['id']]);
                    $pdo->prepare('UPDATE students SET link_code = NULL, link_code_expires_at = NULL WHERE id = :id')
                        ->execute(['id' => $linkedStudent['id']]);
                }

                $pdo->commit();

                $_SESSION['user_id'] = $parentId;
                $_SESSION['user'] = [
                    'id' => $parentId,
                    'username' => $username,
                    'full_name' => $fullName,
                    'role' => 'parent',
                ];

                flash('success', $linkedStudent ? 'Welcome! Your child has been linked to your account.' : 'Welcome! You can now link your children from the parent portal.');
                redirect('parent_portal.php');
            } catch (Throwable $e) {
                $pdo->rollBack();
                $error = $e->getMessage();
            }
        }
    }
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#172033">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" href="assets/icon.svg">
    <title>Parent Registration - Nkroful Agric SHS</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('sw.js').catch(function () {});
            });
        }
    </script>
    <style>
        body { display: flex; align-items: center; justify-content: center; padding: 32px; }
        .auth-wrap { width: 100%; max-width: 460px; }
        .auth-wrap .card { padding: 32px; }
        .auth-logo { text-align: center; margin-bottom: 20px; font-size: 22px; font-weight: 700; color: #172033; }
        .auth-logo i { color: #16a34a; margin-right: 8px; }
        .form-section { margin-top: 20px; padding-top: 20px; border-top: 1px solid #e2e8f0; }
        .form-section h3 { margin: 0 0 4px; font-size: 15px; }
        .form-section p.muted { margin: 0 0 12px; }
    </style>
</head>
<body>
<div class="auth-wrap">
     <div class="auth-logo"><i class="fa-solid fa-user-group"></i> Nkroful Agric SHS</div>
    <div class="card">
        <h2 style="margin-top: 0;">Parent Registration</h2>
        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post">
            <label>Full Name
                <input type="text" name="full_name" value="<?= e($_POST['full_name'] ?? '') ?>" required>
            </label>
            <label>Username
                <input type="text" name="username" value="<?= e($_POST['username'] ?? '') ?>" required>
            </label>
            <label>Email (optional)
                <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>">
            </label>
            <label>Phone (optional)
                <input type="text" name="phone" value="<?= e($_POST['phone'] ?? '') ?>">
            </label>
            <label>Password
                <input type="password" name="password" required>
            </label>
            <label>Confirm Password
                <input type="password" name="confirm_password" required>
            </label>

            <div class="form-section">
                <h3><i class="fa-solid fa-link"></i> Link a Child (optional)</h3>
                <p class="muted">Enter the admission number and link code from your child's school to connect them now.</p>
                <label>Admission Number
                    <input type="text" name="admission_no" value="<?= e($_POST['admission_no'] ?? '') ?>">
                </label>
                <label>Link Code
                    <input type="text" name="link_code" value="<?= e($_POST['link_code'] ?? '') ?>">
                </label>
            </div>

            <button type="submit" style="margin-top: 16px; width: 100%;">Create Account</button>
        </form>
        <p class="muted" style="text-align: center; margin-top: 16px;">
            Already have an account? <a href="login.php" style="color: #2563eb;">Sign in</a>
        </p>
    </div>
</div>
</body>
</html>
