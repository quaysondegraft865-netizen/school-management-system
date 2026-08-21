<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'super_admin', 'school_admin']);
require_once __DIR__ . '/includes/header.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    redirect('schools.php');
}

$stmt = $pdo->prepare('SELECT * FROM schools WHERE id = :id');
$stmt->execute(['id' => $id]);
$school = $stmt->fetch();

if (!$school) {
    flash('error', 'School not found.');
    redirect('schools.php');
}

$stmt = $pdo->prepare('SELECT COUNT(*) as total FROM classes');
$stmt->execute();
$classCount = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->prepare('SELECT COUNT(*) as total FROM students');
$stmt->execute();
$studentCount = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->prepare('SELECT COUNT(*) as total FROM teachers');
$stmt->execute();
$teacherCount = $stmt->fetch()['total'] ?? 0;

$settings = json_decode($school['settings'] ?? '{}', true);
?>
<div class="page-title">
    <h1><i class="fa-solid fa-school"></i> <?= e($school['name']) ?></h1>
    <div class="actions">
        <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
        <a href="schools.php" class="button secondary">Back to List</a>
    </div>
</div>

<div class="grid">
    <div class="card">
        <h2>School Information</h2>
        <table>
            <tr><th>Code</th><td><span class="badge"><?= e($school['school_code']) ?></span></td></tr>
            <tr><th>Name</th><td><?= e($school['name']) ?></td></tr>
            <tr><th>Address</th><td><?= e($school['address'] ?? '-') ?></td></tr>
            <tr><th>Phone</th><td><?= e($school['phone'] ?? '-') ?></td></tr>
            <tr><th>Email</th><td><?= e($school['email'] ?? '-') ?></td></tr>
            <tr><th>Website</th><td><?= e($settings['website'] ?? '-') ?></td></tr>
            <tr><th>Academic Year</th><td><?= e($settings['academic_year'] ?? '-') ?></td></tr>
            <tr><th>Status</th><td><span class="badge"><?= e($school['status']) ?></span></td></tr>
        </table>
    </div>

    <div class="card">
        <h2>Quick Stats</h2>
        <table>
            <tr><th>Classes</th><td><strong><?= e($classCount) ?></strong></td></tr>
            <tr><th>Students</th><td><strong><?= e($studentCount) ?></strong></td></tr>
            <tr><th>Teachers</th><td><strong><?= e($teacherCount) ?></strong></td></tr>
        </table>
    </div>
</div>

<div class="card" style="margin-top: 24px;">
    <h2>Classes</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Class Code</th>
                    <th>Name</th>
                    <th>Section</th>
                    <th>Academic Year</th>
                    <th>Teacher</th>
                    <th>Students</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $stmt = $pdo->query('SELECT c.*, t.name as teacher_name, (SELECT COUNT(*) FROM students WHERE class_id = c.id) as student_count FROM classes c LEFT JOIN teachers t ON t.id = c.class_teacher_id ORDER BY c.name ASC');
                $classes = $stmt->fetchAll();
                if ($classes): ?>
                    <?php foreach ($classes as $c): ?>
                        <tr>
                            <td><span class="badge"><?= e($c['class_code']) ?></span></td>
                            <td><?= e($c['name']) ?></td>
                            <td><?= e($c['section'] ?? '-') ?></td>
                            <td><?= e($c['academic_year']) ?></td>
                            <td><?= e($c['teacher_name'] ?? '-') ?></td>
                            <td><strong><?= e($c['student_count']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="muted">No classes found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card" style="margin-top: 24px;">
    <h2>Teachers</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Classes Assigned</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $stmt = $pdo->query('SELECT t.id, t.name, t.email, t.phone, COUNT(c.id) as class_count FROM teachers t LEFT JOIN classes c ON c.class_teacher_id = t.id GROUP BY t.id ORDER BY t.name ASC');
                $teachers = $stmt->fetchAll();
                if ($teachers): ?>
                    <?php foreach ($teachers as $t): ?>
                        <tr>
                            <td><?= e($t['name']) ?></td>
                            <td><?= e($t['email'] ?? '-') ?></td>
                            <td><?= e($t['phone'] ?? '-') ?></td>
                            <td><span class="badge"><?= e($t['class_count']) ?> classes</span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="muted">No teachers found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>