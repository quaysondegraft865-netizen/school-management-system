<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

$error = '';

if (is_post()) {
    $classCode = strtoupper(trim((string) ($_POST['class_code'] ?? '')));

    if ($classCode === '') {
        $error = 'Class code is required.';
    } else {
        $stmt = $pdo->prepare('SELECT c.*, t.id as teacher_id, t.name as teacher_name FROM classes c LEFT JOIN teachers t ON t.id = c.class_teacher_id WHERE c.class_code = :class_code');
        $stmt->execute(['class_code' => $classCode]);
        $classData = $stmt->fetch();

        if ($classData && $classData['teacher_id']) {
            $_SESSION['user_id'] = (int) $classData['teacher_id'];
            $_SESSION['user'] = [
                'id' => (int) $classData['teacher_id'],
                'username' => $classData['teacher_name'],
                'full_name' => $classData['teacher_name'],
                'role' => 'teacher',
            ];
            $activeTerm = $pdo->query('SELECT id FROM assessment_terms WHERE status = "active" ORDER BY created_at DESC LIMIT 1')->fetch();
            $termId = $activeTerm['id'] ?? 1;
            redirect('teacher_dashboard.php?class=' . $classData['id'] . '&term=' . $termId);
        }

        $error = 'Invalid class code or no teacher assigned to this class.';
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
    <title>Teacher Login - Nkroful Agric SHS</title>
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
            background: linear-gradient(135deg, #064e3b 0%, #065f46 50%, #047857 100%);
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
            color: #a7f3d0;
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
            border: 3px solid #064e3b;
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
            color: #a7f3d0;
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
            border-color: #059669;
            box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.1);
            background: white;
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 8px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px -1px rgba(5, 150, 105, 0.2);
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(5, 150, 105, 0.3);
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
                <i class="fa-solid fa-chalkboard-user text-3xl text-white"></i>
            </div>
            <h1 class="brand-title">Teacher Portal</h1>
            <p class="brand-subtitle">Access your classes, manage assessments, track student progress, and collaborate with parents.</p>
            <div class="brand-avatars">
                <div class="avatar-stack">
                    <div class="avatar avatar-a">A</div>
                    <div class="avatar avatar-t">T</div>
                    <div class="avatar avatar-s">S</div>
                    <div class="avatar avatar-p">P</div>
                </div>
                <span class="brand-trust">Trusted by educators nationwide</span>
            </div>
        </div>

        <div class="login-card">
            <div class="card-header">
                <div class="icon-wrap">
                    <img src="assets/logo.jpg" alt="Nkroful Agric SHS" style="height: 48px; width: auto; border-radius: 12px;">
                </div>
                <h1>Welcome back</h1>
                <p>Enter your class code to access the teacher portal</p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="error-banner">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <p><?= e($error) ?></p>
                </div>
            <?php endif; ?>

            <form method="post">
                <div class="form-group">
                    <label for="class_code">Class Code</label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-users-rectangle"></i>
                        <input type="text" id="class_code" name="class_code" required autofocus placeholder="Enter your class code (e.g., CLS-12345678)">
                    </div>
                </div>

                <button type="submit" class="btn-login">Access Assessments</button>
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
