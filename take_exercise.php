<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

$studentId = $_GET['student_id'] ?? ($_SESSION['student_id'] ?? 0);
$exerciseId = (int) ($_GET['exercise_id'] ?? 0);

if ($studentId <= 0 || $exerciseId <= 0) {
    flash('error', 'Invalid request.');
    redirect('student_portal.php?student_id=' . $studentId);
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

$stmt = $pdo->prepare('SELECT e.*, sub.name AS subject_name, u.full_name AS teacher_name FROM exercises e JOIN subjects sub ON sub.id = e.subject_id JOIN users u ON u.id = e.teacher_id WHERE e.id = :id AND e.class_id = :class_id AND e.status = "published"');
$stmt->execute(['id' => $exerciseId, 'class_id' => $student['class_id']]);
$exercise = $stmt->fetch();

if (!$exercise) {
    flash('error', 'Exercise not found or not available.');
    redirect('student_portal.php?student_id=' . $studentId);
}

$stmt = $pdo->prepare('SELECT * FROM exercise_submissions WHERE exercise_id = :exercise_id AND student_id = :student_id');
$stmt->execute(['exercise_id' => $exerciseId, 'student_id' => $studentId]);
$existingSubmission = $stmt->fetch();

if (is_post() && !$existingSubmission) {
    $submissionText = trim((string) ($_POST['submission_text'] ?? ''));
    if ($submissionText === '') {
        flash('error', 'Please provide your answer before submitting.');
    } else {
        $stmt = $pdo->prepare('INSERT INTO exercise_submissions (exercise_id, student_id, submission_text, submitted_at) VALUES (:exercise_id, :student_id, :submission_text, NOW())');
        $stmt->execute([
            'exercise_id' => $exerciseId,
            'student_id' => $studentId,
            'submission_text' => $submissionText,
        ]);
        flash('success', 'Exercise submitted successfully!');
        redirect('student_portal.php?student_id=' . $studentId);
    }
}

if ($existingSubmission) {
    flash('info', 'You have already submitted this exercise.');
    redirect('student_portal.php?student_id=' . $studentId);
}

$isOverdue = $exercise['due_date'] && strtotime($exercise['due_date']) < time();
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>
<div class="card">
    <div style="margin-bottom: 20px; padding-bottom: 16px; border-bottom: 2px solid #2563eb;">
        <h1 style="margin: 0; font-size: 22px; color: #172033;"><?= e($exercise['title']) ?></h1>
        <p class="muted" style="margin: 4px 0 0 0; font-size: 14px;">
            <?= e($exercise['subject_name']) ?> • <?= e($exercise['teacher_name']) ?> • Due: <?= e(date('d M Y H:i', strtotime($exercise['due_date']))) ?>
            <?php if ($isOverdue): ?>
                <span style="color: #dc2626; font-weight: 600;">(OVERDUE)</span>
            <?php endif; ?>
        </p>
    </div>

    <?php if ($isOverdue): ?>
        <div class="alert alert-error">
            <strong><i class="fa-solid fa-triangle-exclamation"></i> This exercise is overdue.</strong><br>
            The due date has passed. Please contact your teacher if you need an extension.
        </div>
    <?php endif; ?>

    <div style="background: #f8fafc; border-radius: 10px; padding: 16px; margin-bottom: 20px;">
        <h3 style="margin: 0 0 12px 0; font-size: 16px; color: #172033;"><i class="fa-solid fa-list-check"></i> Instructions</h3>
        <p style="margin: 0; font-size: 14px; line-height: 1.7;"><?= nl2br(e($exercise['instructions'])) ?></p>
        <?php if ($exercise['description']): ?>
            <p style="margin: 12px 0 0 0; font-size: 14px; color: #64748b;"><strong>Description:</strong> <?= nl2br(e($exercise['description'])) ?></p>
        <?php endif; ?>
        <p class="muted" style="margin: 12px 0 0 0; font-size: 13px;">
            <strong>Total Marks:</strong> <?= e($exercise['total_marks']) ?>
            <?php if ($exercise['duration_minutes']): ?>
                • <strong>Duration:</strong> <?= e($exercise['duration_minutes']) ?> minutes
            <?php endif; ?>
        </p>
    </div>

    <?php if (!$isOverdue): ?>
        <form method="post">
            <label style="font-weight: 600; font-size: 14px; display: block; margin-bottom: 8px; color: #172033;">
                Your Answer
            </label>
            <textarea name="submission_text" rows="8" required placeholder="Type your answer here..." style="width: 100%; padding: 12px; border: 1px solid #cbd5e0; border-radius: 10px; font-size: 14px; line-height: 1.6; resize: vertical; font-family: inherit;"></textarea>
            <div style="margin-top: 16px; display: flex; gap: 12px; flex-wrap: wrap;">
                <button type="submit" class="button"><i class="fa-solid fa-paper-plane"></i> Submit Exercise</button>
                <a href="student_portal.php?student_id=<?= e($studentId) ?>" class="button secondary"><i class="fa-solid fa-arrow-left"></i> Back to Portal</a>
            </div>
        </form>
    <?php else: ?>
        <a href="student_portal.php?student_id=<?= e($studentId) ?>" class="button secondary"><i class="fa-solid fa-arrow-left"></i> Back to Portal</a>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
