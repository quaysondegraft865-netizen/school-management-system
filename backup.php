<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

require_login();

$user = current_user();
if (!in_array($user['role'] ?? '', ['admin', 'super_admin'], true)) {
    flash('error', 'Access denied.');
    redirect('dashboard.php');
}

define('BACKUP_DIR', __DIR__ . '/backups');
if (!is_dir(BACKUP_DIR)) {
    mkdir(BACKUP_DIR, 0755, true);
}

function find_mysql_binary(string $name): ?string {
    $path = trim(shell_exec('where ' . $name . ' 2>nul'));
    if ($path && file_exists($path)) {
        return $path;
    }
    return null;
}

$MYSQLDUMP = find_mysql_binary('mysqldump') ?: (PHP_OS_FAMILY === 'Windows' ? 'mysqldump.exe' : 'mysqldump');
$MYSQL      = find_mysql_binary('mysql') ?: (PHP_OS_FAMILY === 'Windows' ? 'mysql.exe' : 'mysql');
$DB_NAME    = $config['db_name'];

// ---- Download a backup file ----
if (isset($_GET['download'])) {
    $file = realpath(BACKUP_DIR . '/' . basename($_GET['download']));
    if ($file && strpos($file, realpath(BACKUP_DIR)) === 0 && is_file($file)) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($file) . '"');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }
    flash('error', 'File not found.');
    redirect('backup.php');
}

// ---- Delete a backup file ----
if (isset($_GET['delete'])) {
    $file = realpath(BACKUP_DIR . '/' . basename($_GET['delete']));
    if ($file && strpos($file, realpath(BACKUP_DIR)) === 0 && is_file($file)) {
        unlink($file);
        flash('success', 'Backup deleted.');
    }
    redirect('backup.php');
}

// ---- Export ----
if (is_post() && ($_POST['action'] ?? '') === 'export') {
    $file = BACKUP_DIR . '/school_management_' . date('Ymd_His') . '.sql';
    $cmd = '"' . $MYSQLDUMP . '" -u root ' . $DB_NAME . ' > "' . $file . '"';
    exec($cmd, $out, $code);

    if (!($code === 0 && file_exists($file) && filesize($file) > 0)) {
        phpDumpMysql($file);
    }

    if (file_exists($file) && filesize($file) > 0) {
        flash('success', 'Database exported to ' . basename($file) . '. Keep this file with the project folder.');
    } else {
        flash('error', 'Export failed.');
    }
    redirect('backup.php');
}

// ---- Import ----
if (is_post() && ($_POST['action'] ?? '') === 'import' && !empty($_FILES['sql_file'])) {
    $tmp = $_FILES['sql_file']['tmp_name'] ?? '';
    if (is_uploaded_file($tmp)) {
        $cmd = '"' . $MYSQL . '" -u root ' . $DB_NAME . ' < "' . $tmp . '"';
        exec($cmd, $out, $code);
        if ($code === 0) {
            flash('success', 'Database imported successfully.');
        } else {
            flash('error', 'Import failed. Make sure the file is a valid MySQL dump.');
        }
    } else {
        flash('error', 'No file uploaded.');
    }
    redirect('backup.php');
}

$backups = glob(BACKUP_DIR . '/*.sql');
usort($backups, function ($a, $b) {
    return filemtime($b) - filemtime($a);
});

/**
 * Pure-PHP fallback exporter (used when mysqldump is unavailable).
 */
function phpDumpMysql(string $file): void
{
    global $pdo;
    $fh = fopen($file, 'w');
    if (!$fh) {
        return;
    }
    fwrite($fh, "-- School Management DB export (PHP fallback)\n-- " . date('Y-m-d H:i:s') . "\n\n");

    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_ASSOC);
        fwrite($fh, "DROP TABLE IF EXISTS `$table`;\n");
        fwrite($fh, $create['Create Table'] . ";\n\n");

        $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows)) {
            continue;
        }
        fwrite($fh, "INSERT INTO `$table` VALUES\n");
        $lines = [];
        foreach ($rows as $row) {
            $vals = array_map(function ($v) {
                if ($v === null) {
                    return 'NULL';
                }
                return "'" . str_replace(["\\", "'", "\n", "\r"], ["\\\\", "\\'", '\\n', '\\r'], $v) . "'";
            }, array_values($row));
            $lines[] = '(' . implode(', ', $vals) . ')';
        }
        fwrite($fh, implode(",\n", $lines) . ";\n\n");
    }
    fclose($fh);
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-title">
    <h1><i class="fa-solid fa-database"></i> Backup & Restore</h1>
    <div class="actions">
        <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
    </div>
</div>

<div class="grid main-grid-half">
    <div class="card">
        <h2><i class="fa-solid fa-download"></i> Export Database</h2>
        <p class="muted" style="margin-bottom: 16px;">
            Dumps the entire <strong>school_management</strong> database into a <code>.sql</code> file stored in the
            project's <code>backups/</code> folder. Copy this folder (including the backup file) to move your data to another machine.
        </p>
        <form method="post">
            <input type="hidden" name="action" value="export">
            <button type="submit"><i class="fa-solid fa-file-export"></i> Export Now</button>
        </form>
    </div>

    <div class="card">
        <h2><i class="fa-solid fa-upload"></i> Import Database</h2>
        <p class="muted" style="margin-bottom: 16px;">
            Restores a previously exported <code>.sql</code> file into the database. This replaces existing tables.
        </p>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="import">
            <label style="display: block; margin-bottom: 12px;">
                SQL File
                <input type="file" name="sql_file" accept=".sql" required>
            </label>
            <button type="submit"><i class="fa-solid fa-file-import"></i> Import</button>
        </form>
    </div>
</div>

<div class="card" style="margin-top: 24px;">
    <h2><i class="fa-solid fa-folder-open"></i> Backup Files</h2>
    <?php if (empty($backups)): ?>
        <p class="muted">No backups yet. Click "Export Now" to create one.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>File</th><th>Size</th><th>Created</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($backups as $b): ?>
                        <tr>
                            <td><code><?= e(basename($b)) ?></code></td>
                            <td><?= e(round(filesize($b) / 1024, 1) . ' KB') ?></td>
                            <td><small><?= e(date('Y-m-d H:i:s', filemtime($b))) ?></small></td>
                            <td>
                                <div class="actions">
                                    <a class="button secondary" href="backup.php?download=<?= e(basename($b)) ?>">Download</a>
                                    <a class="button secondary" href="backup.php?delete=<?= e(basename($b)) ?>" onclick="return confirm('Delete this backup?');">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
