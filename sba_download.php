<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

$studentId = $_GET['student_id'] ?? ($_SESSION['student_id'] ?? 0);

if ($studentId <= 0) {
    redirect('student_login.php');
}

$userRole = current_user()['role'] ?? '';
if (!in_array($userRole, ['admin', 'teacher', 'parent', 'student', 'school_admin', 'super_admin'], true) && (int) ($_SESSION['student_id'] ?? 0) !== $studentId) {
    flash('error', 'Access denied.');
    redirect('student_login.php');
}

$stmt = $pdo->prepare('SELECT s.*, c.name AS class_name, c.section AS class_section FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = :id');
$stmt->execute(['id' => $studentId]);
$student = $stmt->fetch();

if (!$student) {
    flash('error', 'Student not found.');
    redirect('student_login.php');
}

$schoolName = $config['app_name'] ?? 'School Management System';

$sbaStmt = $pdo->prepare('SELECT sba.*, sub.name AS subject_name, t.name AS term_name, t.academic_year FROM sba_scores sba JOIN subjects sub ON sub.id = sba.subject_id JOIN assessment_terms t ON t.id = sba.term_id WHERE sba.student_id = :student_id ORDER BY t.created_at DESC, sub.name ASC');
$sbaStmt->execute(['student_id' => $studentId]);
$sbaScores = $sbaStmt->fetchAll();

$grouped = [];
foreach ($sbaScores as $sba) {
    $tid = $sba['term_id'];
    if (!isset($grouped[$tid])) {
        $grouped[$tid] = [
            'term_name' => $sba['term_name'],
            'academic_year' => $sba['academic_year'],
            'rows' => [],
        ];
    }
    $grouped[$tid]['rows'][] = $sba;
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap; gap: 16px; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 2px solid #2563eb;">
        <div>
            <h1 style="margin: 0; font-size: 22px; color: #172033;"><?= e($schoolName) ?></h1>
            <p style="margin: 4px 0 0 0; color: #64748b; font-size: 14px;">Student SBA Results</p>
        </div>
        <div style="text-align: right;">
            <p style="margin: 0; font-size: 14px;"><strong><?= e($student['name']) ?></strong></p>
            <p style="margin: 4px 0 0 0; color: #64748b; font-size: 13px;"><?= e($student['admission_no']) ?> • <?= e($student['class_name'] ?? '') ?> <?= e($student['class_section'] ?? '') ?></p>
        </div>
    </div>

    <?php if (empty($grouped)): ?>
        <p class="muted">No SBA results available yet.</p>
    <?php else: ?>
        <?php foreach ($grouped as $term): ?>
            <h3 style="margin: 20px 0 10px; font-size: 16px; color: #172033;">
                <?= e($term['term_name']) ?> <small style="color: #64748b;">(<?= e($term['academic_year']) ?>)</small>
            </h3>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Test 1 /20</th>
                            <th>Group /10</th>
                            <th>Test 2 /20</th>
                            <th>Project /10</th>
                            <th>SBA /50</th>
                            <th>Exam /50</th>
                            <th>Total</th>
                            <th>Grade</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($term['rows'] as $row): ?>
                            <tr>
                                <td><strong><?= e($row['subject_name']) ?></strong></td>
                                <td><?= e($row['test1'] ?? '-') ?></td>
                                <td><?= e($row['group_work'] ?? '-') ?></td>
                                <td><?= e($row['test2'] ?? '-') ?></td>
                                <td><?= e($row['project'] ?? '-') ?></td>
                                <td><?= e($row['sba_total'] ?? '-') ?></td>
                                <td><?= e($row['exam_score'] ?? '-') ?></td>
                                <td><strong><?= e($row['total_score'] ?? '-') ?></strong></td>
                                <td><span class="badge"><?= e($row['grade'] ?? '-') ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <div style="margin-top: 24px; text-align: center;">
        <button onclick="window.print()" class="button"><i class="fa-solid fa-print"></i> Print SBA Results</button>
        <a href="student_portal.php?student_id=<?= e($studentId) ?>" class="button secondary"><i class="fa-solid fa-arrow-left"></i> Back to Portal</a>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
