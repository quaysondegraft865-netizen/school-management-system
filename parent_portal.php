<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'teacher', 'parent', 'super_admin', 'school_admin']);

$parentId = current_user()['id'] ?? null;

if (is_post() && ($_POST['action'] ?? '') === 'link_child') {
    $admissionNo = trim((string) ($_POST['admission_no'] ?? ''));
    $linkCode = trim((string) ($_POST['link_code'] ?? ''));

    if ($admissionNo === '' || $linkCode === '') {
        flash('error', 'Admission number and link code are required.');
    } else {
        $stmt = $pdo->prepare('SELECT id, name FROM students WHERE admission_no = :admission_no AND link_code = :link_code AND (link_code_expires_at IS NULL OR link_code_expires_at > NOW())');
        $stmt->execute(['admission_no' => $admissionNo, 'link_code' => $linkCode]);
        $student = $stmt->fetch();

        if (!$student) {
            flash('error', 'That admission number and link code do not match, or the code has expired.');
        } else {
            $pdo->prepare('INSERT IGNORE INTO student_guardians (student_id, guardian_user_id, relationship) VALUES (:student_id, :guardian_user_id, :relationship)')
                ->execute(['student_id' => $student['id'], 'guardian_user_id' => $parentId, 'relationship' => 'parent']);
            $pdo->prepare('UPDATE students SET guardian_id = :guardian_id WHERE id = :id AND guardian_id IS NULL')
                ->execute(['guardian_id' => $parentId, 'id' => $student['id']]);
            $pdo->prepare('UPDATE students SET link_code = NULL, link_code_expires_at = NULL WHERE id = :id')
                ->execute(['id' => $student['id']]);
            flash('success', 'Linked to ' . $student['name'] . '.');
        }
    }
    redirect('parent_portal.php?student_id=' . ($_POST['student_id'] ?? ''));
}

$stmt = $pdo->prepare('SELECT * FROM students WHERE guardian_id = :guardian_id OR id IN (SELECT student_id FROM student_guardians WHERE guardian_user_id = :guardian_user_id)');
$stmt->execute(['guardian_id' => $parentId, 'guardian_user_id' => $parentId]);
$children = $stmt->fetchAll();

$studentId = $_GET['student_id'] ?? ($children[0]['id'] ?? 0);
$selectedChild = null;
$assessments = [];
$fees = [];
$attendance = [];

if ($studentId > 0) {
    $stmt = $pdo->prepare('SELECT s.*, c.name AS class_name, c.section AS class_section FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = :id');
    $stmt->execute(['id' => $studentId]);
    $selectedChild = $stmt->fetch();

    $stmt = $pdo->prepare('SELECT a.*, sub.name AS subject_name, t.name AS term_name FROM assessments a JOIN subjects sub ON sub.id = a.subject_id JOIN assessment_terms t ON t.id = a.term_id WHERE a.student_id = :id ORDER BY t.created_at DESC, sub.name ASC LIMIT 20');
    $stmt->execute(['id' => $studentId]);
    $assessments = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT * FROM fees WHERE student_id = :id ORDER BY due_date DESC');
    $stmt->execute(['id' => $studentId]);
    $fees = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT * FROM attendance WHERE student_id = :id ORDER BY attendance_date DESC LIMIT 20');
    $stmt->execute(['id' => $studentId]);
    $attendance = $stmt->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-title">
    <h1><i class="fa-solid fa-user-group"></i> Parent Portal</h1>
    <div class="actions">
        <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
    </div>
</div>

<div class="card">
    <h2><i class="fa-solid fa-link"></i> Link a Child</h2>
    <p class="muted">Enter your child's admission number and the link code provided by the school to connect them to your account.</p>
    <form method="post" class="link-child-form">
        <input type="hidden" name="action" value="link_child">
        <div class="form-grid">
            <label>Admission Number
                <input type="text" name="admission_no" required>
            </label>
            <label>Link Code
                <input type="text" name="link_code" required>
            </label>
        </div>
        <button type="submit" style="margin-top: 8px;">Link Child</button>
    </form>
</div>

<?php if ($children): ?>
    <div class="card">
        <h2>My Children</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Class</th>
                        <th>View Portal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($children as $child): ?>
                        <tr>
                            <td><?= e($child['name']) ?> (<?= e($child['admission_no']) ?>)</td>
                            <td><?= e(($child['class_name'] ?? '-') . ($child['class_section'] ? ' - ' . $child['class_section'] : '')) ?></td>
                            <td><a href="parent_portal.php?student_id=<?= e($child['id']) ?>" class="button secondary">View</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php if ($selectedChild): ?>
    <div class="card" style="margin-top: 24px;">
        <h2>Student Profile - <?= e($selectedChild['name']) ?></h2>
        <table>
            <tr><th>Admission No</th><td><?= e($selectedChild['admission_no']) ?></td></tr>
            <tr><th>Class</th><td><?= e(($selectedChild['class_name'] ?? '-') . ($selectedChild['class_section'] ? ' - ' . $selectedChild['class_section'] : '')) ?></td></tr>
            <tr><th>Status</th><td><span class="badge"><?= e($selectedChild['status']) ?></span></td></tr>
        </table>
    </div>

    <div class="card" style="margin-top: 24px;">
        <h2><i class="fa-solid fa-file-pen"></i> Recent Assessments</h2>
        <?php if ($assessments): ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Term</th>
                            <th>Subject</th>
                            <th>CA</th>
                            <th>Exam</th>
                            <th>Total</th>
                            <th>Grade</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($assessments as $a): ?>
                            <?php $total = ($a['ca_score'] ?? 0) + ($a['exam_score'] ?? 0); ?>
                            <tr>
                                <td><?= e($a['term_name']) ?></td>
                                <td><?= e($a['subject_name']) ?></td>
                                <td><?= e($a['ca_score'] ?? '-') ?></td>
                                <td><?= e($a['exam_score'] ?? '-') ?></td>
                                <td><strong><?= e($total) ?></strong></td>
                                <td><span class="badge"><?= e($a['grade']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="muted">No assessment records found.</p>
        <?php endif; ?>
    </div>

    <div class="card" style="margin-top: 24px;">
        <h2><i class="fa-solid fa-money-bill-wave"></i> Fee Status</h2>
        <?php if ($fees): ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Amount</th>
                            <th>Paid</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($fees as $fee): ?>
                            <?php
                                $balance = max(0, (float) $fee['amount'] - (float) $fee['paid_amount']);
                                $canPay = $balance > 0 && in_array($fee['status'], ['unpaid', 'partial', 'overdue'], true);
                            ?>
                            <tr>
                                <td><?= e($fee['title']) ?></td>
                                <td>GHS <?= e(number_format($fee['amount'], 2)) ?></td>
                                <td>GHS <?= e(number_format($fee['paid_amount'], 2)) ?></td>
                                <td><span class="badge"><?= e($fee['status']) ?></span></td>
                                <td>
                                    <?php if ($canPay): ?>
                                        <a href="parent_payment.php?student_id=<?= e($studentId) ?>&fee_id=<?= e($fee['id']) ?>" class="button primary">Pay Now</a>
                                    <?php else: ?>
                                        <span class="muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="muted">No fee records found.</p>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="card" style="margin-top: 24px;">
        <p class="muted">No student linked yet. Use the "Link a Child" form above with the admission number and link code from the school, or ask the school to connect your account.</p>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>