<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

$attemptId = (int) ($_GET['attempt_id'] ?? 0);
$studentId = $_GET['student_id'] ?? ($_SESSION['student_id'] ?? 0);

if ($attemptId <= 0 && $studentId <= 0) {
    flash('error', 'Invalid request.');
    redirect('student_portal.php');
}

if ($attemptId > 0) {
    $stmt = $pdo->prepare('SELECT a.*, e.title AS exam_title, e.pass_mark, e.total_marks, e.show_results, s.name AS student_name, s.admission_no FROM online_exam_attempts a JOIN online_exams e ON e.id = a.exam_id JOIN students s ON s.id = a.student_id WHERE a.id = :id');
    $stmt->execute(['id' => $attemptId]);
    $attempt = $stmt->fetch();
    
    if (!$attempt) {
        flash('error', 'Result not found.');
        redirect('student_portal.php');
    }
    
    $canView = $attempt['student_id'] == $studentId || in_array(current_user()['role'] ?? '', ['admin', 'teacher', 'school_admin', 'super_admin'], true);
    if (!$canView) {
        flash('error', 'Access denied.');
        redirect('student_login.php');
    }
    
    if (!$attempt['show_results'] && !in_array(current_user()['role'] ?? '', ['admin', 'teacher', 'school_admin', 'super_admin'], true)) {
        flash('error', 'Results have not been released yet.');
        redirect('student_portal.php?student_id=' . $studentId);
    }
    
    $stmt = $pdo->prepare('SELECT a.*, q.question_text, q.question_type, q.marks, q.correct_answer FROM online_exam_answers a JOIN online_exam_questions q ON q.id = a.question_id WHERE a.attempt_id = :attempt_id ORDER BY q.question_order ASC, q.id ASC');
    $stmt->execute(['attempt_id' => $attemptId]);
    $answers = $stmt->fetchAll();
} else {
    flash('error', 'Invalid result request.');
    redirect('student_portal.php');
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="card">
    <div style="margin-bottom: 20px; padding-bottom: 16px; border-bottom: 2px solid #2563eb;">
        <h1 style="margin: 0; font-size: 22px; color: #172033;">Exam Results</h1>
        <p class="muted" style="margin: 4px 0 0 0; font-size: 14px;"><?= e($attempt['exam_title']) ?> • <?= e($attempt['student_name']) ?> (<?= e($attempt['admission_no']) ?>)</p>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 16px; margin-bottom: 24px;">
        <div style="background: #f8fafc; border-radius: 10px; padding: 16px; text-align: center; border: 1px solid #e2e8f0;">
            <p style="margin: 0; font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Score</p>
            <p style="margin: 8px 0 0 0; font-size: 28px; font-weight: 700; color: #2563eb;"><?= e($attempt['score'] ?? 0) ?></p>
            <p style="margin: 4px 0 0 0; font-size: 12px; color: #64748b;">/ <?= e($attempt['total_marks']) ?></p>
        </div>
        <div style="background: #f8fafc; border-radius: 10px; padding: 16px; text-align: center; border: 1px solid #e2e8f0;">
            <p style="margin: 0; font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Percentage</p>
            <p style="margin: 8px 0 0 0; font-size: 28px; font-weight: 700; color: <?= ($attempt['percentage'] ?? 0) >= $attempt['pass_mark'] ? '#16a34a' : '#dc2626' ?>;"><?= e($attempt['percentage'] ?? 0) ?>%</p>
        </div>
        <div style="background: #f8fafc; border-radius: 10px; padding: 16px; text-align: center; border: 1px solid #e2e8f0;">
            <p style="margin: 0; font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Result</p>
            <p style="margin: 8px 0 0 0; font-size: 20px; font-weight: 700; color: <?= $attempt['passed'] ? '#16a34a' : '#dc2626' ?>;">
                <?= $attempt['passed'] ? 'PASSED' : 'FAILED' ?>
            </p>
        </div>
        <div style="background: #f8fafc; border-radius: 10px; padding: 16px; text-align: center; border: 1px solid #e2e8f0;">
            <p style="margin: 0; font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Status</p>
            <p style="margin: 8px 0 0 0; font-size: 20px; font-weight: 700; color: #2563eb;">
                <?= e(ucfirst(str_replace('_', ' ', $attempt['status']))) ?>
            </p>
        </div>
    </div>

    <h2 style="margin: 24px 0 16px 0; font-size: 18px; color: #172033;"><i class="fa-solid fa-list-check"></i> Answer Review</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Question</th>
                    <th>Your Answer</th>
                    <th>Correct Answer</th>
                    <th>Marks</th>
                    <th>Result</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($answers as $a): ?>
                    <tr>
                        <td><?= e($a['question_id']) ?></td>
                        <td><?= e(substr($a['question_text'], 0, 150)) ?><?= strlen($a['question_text']) > 150 ? '...' : '' ?></td>
                        <td><?= e($a['answer_text'] ?? '-') ?></td>
                        <td><?= e($a['correct_answer'] ?? '-') ?></td>
                        <td><?= e($a['marks_obtained'] ?? 0) ?> / <?= e($a['marks']) ?></td>
                        <td>
                            <?php if ($a['is_correct']): ?>
                                <span class="badge badge-success"><i class="fa-solid fa-check"></i> Correct</span>
                            <?php elseif ($a['question_type'] === 'theory'): ?>
                                <span class="badge badge-warning"><i class="fa-solid fa-clock"></i> Pending</span>
                            <?php else: ?>
                                <span class="badge badge-danger"><i class="fa-solid fa-xmark"></i> Incorrect</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div style="margin-top: 24px;">
        <a href="student_portal.php?student_id=<?= e($studentId) ?>" class="button secondary"><i class="fa-solid fa-arrow-left"></i> Back to Portal</a>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
