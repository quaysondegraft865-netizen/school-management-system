<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'super_admin', 'school_admin']);

$error = '';
$message = '';
$settings = [];
$schoolId = 1;

if (is_post()) {
    $key = trim((string) ($_POST['key'] ?? ''));
    $value = (string) ($_POST['value'] ?? '');
    $dataType = (string) ($_POST['data_type'] ?? 'text');
    $isPublic = isset($_POST['is_public']) ? 1 : 0;

    if ($key === '') {
        $error = 'Setting key is required.';
    } else {
        $ustmt = $pdo->prepare('INSERT INTO school_settings (school_id, setting_key, setting_value, data_type, is_public) VALUES (:school_id, :key, :value, :data_type, :is_public) ON DUPLICATE KEY UPDATE setting_value = :value, data_type = :data_type, is_public = :is_public');
        $ustmt->execute([
            'school_id' => $schoolId,
            'key' => $key,
            'value' => $value,
            'data_type' => $dataType,
            'is_public' => $isPublic,
        ]);
        flash('success', 'Setting saved.');
        redirect('school_settings.php');
    }
}

$stmt = $pdo->prepare('SELECT * FROM school_settings WHERE school_id = :school_id ORDER BY setting_key ASC');
$stmt->execute(['school_id' => $schoolId]);
$settings = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-title">
    <h1><i class="fa-solid fa-gear"></i> School Settings</h1>
</div>

<div class="card">
    <h2>Add / Update Setting</h2>
    <?php if ($message): ?>
        <div class="alert alert-success"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" class="form-grid">
        <label>
            Setting Key
            <input type="text" name="key" required placeholder="e.g. academic_year, term_type, grading_scheme">
        </label>
        <label>
            Value
            <input type="text" name="value" required placeholder="Setting value">
        </label>
        <label>
            Data Type
            <select name="data_type">
                <option value="text">Text</option>
                <option value="number">Number</option>
                <option value="date">Date</option>
                <option value="boolean">Boolean</option>
                <option value="json">JSON</option>
            </select>
        </label>
        <label>
            <input type="checkbox" name="is_public" style="width: auto;"> Public (visible to non-admins)
        </label>
        <button type="submit"><i class="fa-solid fa-save"></i> Save Setting</button>
    </form>
</div>

<div class="card" style="margin-top: 24px;">
    <h2>Current Settings</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Key</th>
                    <th>Value</th>
                    <th>Type</th>
                    <th>Public</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($settings)): ?>
                    <tr><td colspan="4" class="muted">No settings configured yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($settings as $s): ?>
                        <tr>
                            <td><code><?= e($s['setting_key']) ?></code></td>
                            <td><?= e($s['setting_value']) ?></td>
                            <td><?= e($s['data_type']) ?></td>
                            <td><?= $s['is_public'] ? 'Yes' : 'No' ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
