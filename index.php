<?php

require_once __DIR__ . '/config.php';

$schoolName = $config['app_name'] ?? 'School Management System';
$redirectUrl = 'login.php';
$countdown = 5;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= htmlspecialchars($schoolName, ENT_QUOTES, 'UTF-8') ?> - Welcome</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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
            overflow-x: hidden;
        }

        .landing-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 32px;
        }

        .ring-wrapper {
            position: relative;
            width: 280px;
            height: 280px;
        }

        .ring {
            position: absolute;
            inset: 0;
            border-radius: 50%;
            border: 4px solid rgba(255, 255, 255, 0.15);
            animation: ringPulse 3s ease-in-out infinite;
        }

        .ring:nth-child(2) {
            inset: 20px;
            border-color: rgba(255, 255, 255, 0.25);
            animation-delay: 0.4s;
        }

        .ring:nth-child(3) {
            inset: 40px;
            border-color: rgba(255, 255, 255, 0.4);
            animation-delay: 0.8s;
        }

        .ring:nth-child(4) {
            inset: 60px;
            border-color: rgba(255, 255, 255, 0.6);
            animation-delay: 1.2s;
        }

        .ring-center {
            position: absolute;
            inset: 70px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.95);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 16px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
            z-index: 2;
        }

        .ring-center .school-icon {
            font-size: 2rem;
            color: #2563eb;
            margin-bottom: 8px;
        }

        .ring-center .school-name {
            font-size: 0.95rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.3;
        }

        .ring-center .school-acronym {
            font-size: 0.75rem;
            color: #64748b;
            margin-top: 4px;
            font-weight: 600;
            letter-spacing: 0.05em;
        }

        @keyframes ringPulse {
            0%, 100% {
                transform: scale(1);
                opacity: 0.6;
            }
            50% {
                transform: scale(1.08);
                opacity: 1;
            }
        }

        .countdown-box {
            background: rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 16px;
            padding: 20px 32px;
            text-align: center;
            color: white;
        }

        .countdown-label {
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            opacity: 0.8;
            margin-bottom: 8px;
        }

        .countdown-timer {
            font-size: 2.5rem;
            font-weight: 800;
            line-height: 1;
        }

        .countdown-timer span {
            display: inline-block;
            min-width: 48px;
        }

        .login-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 14px 32px;
            background: white;
            color: #2563eb;
            font-size: 1rem;
            font-weight: 700;
            border-radius: 12px;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
        }

        .footer-text {
            text-align: center;
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.5);
        }

        @media (max-width: 400px) {
            .ring-wrapper {
                width: 220px;
                height: 220px;
            }
            .ring:nth-child(2) { inset: 16px; }
            .ring:nth-child(3) { inset: 32px; }
            .ring:nth-child(4) { inset: 48px; }
            .ring-center {
                inset: 56px;
                padding: 12px;
            }
            .ring-center .school-name {
                font-size: 0.8rem;
            }
            .countdown-timer {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="landing-container">
        <div class="ring-wrapper">
            <div class="ring"></div>
            <div class="ring"></div>
            <div class="ring"></div>
            <div class="ring"></div>
            <div class="ring-center">
                <div class="school-icon"><i class="fa-solid fa-school"></i></div>
                <div class="school-name"><?= htmlspecialchars($schoolName, ENT_QUOTES, 'UTF-8') ?></div>
                <div class="school-acronym">WELCOME</div>
            </div>
        </div>

        <div class="countdown-box">
            <div class="countdown-label">Redirecting to Login in</div>
            <div class="countdown-timer" id="countdown"><?= (int) $countdown ?></div>
        </div>

        <a href="<?= htmlspecialchars($redirectUrl, ENT_QUOTES, 'UTF-8') ?>" class="login-btn">
            <i class="fa-solid fa-right-to-bracket"></i>
            Continue to Login
        </a>

        <div class="footer-text">
            &copy; <?= date('Y') ?> <?= htmlspecialchars($schoolName, ENT_QUOTES, 'UTF-8') ?>. All rights reserved.
        </div>
    </div>

    <script>
        (function () {
            var seconds = <?= (int) $countdown ?>;
            var countdownEl = document.getElementById('countdown');
            var redirectUrl = <?= json_encode($redirectUrl) ?>;

            function tick() {
                if (countdownEl) {
                    countdownEl.textContent = seconds;
                }
                if (seconds <= 0) {
                    window.location.href = redirectUrl;
                } else {
                    seconds--;
                    setTimeout(tick, 1000);
                }
            }

            tick();
        })();
    </script>

    <noscript>
        <meta http-equiv="refresh" content="0;url=<?= htmlspecialchars($redirectUrl, ENT_QUOTES, 'UTF-8') ?>">
    </noscript>
</body>
</html>