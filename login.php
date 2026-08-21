<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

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
    <title>Nkroful Agric SHS - Portals</title>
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

        .portal-wrapper {
            width: 100%;
            max-width: 480px;
        }

        .portal-card {
            background: rgba(255, 255, 255, 0.97);
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .portal-header {
            text-align: center;
            margin-bottom: 32px;
        }

        .portal-header .icon-wrap {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 56px;
            height: 56px;
            background: #2563eb;
            border-radius: 16px;
            margin-bottom: 20px;
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.3);
        }

        .portal-header .icon-wrap i {
            font-size: 1.75rem;
            color: white;
        }

        .portal-header h1 {
            font-size: 1.875rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 8px;
        }

        .portal-header p {
            font-size: 0.875rem;
            color: #6b7280;
        }

        .footer-text {
            margin-top: 24px;
            text-align: center;
            font-size: 0.75rem;
            color: #9ca3af;
        }

        .portal-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 12px;
            margin-top: 24px;
        }

        .portal-link {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            padding: 20px 16px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            font-size: 0.85rem;
            font-weight: 600;
            color: #374151;
            text-decoration: none;
            transition: all 0.2s ease;
            text-align: center;
        }

        .portal-link:hover {
            background: #2563eb;
            color: white;
            border-color: #2563eb;
            transform: translateY(-2px);
        }

        .portal-link i {
            font-size: 20px;
        }
    </style>
</head>
<body>
    <div class="portal-wrapper">
        <div class="portal-card">
            <div class="portal-header">
                <div class="icon-wrap">
                    <img src="assets/logo.jpg" alt="Nkroful Agric SHS" style="height: 48px; width: auto; border-radius: 12px;">
                </div>
                <h1>Nkroful Agric SHS</h1>
                <p>Select a portal to continue</p>
            </div>

            <div class="portal-grid">
                <a href="find_school.php" class="portal-link" style="background: #eff6ff; border-color: #2563eb; color: #2563eb;">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <span>Find School</span>
                </a>
                <a href="admin_login.php" class="portal-link">
                    <i class="fa-solid fa-user-shield"></i>
                    <span>Admin Login</span>
                </a>
                <a href="superadmin_login.php" class="portal-link">
                    <i class="fa-solid fa-user-lock"></i>
                    <span>Super Admin Login</span>
                </a>
                <a href="school_login.php" class="portal-link">
                    <i class="fa-solid fa-school"></i>
                    <span>School Portal</span>
                </a>
                <a href="teacher_login.php" class="portal-link">
                    <i class="fa-solid fa-chalkboard-user"></i>
                    <span>Teacher Login</span>
                </a>
                <a href="student_login.php" class="portal-link">
                    <i class="fa-solid fa-user-graduate"></i>
                    <span>Student Login</span>
                </a>
                <a href="parent_login.php" class="portal-link">
                    <i class="fa-solid fa-user-group"></i>
                    <span>Parent Login</span>
                </a>
                <a href="register.php" class="portal-link">
                    <i class="fa-solid fa-user-plus"></i>
                    <span>Parent Sign Up</span>
                </a>
            </div>

            <div class="footer-text">
                &copy; <?= date('Y') ?> Nkroful Agriculture Senior High School. All rights reserved.
            </div>
        </div>
    </div>
</body>
</html>
