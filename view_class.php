<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'teacher', 'super_admin', 'school_admin']);
require_once __DIR__ . '/includes/header.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    redirect('classes.php');
}

$stmt = $pdo->prepare('
    SELECT c.*, t.name AS teacher_name
    FROM classes c
    LEFT JOIN teachers t ON t.id = c.class_teacher_id
    WHERE c.id = :id
');
$stmt->execute(['id' => $id]);
$class = $stmt->fetch();

if (!$class) {
    flash('error', 'Class not found.');
    redirect('classes.php');
}

$stmt = $pdo->prepare('SELECT id, name, code FROM subjects WHERE class_id = :id ORDER BY name ASC');
$stmt->execute(['id' => $id]);
$subjects = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT id, admission_no, name, gender, status FROM students WHERE class_id = :id ORDER BY name ASC');
$stmt->execute(['id' => $id]);
$students = $stmt->fetchAll();
?>
<div class="page-title">
    <h1><i class="fa-solid fa-school"></i> Class: <?= e($class['class_code']) ?> - <?= e($class['name']) ?> <?= e($class['section'] ?? '') ?></h1>
    <div class="actions">
        <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
        <a href="classes.php" class="button secondary">Back to List</a>
    </div>
</div>

<div class="grid">
    <div class="card">
        <h2>Class Information</h2>
        <table>
            <tr><th>Code</th><td><?= e($class['class_code']) ?></td></tr>
            <tr><th>Name</th><td><?= e($class['name']) ?></td></tr>
            <tr><th>Section</th><td><?= e($class['section'] ?? '-') ?></td></tr>
            <tr><th>Academic Year</th><td><?= e($class['academic_year']) ?></td></tr>
            <tr><th>Teacher</th><td><?= e($class['teacher_name'] ?? '-') ?></td></tr>
            <tr><th>Students</th><td><?= e(count($students)) ?></td></tr>
        </table>
    </div>
</div>

<div class="grid" style="margin-top: 24px;">
    <div class="card">
        <h2>Students (<?= e(count($students)) ?>)</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Admission No</th>
                        <th>Name</th>
                        <th>Gender</th>
                        <th>Status</th>
                        <th>View</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($students): ?>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?= e($student['admission_no']) ?></td>
                                <td><a href="view_student.php?id=<?= e($student['id']) ?>"><?= e($student['name']) ?></a></td>
                                <td><?= e($student['gender']) ?></td>
                                <td><span class="badge"><?= e($student['status']) ?></span></td>
                                <td><a href="view_student.php?id=<?= e($student['id']) ?>" class="button secondary">View</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="muted">No students in this class.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="card">
        <h2>Subjects (<?= e(count($subjects)) ?>)</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($subjects): ?>
                        <?php foreach ($subjects as $subject): ?>
                            <tr>
                                <td><span class="badge"><?= e($subject['code'] ?? '') ?></span></td>
                                <td><?= e($subject['name']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="2" class="muted">No subjects assigned.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>