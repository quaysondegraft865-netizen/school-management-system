<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'teacher', 'super_admin', 'school_admin']);

$message = '';
$error = '';

if (is_post()) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_behavior') {
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $category = $_POST['category'] ?? 'commendation';
        $actionText = trim((string) ($_POST['action'] ?? ''));
        $points = (int) ($_POST['points'] ?? 1);
        $date = $_POST['date'] ?? date('Y-m-d');
        $type = in_array($category, ['commendation', 'merit'], true) ? 'positive' : 'negative';
        
        if ($studentId > 0 && $actionText) {
            $stmt = $pdo->prepare('INSERT INTO behavior_records (student_id, type, category, action, points, record_date, recorded_by) VALUES (:student_id, :type, :category, :action, :points, :record_date, :recorded_by)');
            $stmt->execute([
                'student_id' => $studentId,
                'type' => $type,
                'category' => $category,
                'action' => $actionText,
                'points' => $points,
                'record_date' => $date,
                'recorded_by' => current_user()['id'] ?? null
            ]);
            $message = 'Behavior record added.';
        } else {
            $error = 'Student ID and action are required.';
        }
    }
}

$stmt = $pdo->query('SELECT id, admission_no, name FROM students ORDER BY name ASC');
$students = $stmt->fetchAll();

$stmt = $pdo->query('SELECT b.*, s.name AS student_name, s.admission_no FROM behavior_records b JOIN students s ON s.id = b.student_id ORDER BY b.record_date DESC LIMIT 50');
$records = $stmt->fetchAll();
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-title">
    <h1><i class="fa-solid fa-star"></i> Behaviour & Discipline</h1>
    <div class="actions">
        <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
    </div>
</div>

<div class="grid">
    <div class="card">
        <h2>Add Behaviour Record</h2>
        <?php if ($message): ?>
            <div class="alert alert-success"><?= e($message) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="action" value="add_behavior">
            <div class="form-grid">
                <label>
                    <i class="fa-solid fa-user-graduate"></i> Student
                    <select name="student_id" required>
                        <option value="">Select Student</option>
                        <?php foreach ($students as $s): ?>
                            <option value="<?= e($s['id']) ?>"><?= e($s['name']) ?> (<?= e($s['admission_no']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    <i class="fa-solid fa-tag"></i> Category
                    <select name="category" required>
                        <option value="commendation">Commendation</option>
                        <option value="merit">Merit Award</option>
                        <option value="demerit">Demerit</option>
                        <option value="guidance">Guidance</option>
                        <option value="disciplinary">Disciplinary</option>
                    </select>
                </label>
                <label>
                    <i class="fa-solid fa-calendar-day"></i> Date
                    <input type="date" name="date" value="<?= date('Y-m-d') ?>" required>
                </label>
                <label>
                    <i class="fa-solid fa-hashtag"></i> Points
                    <input type="number" name="points" min="1" max="10" value="1">
                </label>
                <label style="grid-column: 1 / -1;">
                    <i class="fa-solid fa-comment"></i> Action
                    <textarea name="action" rows="3" required></textarea>
                </label>
            </div>
            <button type="submit" style="margin-top: 16px;"><i class="fa-solid fa-plus"></i> Add Record</button>
        </form>
    </div>
    
    <div class="card">
        <h2>Recent Records</h2>
        <div class="table-wrap" style="max-height: 400px; overflow-y: auto;">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Student</th>
                        <th>Category</th>
                        <th>Action</th>
                        <th>Points</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($records as $r): ?>
                        <tr>
                            <td><?= e($r['record_date']) ?></td>
                            <td><?= e($r['student_name']) ?></td>
                            <td><span class="badge" style="background: <?= $r['type'] === 'positive' ? '#16a34a' : '#dc2626' ?>;"><?= e(ucfirst($r['category'] ?? $r['type'])) ?></span></td>
                            <td><?= e(substr($r['action'], 0, 50)) ?><?= strlen($r['action']) > 50 ? '...' : '' ?></td>
                            <td><?= e($r['points']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($records)): ?>
                        <tr><td colspan="5" class="muted">No records found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>