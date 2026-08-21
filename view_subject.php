<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'teacher', 'super_admin', 'school_admin']);
require_once __DIR__ . '/includes/header.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    redirect('subjects.php');
}

$stmt = $pdo->prepare('
    SELECT s.*, c.name AS class_name, t.name AS teacher_name
    FROM subjects s
    LEFT JOIN classes c ON c.id = s.class_id
    LEFT JOIN teachers t ON t.id = s.teacher_id
    WHERE s.id = :id
');
$stmt->execute(['id' => $id]);
$subject = $stmt->fetch();

if (!$subject) {
    flash('error', 'Subject not found.');
    redirect('subjects.php');
}

$stmt = $pdo->prepare('SELECT id, admission_no, name FROM students WHERE class_id = :id ORDER BY name ASC');
$stmt->execute(['id' => $subject['class_id'] ?? 0]);
$students = $stmt->fetchAll();
?>
<div class="page-title">
    <h1><i class="fa-solid fa-book"></i> Subject: <?= e($subject['name']) ?></h1>
    <div class="actions">
        <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
        <a href="subjects.php" class="button secondary">Back to List</a>
    </div>
</div>

<div class="grid">
    <div class="card">
        <h2>Subject Information</h2>
        <table>
            <tr><th>Code</th><td><span class="badge"><?= e($subject['code']) ?></span></td></tr>
            <tr><th>Name</th><td><?= e($subject['name']) ?></td></tr>
            <tr><th>Class</th><td><?= e($subject['class_name'] ?? '-') ?></td></tr>
            <tr><th>Teacher</th><td><?= e($subject['teacher_name'] ?? '-') ?></td></tr>
        </table>
    </div>
</div>

<div class="card" style="margin-top: 24px;">
    <h2>Students in Class</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Admission No</th>
                    <th>Name</th>
                    <th>View</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($students): ?>
                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td><?= e($student['admission_no']) ?></td>
                            <td><?= e($student['name']) ?></td>
                            <td><a href="view_student.php?id=<?= e($student['id']) ?>" class="button secondary">View</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="3" class="muted">No students in this class.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>