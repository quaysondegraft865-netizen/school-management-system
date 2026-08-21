<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

$error_message = '';

if (is_post()) {
    $admissionNo = trim((string) ($_POST['admission_no'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($admissionNo === '' || $password === '') {
        $error_message = 'Please fill in both fields.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT * FROM students WHERE admission_no = :admission_no AND status = "active"'
        );
        $stmt->execute(['admission_no' => $admissionNo]);
        $student = $stmt->fetch();

        if ($student
            && ($student['password_hash'] === null
                || password_verify($password, $student['password_hash']))
        ) {
                $_SESSION['user_id'] = (int) $student['id'];
                $_SESSION['student_id'] = (int) $student['id'];
                $_SESSION['user'] = [
                    'id'   => (int) $student['id'],
                    'full_name' => $student['name'],
                    'role' => 'student',
                ];
            redirect('student_portal.php?student_id=' . $student['id']);
        }

        $error_message = 'Invalid Index Number or Password.';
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
    <title>Student Login - Nkroful Agric SHS</title>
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
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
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

        .brand-avatars {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .avatar-stack {
            display: flex;
        }

        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 3px solid #1e3a8a;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
            margin-left: -10px;
        }

        .avatar:first-child {
            margin-left: 0;
        }

        .avatar-a { background: #3b82f6; color: white; }
        .avatar-t { background: #10b981; color: white; }
        .avatar-s { background: #f59e0b; color: white; }
        .avatar-p { background: #8b5cf6; color: white; }

        .brand-trust {
            color: #bfdbfe;
            font-size: 0.875rem;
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
            background: transparent;
            border-radius: 16px;
            margin-bottom: 20px;
            box-shadow: none;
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

        .error-banner {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 14px 16px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 12px;
            margin-bottom: 24px;
        }

        .error-banner i {
            color: #dc2626;
            margin-top: 2px;
        }

        .error-banner p {
            font-size: 0.875rem;
            color: #991b1b;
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
                <i class="fa-solid fa-user-graduate text-3xl text-white"></i>
            </div>
            <h1 class="brand-title">Student Portal</h1>
            <p class="brand-subtitle">Access your academic records, attendance, assignments, and results all in one place.</p>
            <div class="brand-avatars">
                <div class="avatar-stack">
                    <div class="avatar avatar-a">A</div>
                    <div class="avatar avatar-t">T</div>
                    <div class="avatar avatar-s">S</div>
                    <div class="avatar avatar-p">P</div>
                </div>
                <span class="brand-trust">Trusted by students nationwide</span>
            </div>
        </div>

        <div class="login-card">
            <div class="card-header">
                <div class="icon-wrap">
                    <img src="assets/logo.jpg" alt="Nkroful Agric SHS" style="height: 48px; width: auto; border-radius: 12px;">
                </div>
                <h1>Welcome back</h1>
                <p>Sign in with your admission number and password</p>
            </div>

            <?php if ($error_message !== ''): ?>
                <div class="error-banner">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <p><?= e($error_message) ?></p>
                </div>
            <?php endif; ?>

            <form method="post">
                <div class="form-group">
                    <label for="admission_no">Admission Number</label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-id-card"></i>
                        <input type="text" id="admission_no" name="admission_no" required autofocus placeholder="Enter your admission number">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-lock"></i>
                        <input type="password" id="password" name="password" required placeholder="Enter your password">
                    </div>
                </div>

                <button type="submit" class="btn-login">Sign In</button>
            </form>

            <div style="text-align: center; margin-top: 16px;">
                <a href="forgot_password.php" style="font-size: 0.875rem; color: #6b7280; text-decoration: none;">Forgot password?</a>
            </div>

            <div class="footer-text">
                &copy; <?= date('Y') ?> Nkroful Agriculture Senior High School. All rights reserved.
            </div>
        </div>
    </div>

</body>
</html>
