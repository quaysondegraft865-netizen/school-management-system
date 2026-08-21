<?php

require_once __DIR__ . '/config.php';

$dsn = "mysql:host=" . $config['db_host'] . ";charset=" . $config['db_charset'];

try {
    $pdo = new PDO(
        $dsn,
        $config['db_user'],
        $config['db_pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . $config['db_name'] . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `" . $config['db_name'] . "`");

    $sql = file_get_contents(__DIR__ . '/database.sql');
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    foreach ($statements as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }

    $upgrades = [];

    $columns = $pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('passport_picture', $columns, true)) {
        $pdo->exec('ALTER TABLE users ADD COLUMN passport_picture VARCHAR(255) DEFAULT NULL AFTER phone');
        $upgrades[] = 'Added passport_picture to users';
    }

    $columns = $pdo->query('SHOW COLUMNS FROM schools')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('logo_url', $columns, true)) {
        $pdo->exec('ALTER TABLE schools ADD COLUMN logo_url VARCHAR(255) DEFAULT NULL AFTER phone');
        $upgrades[] = 'Added logo_url to schools';
    }

    $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $superadminPassword = password_hash('NASSSRC', PASSWORD_DEFAULT);
    $pdo->prepare('INSERT IGNORE INTO users (username, password_hash, full_name, role) VALUES ("admin", :password_hash, "Administrator", "admin")')
        ->execute(['password_hash' => $adminPassword]);
    $pdo->prepare('INSERT IGNORE INTO users (username, password_hash, full_name, role) VALUES ("superadmin", :password_hash, "Super Administrator", "super_admin")')
        ->execute(['password_hash' => $superadminPassword]);

    $message = 'Database upgraded successfully. All legacy tables have been added.';
    if ($upgrades) {
        $message .= ' Column upgrades: ' . implode(', ', $upgrades) . '.';
    }
} catch (Throwable $exception) {
    $message = 'Upgrade failed: ' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8');
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Upgrade School Management</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-page">
    <div class="login-card">
        <h1>Upgrade School Management</h1>
        <div class="alert alert-info"><?= $message ?></div>
        <p><a href="dashboard.php">Go to Dashboard</a></p>
    </div>
</body>
</html>
