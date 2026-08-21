<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

$searchQuery = trim((string) ($_GET['q'] ?? ''));
$searchResults = [];
$selectedSchool = null;
$schoolId = (int) ($_GET['id'] ?? 0);

if ($searchQuery !== '') {
    $stmt = $pdo->prepare('SELECT id, school_code, name, address, email, phone, status, subscription_plan, subscription_status FROM schools WHERE name LIKE :name_q OR school_code LIKE :code_q OR address LIKE :addr_q ORDER BY name ASC LIMIT 20');
    $like = '%' . $searchQuery . '%';
    $stmt->execute(['name_q' => $like, 'code_q' => $like, 'addr_q' => $like]);
    $searchResults = $stmt->fetchAll();
}

if ($schoolId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM schools WHERE id = :id');
    $stmt->execute(['id' => $schoolId]);
    $selectedSchool = $stmt->fetch() ?: null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#172033">
    <title>Find Your School - Ghana Schools Academic Manager</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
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
        .find-wrapper {
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        .find-card {
            background: rgba(255, 255, 255, 0.97);
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        .find-header {
            text-align: center;
            margin-bottom: 32px;
        }
        .find-header .icon-wrap {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 64px;
            height: 64px;
            background: #2563eb;
            border-radius: 20px;
            margin-bottom: 20px;
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.3);
        }
        .find-header .icon-wrap i {
            font-size: 28px;
            color: white;
        }
        .find-header h1 {
            font-size: 2rem;
            font-weight: 800;
            color: #111827;
            margin-bottom: 8px;
        }
        .find-header p {
            font-size: 0.95rem;
            color: #6b7280;
        }
        .search-box {
            display: flex;
            gap: 12px;
            margin-bottom: 24px;
        }
        .search-box input {
            flex: 1;
            padding: 16px 20px;
            border: 2px solid #e5e7eb;
            border-radius: 14px;
            font-size: 1rem;
            outline: none;
            transition: all 0.2s ease;
            background: #f9fafb;
        }
        .search-box input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
            background: white;
        }
        .search-box button {
            padding: 16px 28px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 14px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
        }
        .search-box button:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
        }
        .results-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .result-card {
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 20px;
            transition: all 0.2s ease;
            background: white;
        }
        .result-card:hover {
            border-color: #2563eb;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.1);
        }
        .result-card h3 {
            font-size: 1.1rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 6px;
        }
        .result-card .meta {
            font-size: 0.85rem;
            color: #6b7280;
            margin-bottom: 4px;
        }
        .result-card .meta i {
            width: 20px;
            color: #9ca3af;
        }
        .result-card .badges {
            display: flex;
            gap: 8px;
            margin-top: 10px;
            flex-wrap: wrap;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-danger { background: #fee2e2; color: #991b1b; }
        .badge-info { background: #e0f2fe; color: #075985; }
        .btn-select {
            margin-top: 12px;
            padding: 10px 20px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.2s ease;
        }
        .btn-select:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
        }
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #6b7280;
        }
        .empty-state i {
            font-size: 48px;
            margin-bottom: 16px;
            opacity: 0.5;
        }
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #6b7280;
            text-decoration: none;
            font-size: 0.9rem;
            margin-bottom: 20px;
            transition: color 0.2s ease;
        }
        .back-link:hover {
            color: #2563eb;
        }
        .footer-text {
            text-align: center;
            margin-top: 24px;
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.6);
        }
        @media (max-width: 640px) {
            .find-card { padding: 24px; }
            .find-header h1 { font-size: 1.5rem; }
            .search-box { flex-direction: column; }
        }
    </style>
</head>
<body>
    <div class="find-wrapper">
        <div class="find-card">
            <div class="find-header">
                <div class="icon-wrap">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </div>
                <h1>Find Your School</h1>
                <p>Search for your school by name, school code, or location</p>
            </div>

            <form method="get" class="search-box">
                <input type="text" name="q" value="<?= e($searchQuery) ?>" placeholder="Search school name, code, or location..." required autofocus>
                <button type="submit"><i class="fa-solid fa-search"></i> Search</button>
            </form>

            <?php if ($searchQuery !== ''): ?>
                <a href="find_school.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Back to search</a>
                <div class="results-list">
                    <?php if (empty($searchResults)): ?>
                        <div class="empty-state">
                            <i class="fa-solid fa-school-circle-xmark"></i>
                            <p><strong>No schools found</strong></p>
                            <p class="muted">Try a different search term or <a href="register_school.php">register your school</a>.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($searchResults as $school): ?>
                            <div class="result-card">
                                <h3><?= e($school['name']) ?></h3>
                                <div class="meta"><i class="fa-solid fa-building-columns"></i> Code: <?= e($school['school_code']) ?></div>
                                <?php if ($school['address']): ?>
                                    <div class="meta"><i class="fa-solid fa-location-dot"></i> <?= e($school['address']) ?></div>
                                <?php endif; ?>
                                <?php if ($school['email']): ?>
                                    <div class="meta"><i class="fa-solid fa-envelope"></i> <?= e($school['email']) ?></div>
                                <?php endif; ?>
                                <?php if ($school['phone']): ?>
                                    <div class="meta"><i class="fa-solid fa-phone"></i> <?= e($school['phone']) ?></div>
                                <?php endif; ?>
                                <div class="badges">
                                    <span class="badge badge-<?= $school['status'] === 'active' ? 'success' : ($school['status'] === 'suspended' ? 'danger' : 'warning') ?>">
                                        <?= e(ucfirst($school['status'])) ?>
                                    </span>
                                    <span class="badge badge-info">
                                        <?= e(ucfirst($school['subscription_plan'] ?? 'free')) ?>
                                    </span>
                                </div>
                                <a href="?id=<?= e($school['id']) ?>&amp;q=<?= e(urlencode($searchQuery)) ?>" class="btn-select">
                                    <i class="fa-solid fa-check"></i> Select School
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($selectedSchool): ?>
                <a href="find_school.php?q=<?= e(urlencode($searchQuery)) ?>" class="back-link"><i class="fa-solid fa-arrow-left"></i> Back to results</a>
                <div class="result-card" style="border-color: #2563eb; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.15);">
                    <h3 style="color: #2563eb;"><i class="fa-solid fa-check-circle"></i> <?= e($selectedSchool['name']) ?></h3>
                    <div class="meta"><i class="fa-solid fa-building-columns"></i> School Code: <strong><?= e($selectedSchool['school_code']) ?></strong></div>
                    <?php if ($selectedSchool['address']): ?>
                        <div class="meta"><i class="fa-solid fa-location-dot"></i> <?= e($selectedSchool['address']) ?></div>
                    <?php endif; ?>
                    <?php if ($selectedSchool['email']): ?>
                        <div class="meta"><i class="fa-solid fa-envelope"></i> <?= e($selectedSchool['email']) ?></div>
                    <?php endif; ?>
                    <?php if ($selectedSchool['phone']): ?>
                        <div class="meta"><i class="fa-solid fa-phone"></i> <?= e($selectedSchool['phone']) ?></div>
                    <?php endif; ?>
                    <div class="badges">
                        <span class="badge badge-<?= $selectedSchool['status'] === 'active' ? 'success' : ($selectedSchool['status'] === 'suspended' ? 'danger' : 'warning') ?>">
                            <?= e(ucfirst($selectedSchool['status'])) ?>
                        </span>
                        <span class="badge badge-info">
                            <?= e(ucfirst($selectedSchool['subscription_plan'] ?? 'free')) ?>
                        </span>
                    </div>
                    <div style="margin-top: 16px; display: flex; gap: 12px; flex-wrap: wrap;">
                        <a href="school_login.php?code=<?= e($selectedSchool['school_code']) ?>" class="btn-select">
                            <i class="fa-solid fa-right-to-bracket"></i> Login to Portal
                        </a>
                        <a href="student_login.php?school_code=<?= e($selectedSchool['school_code']) ?>" class="btn-select" style="background: #16a34a;">
                            <i class="fa-solid fa-user-graduate"></i> Student Login
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <p class="footer-text">&copy; <?= date('Y') ?> Ghana Schools Academic Manager. All rights reserved.</p>
    </div>
</body>
</html>
