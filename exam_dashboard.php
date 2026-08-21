<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'teacher', 'super_admin', 'school_admin']);

$examId = (int) ($_GET['id'] ?? 0);

if ($examId <= 0) {
    flash('error', 'Exam not selected.');
    redirect('exams.php');
}

$stmt = $pdo->prepare('SELECT e.*, s.name AS subject_name, c.name AS class_name, u.full_name AS teacher_name FROM online_exams e JOIN subjects s ON s.id = e.subject_id JOIN classes c ON c.id = e.class_id JOIN users u ON u.id = e.teacher_id WHERE e.id = :id');
$stmt->execute(['id' => $examId]);
$exam = $stmt->fetch();

if (!$exam) {
    flash('error', 'Exam not found.');
    redirect('exams.php');
}

$stmt = $pdo->prepare('SELECT COUNT(*) as total, SUM(CASE WHEN status = "submitted" OR status = "graded" THEN 1 ELSE 0 END) as submitted, SUM(CASE WHEN status = "in_progress" THEN 1 ELSE 0 END) as in_progress, AVG(score) as avg_score, MAX(score) as max_score, MIN(score) as min_score, SUM(CASE WHEN passed = 1 THEN 1 ELSE 0 END) as passed, SUM(CASE WHEN passed = 0 THEN 1 ELSE 0 END) as failed FROM online_exam_attempts WHERE exam_id = :exam_id');
$stmt->execute(['exam_id' => $examId]);
$stats = $stmt->fetch();

$totalStudents = $stats['total'] ?? 0;
$submitted = $stats['submitted'] ?? 0;
$inProgress = $stats['in_progress'] ?? 0;
$notSubmitted = $totalStudents - $submitted;
$avgScore = $stats['avg_score'] ?? 0;
$maxScore = $stats['max_score'] ?? 0;
$minScore = $stats['min_score'] ?? 0;
$passed = $stats['passed'] ?? 0;
$failed = $stats['failed'] ?? 0;
$passRate = $submitted > 0 ? round(($passed / $submitted) * 100, 1) : 0;
$avgPercentage = $exam['total_marks'] > 0 ? round(($avgScore / $exam['total_marks']) * 100, 1) : 0;

$stmt = $pdo->prepare('SELECT a.*, s.name AS student_name, s.admission_no FROM online_exam_attempts a JOIN students s ON s.id = a.student_id WHERE a.exam_id = :exam_id ORDER BY a.score DESC, a.submitted_at ASC');
$stmt->execute(['exam_id' => $examId]);
$attempts = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT q.*, COUNT(a.id) as attempt_count, SUM(CASE WHEN a.is_correct = 1 THEN 1 ELSE 0 END) as correct_count FROM online_exam_questions q LEFT JOIN online_exam_answers a ON a.question_id = q.id LEFT JOIN online_exam_attempts at ON at.id = a.attempt_id AND at.status IN ("submitted", "graded") WHERE q.exam_id = :exam_id GROUP BY q.id ORDER BY q.question_order ASC, q.id ASC');
$stmt->execute(['exam_id' => $examId]);
$questionStats = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-title">
    <h1><i class="fa-solid fa-chart-column"></i> Exam Dashboard: <?= e($exam['title']) ?></h1>
    <div class="actions">
        <a href="exams.php?id=<?= e($examId) ?>" class="button secondary"><i class="fa-solid fa-pen"></i> Edit Exam</a>
        <a href="exams.php" class="button secondary"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>
</div>

<div class="card">
    <p class="muted" style="margin: 0; font-size: 14px;">
        <?= e($exam['subject_name']) ?> • <?= e($exam['class_name']) ?> • <?= e($exam['teacher_name']) ?> • <?= e($exam['duration_minutes']) ?> mins
    </p>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 24px;">
    <div class="card" style="margin: 0; text-align: center;">
        <p style="margin: 0; font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Total Students</p>
        <p style="margin: 8px 0 0 0; font-size: 32px; font-weight: 700; color: #2563eb;"><?= e($totalStudents) ?></p>
    </div>
    <div class="card" style="margin: 0; text-align: center;">
        <p style="margin: 0; font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Submitted</p>
        <p style="margin: 8px 0 0 0; font-size: 32px; font-weight: 700; color: #16a34a;"><?= e($submitted) ?></p>
    </div>
    <div class="card" style="margin: 0; text-align: center;">
        <p style="margin: 0; font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Not Submitted</p>
        <p style="margin: 8px 0 0 0; font-size: 32px; font-weight: 700; color: #dc2626;"><?= e($notSubmitted) ?></p>
    </div>
    <div class="card" style="margin: 0; text-align: center;">
        <p style="margin: 0; font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Average Score</p>
        <p style="margin: 8px 0 0 0; font-size: 32px; font-weight: 700; color: #2563eb;"><?= e($avgPercentage) ?>%</p>
    </div>
    <div class="card" style="margin: 0; text-align: center;">
        <p style="margin: 0; font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Pass Rate</p>
        <p style="margin: 8px 0 0 0; font-size: 32px; font-weight: 700; color: #16a34a;"><?= e($passRate) ?>%</p>
    </div>
    <div class="card" style="margin: 0; text-align: center;">
        <p style="margin: 0; font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Highest Score</p>
        <p style="margin: 8px 0 0 0; font-size: 32px; font-weight: 700; color: #16a34a;"><?= e($maxScore) ?></p>
    </div>
    <div class="card" style="margin: 0; text-align: center;">
        <p style="margin: 0; font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Lowest Score</p>
        <p style="margin: 8px 0 0 0; font-size: 32px; font-weight: 700; color: #dc2626;"><?= e($minScore) ?></p>
    </div>
</div>

<div class="card" style="margin-top: 24px;">
    <h2><i class="fa-solid fa-users"></i> Student Results</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Admission No</th>
                    <th>Score</th>
                    <th>Percentage</th>
                    <th>Passed</th>
                    <th>Status</th>
                    <th>Submitted</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($attempts)): ?>
                    <tr><td colspan="7" class="muted">No students have taken this exam yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($attempts as $a): ?>
                        <tr>
                            <td><strong><?= e($a['student_name']) ?></strong></td>
                            <td><?= e($a['admission_no']) ?></td>
                            <td><?= e($a['score'] ?? '-') ?> / <?= e($exam['total_marks']) ?></td>
                            <td><?= e($a['percentage'] ?? '-') ?>%</td>
                            <td>
                                <?php if ($a['passed'] === null): ?>
                                    <span class="muted">-</span>
                                <?php elseif ($a['passed']): ?>
                                    <span class="badge badge-success">Passed</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Failed</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge badge-<?= $a['status'] === 'graded' ? 'success' : ($a['status'] === 'submitted' ? 'warning' : 'primary') ?>"><?= e(ucfirst($a['status'])) ?></span></td>
                            <td><?= e($a['submitted_at'] ? date('d M Y H:i', strtotime($a['submitted_at'])) : '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card" style="margin-top: 24px;">
    <h2><i class="fa-solid fa-circle-question"></i> Question Analysis</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Question</th>
                    <th>Type</th>
                    <th>Marks</th>
                    <th>Attempted</th>
                    <th>Correct</th>
                    <th>Accuracy</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($questionStats as $q): ?>
                    <?php 
                    $accuracy = $q['attempt_count'] > 0 ? round(($q['correct_count'] / $q['attempt_count']) * 100, 1) : 0;
                    ?>
                    <tr>
                        <td><?= e($q['question_order']) ?></td>
                        <td><?= e(substr($q['question_text'], 0, 100)) ?><?= strlen($q['question_text']) > 100 ? '...' : '' ?></td>
                        <td><span class="badge badge-secondary"><?= e(ucfirst(str_replace('_', ' ', $q['question_type']))) ?></span></td>
                        <td><?= e($q['marks']) ?></td>
                        <td><?= e($q['attempt_count']) ?></td>
                        <td><?= e($q['correct_count']) ?></td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <div style="flex: 1; height: 8px; background: #e2e8f0; border-radius: 4px; overflow: hidden;">
                                    <div style="width: <?= e($accuracy) ?>%; height: 100%; background: <?= $accuracy >= 70 ? '#16a34a' : ($accuracy >= 40 ? '#f59e0b' : '#dc2626') ?>;"></div>
                                </div>
                                <span style="font-size: 13px; font-weight: 600; color: #64748b;"><?= e($accuracy) ?>%</span>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
