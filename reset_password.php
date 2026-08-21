<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

$token = trim((string) ($_GET['token'] ?? ''));
$error = '';
$success = '';

if ($token === '') {
    $error = 'No reset token was provided. Please use the forgot password form to request a reset link.';
} else {
    $reset = validate_reset_token($token);

    if (!$reset) {
        $error = 'This reset link is invalid or has expired. Please request a new one.';
    } elseif (is_post()) {
        $password = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if ($password === '' || $confirmPassword === '') {
            $error = 'Please fill in both password fields.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $userType = $reset['user_type'];
            $userId = $reset['user_id'];

            if ($userType === 'student') {
                $stmt = $pdo->prepare('UPDATE students SET password_hash = :password_hash WHERE id = :id');
                $stmt->execute(['password_hash' => $passwordHash, 'id' => $userId]);
            } elseif ($userType === 'school') {
                $stmt = $pdo->prepare('UPDATE schools SET password_hash = :password_hash WHERE id = :id');
                $stmt->execute(['password_hash' => $passwordHash, 'id' => $userId]);
            } elseif ($userType === 'teacher') {
                $stmt = $pdo->prepare('UPDATE users SET password_hash = :password_hash WHERE teacher_id = :teacher_id LIMIT 1');
                $stmt->execute(['password_hash' => $passwordHash, 'teacher_id' => $userId]);
            } else {
                $stmt = $pdo->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
                $stmt->execute(['password_hash' => $passwordHash, 'id' => $userId]);
            }

            consume_reset_token($token);
            $success = 'Password reset successful! You can now login with your new password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" color="#172033">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" href="assets/icon.svg">
    <title>Nkroful Agric SHS - Reset Password</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('sw.js').catch(function () {});
            });
        }

        document.addEventListener('DOMContentLoaded', function () {
            const btn = document.getElementById('portalMenuBtn');
            const menu = document.getElementById('portalMenu');
            if (!btn || !menu) return;

            btn.addEventListener('click', function (event) {
                event.stopPropagation();
                menu.classList.toggle('open');
            });

            document.addEventListener('click', function () {
                menu.classList.remove('open');
            });

            menu.addEventListener('click', function (event) {
                event.stopPropagation();
            });
        });
    </script>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 50%, #2563eb 100%);
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image: url('assets/IMG_20250923_103745_249.jpg');
            background-size: cover;
            background-position: center;
            opacity: 0.1;
            pointer-events: none;
        }

        .login-wrapper {
            width: 100%;
            max-width: 1100px;
            display: grid;
            grid-template-columns: 1fr;
            gap: 40px;
            align-items: center;
        }

        @media (min-width: 768px) {
            .login-wrapper {
                grid-template-columns: 1fr 420px;
            }
        }

        .brand-section {
            color: white;
            display: none;
        }

        @media (min-width: 768px) {
            .brand-section {
                display: block;
            }
        }

        .brand-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 56px;
            height: 56px;
            background: transparent;
            border: none;
            border-radius: 16px;
            margin-bottom: 24px;
            backdrop-filter: blur(10px);
        }

        .brand-title {
            font-size: 3rem;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 16px;
        }

        .brand-subtitle {
            font-size: 1.1rem;
            color: #bfdbfe;
            line-height: 1.6;
            margin-bottom: 32px;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.97);
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            width: 100%;
            max-width: 420px;
            margin: 0 auto;
        }

        .card-header {
            margin-bottom: 32px;
        }

        .card-header .icon-wrap {
            display: none;
            align-items: center;
            justify-content: center;
            width: 56px;
            height: 56px;
            background: #2563eb;
            border-radius: 16px;
            margin-bottom: 20px;
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.3);
        }

        @media (max-width: 767px) {
            .card-header .icon-wrap {
                display: inline-flex;
            }
        }

        .card-header h1 {
            font-size: 1.875rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 8px;
        }

        .card-header p {
            font-size: 0.875rem;
            color: #6b7280;
        }

        .alert {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 14px 16px;
            border-radius: 12px;
            margin-bottom: 24px;
            font-size: 0.875rem;
        }

        .alert-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
        }

        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }

        .alert i {
            margin-top: 2px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }

        .input-wrap {
            position: relative;
        }

        .input-wrap i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 14px;
        }

        .input-wrap input {
            width: 100%;
            padding: 14px 16px 14px 44px;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            font-size: 0.95rem;
            color: #111827;
            outline: none;
            transition: all 0.2s ease;
            background: #f9fafb;
        }

        .input-wrap input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
            background: white;
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 8px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.2);
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.3);
        }

        .portal-section {
            margin-top: 24px;
            padding-top: 24px;
            border-top: 1px solid #e5e7eb;
        }

        .portal-section p {
            text-align: center;
            font-size: 0.75rem;
            color: #9ca3af;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 12px;
            font-weight: 600;
        }

        .portal-dropdown {
            position: relative;
        }

        .portal-btn {
            width: 100%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 16px;
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .portal-btn:hover {
            background: #e5e7eb;
        }

        .portal-menu {
            display: none;
            position: absolute;
            left: 0;
            right: 0;
            top: calc(100% + 8px);
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            z-index: 50;
            animation: dropIn 0.2s ease-out;
        }

        .portal-menu.open {
            display: block;
        }

        @keyframes dropIn {
            from {
                opacity: 0;
                transform: translateY(-8px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .portal-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            font-size: 0.875rem;
            color: #374151;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .portal-item:hover {
            background: #f3f4f6;
        }

        .portal-item i {
            width: 20px;
            text-align: center;
            font-size: 14px;
        }

        .portal-divider {
            height: 1px;
            background: #e5e7eb;
            margin: 4px 0;
        }

        .footer-text {
            margin-top: 24px;
            text-align: center;
            font-size: 0.75rem;
            color: #9ca3af;
        }
    </style>
</head>
<body>

    <div class="login-wrapper">
        <div class="brand-section">
            <div class="brand-icon">
                <img src="assets/logo.jpg" alt="Nkroful Agric SHS" style="height: 48px; width: auto; border-radius: 12px;">
            </div>
            <h1 class="brand-title">Reset Password</h1>
            <p class="brand-subtitle">Create a new password for your account. Make sure it is strong and secure.</p>
        </div>

        <div class="login-card">
            <div class="card-header">
                <div class="icon-wrap">
                    <i class="fa-solid fa-lock text-3xl text-white"></i>
                </div>
                <h1>Reset Password</h1>
                <p>Enter your new password below</p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <p><?= e($error) ?></p>
                    <?php if (str_contains($error, 'reset token') || str_contains($error, 'forgot password')): ?>
                        <p style="margin-top: 8px;"><a href="forgot_password.php" style="color: #2563eb; text-decoration: underline;">Go to Forgot Password</a></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($success !== ''): ?>
                <div class="alert alert-success">
                    <i class="fa-solid fa-circle-check"></i>
                    <p><?= e($success) ?></p>
                </div>
            <?php endif; ?>

            <?php if (!$success): ?>
                <form method="post">
                    <div class="form-group">
                        <label for="password">New Password</label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" id="password" name="password" required placeholder="Enter new password">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" id="confirm_password" name="confirm_password" required placeholder="Confirm new password">
                        </div>
                    </div>

                    <button type="submit" class="btn-login">Reset Password</button>
                </form>
            <?php endif; ?>

            <div class="portal-section">
                <p>More Portals</p>
                <div class="portal-dropdown">
                    <button type="button" id="portalMenuBtn" class="portal-btn">
                        <i class="fa-solid fa-grid-2 text-gray-400"></i>
                        More Portals
                        <i class="fa-solid fa-chevron-down text-gray-400 text-[10px]"></i>
                    </button>
                    <div id="portalMenu" class="portal-menu">
                        <a href="admin_login.php" class="portal-item">
                            <i class="fa-solid fa-user-shield text-blue-600"></i> Admin Login
                        </a>
                        <a href="superadmin_login.php" class="portal-item">
                            <i class="fa-solid fa-user-lock text-red-600"></i> Super Admin Login
                        </a>
                        <a href="school_login.php" class="portal-item">
                            <i class="fa-solid fa-school text-blue-600"></i> School Portal
                        </a>
                        <a href="teacher_login.php" class="portal-item">
                            <i class="fa-solid fa-chalkboard-user text-emerald-600"></i> Teacher Login
                        </a>
                        <a href="student_login.php" class="portal-item">
                            <i class="fa-solid fa-user-graduate text-blue-600"></i> Student Login
                        </a>
                        <a href="parent_login.php" class="portal-item">
                            <i class="fa-solid fa-user-group text-violet-600"></i> Parent Login
                        </a>
                        <div class="portal-divider"></div>
                        <a href="register.php" class="portal-item">
                            <i class="fa-solid fa-user-plus text-violet-600"></i> Parent Sign Up
                        </a>
                    </div>
                </div>
            </div>

            <div class="footer-text">
                &copy; <?= date('Y') ?> Nkroful Agriculture Senior High School. All rights reserved.
            </div>
        </div>
    </div>

</body>
</html>
