<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/sms.php';

$message = '';
$messageType = '';

if (is_post()) {
    $identifier = trim((string) ($_POST['identifier'] ?? ''));
    $type = trim((string) ($_POST['type'] ?? 'user'));

    if ($identifier === '') {
        $message = 'Please enter your username, admission number, teacher code, or school code.';
        $messageType = 'error';
    } else {
        $token = null;
        $userId = null;
        $phone = null;
        $name = '';

        if ($type === 'student') {
            $stmt = $pdo->prepare('SELECT id, name, guardian_phone FROM students WHERE admission_no = :identifier AND status = "active" LIMIT 1');
            $stmt->execute(['identifier' => $identifier]);
            $student = $stmt->fetch();

            if ($student) {
                $userId = (int) $student['id'];
                $name = $student['name'];
                $phone = preg_replace('/[^0-9+]/', '', $student['guardian_phone'] ?? '');

                if (empty($phone)) {
                    $stmt2 = $pdo->prepare('SELECT guardian_user_id FROM student_guardians WHERE student_id = :id LIMIT 1');
                    $stmt2->execute(['id' => $userId]);
                    $pivot = $stmt2->fetch();

                    if ($pivot) {
                        $parentUserId = (int) $pivot['guardian_user_id'];
                        $stmt3 = $pdo->prepare('SELECT full_name FROM users WHERE id = :id');
                        $stmt3->execute(['id' => $parentUserId]);
                        $parent = $stmt3->fetch();
                        $name = $parent['full_name'] ?? $name;
                    }
                }

                $token = generate_reset_token($userId, 'student');
            }
        } elseif ($type === 'teacher') {
            $stmt = $pdo->prepare('SELECT t.id, t.name, u.id AS user_id FROM teachers t JOIN users u ON u.teacher_id = t.id WHERE t.teacher_code = :identifier LIMIT 1');
            $stmt->execute(['identifier' => $identifier]);
            $teacher = $stmt->fetch();

            if ($teacher) {
                $userId = (int) $teacher['user_id'];
                $name = $teacher['name'];
                $token = generate_reset_token($userId, 'user');
            }
        } elseif ($type === 'school') {
            $stmt = $pdo->prepare('SELECT id, name, phone FROM schools WHERE school_code = :identifier OR code = :identifier LIMIT 1');
            $stmt->execute(['identifier' => $identifier]);
            $school = $stmt->fetch();

            if ($school) {
                $userId = (int) $school['id'];
                $name = $school['name'];
                $phone = preg_replace('/[^0-9+]/', '', $school['phone'] ?? '');
                $token = generate_reset_token($userId, 'school');
            }
        } else {
            $stmt = $pdo->prepare('SELECT id, full_name FROM users WHERE username = :identifier LIMIT 1');
            $stmt->execute(['identifier' => $identifier]);
            $user = $stmt->fetch();

            if ($user) {
                $userId = (int) $user['id'];
                $name = $user['full_name'];
                $phone = '';
                $token = generate_reset_token($userId, 'user');
            }
        }

        if ($token && $userId > 0) {
            $appUrl = rtrim($config['app_url'], '/');
            $resetUrl = $appUrl . '/reset_password.php?token=' . $token;

            $smsText = "Dear " . $name . ", your password reset link is: " . $resetUrl . " This link expires in 1 hour.";

            if ($phone && strlen($phone) >= 10) {
                send_sms($phone, $smsText, ['type' => $type, 'user_id' => $userId]);
                $message = 'If the account exists, a password reset link has been sent to the registered phone number.';
                $messageType = 'success';
            } else {
                $message = 'No phone number is linked to this account. Please contact the school office for assistance.';
                $messageType = 'error';
            }
        } else {
            $message = 'If the account exists, a password reset link has been sent to the registered phone number.';
            $messageType = 'success';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#172033">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" href="assets/icon.svg">
    <title>Nkroful Agric SHS - Forgot Password</title>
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

        .input-wrap input,
        .input-wrap select {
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

        .input-wrap input:focus,
        .input-wrap select:focus {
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
            <p class="brand-subtitle">Enter your details below and we will send a secure reset link to your registered phone number.</p>
        </div>

        <div class="login-card">
            <div class="card-header">
                <div class="icon-wrap">
                    <i class="fa-solid fa-key text-3xl text-white"></i>
                </div>
                <h1>Forgot Password</h1>
                <p>Choose your account type and enter your identifier</p>
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert alert-<?= e($messageType === 'success' ? 'success' : 'error') ?>">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <p><?= e($message) ?></p>
                </div>
            <?php endif; ?>

            <form method="post">
                <div class="form-group">
                    <label for="type">Account Type</label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-user-tag"></i>
                        <select id="type" name="type" required onchange="updatePlaceholder()">
                            <option value="user">Admin / Parent / Staff</option>
                            <option value="student">Student</option>
                            <option value="teacher">Teacher</option>
                            <option value="school">School</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="identifier" id="identifierLabel">Username</label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-id-card"></i>
                        <input type="text" id="identifier" name="identifier" required autofocus placeholder="Enter your username">
                    </div>
                </div>

                <button type="submit" class="btn-login">Send Reset Link</button>
            </form>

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

    <script>
        function updatePlaceholder() {
            const type = document.getElementById('type').value;
            const input = document.getElementById('identifier');
            const label = document.getElementById('identifierLabel');

            if (type === 'student') {
                label.textContent = 'Admission Number';
                input.placeholder = 'Enter student admission number';
            } else if (type === 'teacher') {
                label.textContent = 'Teacher Code';
                input.placeholder = 'Enter teacher code';
            } else if (type === 'school') {
                label.textContent = 'School Code';
                input.placeholder = 'Enter school code';
            } else {
                label.textContent = 'Username';
                input.placeholder = 'Enter your username';
            }
        }
    </script>

</body>
</html>
