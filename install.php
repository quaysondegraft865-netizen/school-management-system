<?php

$config = require __DIR__ . '/config.php';

$dsn = "mysql:host=" . $config['db_host'] . ";charset=" . $config['db_charset'];

try {
    $installer = new PDO(
        $dsn,
        $config['db_user'],
        $config['db_pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    $installer->exec("CREATE DATABASE IF NOT EXISTS `" . $config['db_name'] . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $installer->exec("USE `" . $config['db_name'] . "`");

    $sql = file_get_contents(__DIR__ . '/database.sql');
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    foreach ($statements as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $installer->exec($statement);
        }
    }

    $message = 'Installation completed. Login with username <strong>admin</strong> and password <strong>admin123</strong>. If you are upgrading from an older version, run <a href="upgrade_legacy.php">upgrade_legacy.php</a> first.';
} catch (Throwable $exception) {
    $message = 'Installation failed: ' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8');
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Install School Management</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-page">
    <div class="login-card">
        <h1>Install School Management</h1>
        <div class="alert alert-info"><?= $message ?></div>
        <p>Go to <a href="login.php">login.php</a> after installation.</p>
    </div>
</body>
</html>
