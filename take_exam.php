<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

$studentId = $_GET['student_id'] ?? ($_SESSION['student_id'] ?? 0);
$examId = (int) ($_GET['exam_id'] ?? 0);

if ($studentId <= 0 || $examId <= 0) {
    flash('error', 'Invalid request.');
    redirect('student_portal.php');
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

$stmt = $pdo->prepare('SELECT e.*, s.name AS subject_name, u.full_name AS teacher_name FROM online_exams e JOIN subjects s ON s.id = e.subject_id JOIN users u ON u.id = e.teacher_id WHERE e.id = :id AND e.class_id = :class_id AND e.status = "published"');
$stmt->execute(['id' => $examId, 'class_id' => $student['class_id']]);
$exam = $stmt->fetch();

if (!$exam) {
    flash('error', 'Exam not found or not available for your class.');
    redirect('student_portal.php?student_id=' . $studentId);
}

if ($exam['start_time'] && strtotime($exam['start_time']) > time()) {
    flash('error', 'This exam has not started yet.');
    redirect('student_portal.php?student_id=' . $studentId);
}

if ($exam['end_time'] && strtotime($exam['end_time']) < time()) {
    flash('error', 'This exam has ended.');
    redirect('student_portal.php?student_id=' . $studentId);
}

$stmt = $pdo->prepare('SELECT * FROM online_exam_attempts WHERE exam_id = :exam_id AND student_id = :student_id AND status != "timeout" ORDER BY created_at DESC LIMIT 1');
$stmt->execute(['exam_id' => $examId, 'student_id' => $studentId]);
$attempt = $stmt->fetch();

if (!$attempt) {
    $stmt = $pdo->prepare('INSERT INTO online_exam_attempts (exam_id, student_id, start_time, status) VALUES (:exam_id, :student_id, NOW(), "in_progress")');
    $stmt->execute(['exam_id' => $examId, 'student_id' => $studentId]);
    $attemptId = (int) $pdo->lastInsertId();
} else {
    $attemptId = (int) $attempt['id'];
}

if (is_post()) {
    $action = (string) ($_POST['action'] ?? '');
    
    if ($action === 'submit') {
        $stmt = $pdo->prepare('UPDATE online_exam_attempts SET submitted_at = NOW(), status = "submitted" WHERE id = :id AND status = "in_progress"');
        $stmt->execute(['id' => $attemptId]);
        
        $stmt = $pdo->prepare('SELECT q.* FROM online_exam_questions q WHERE q.exam_id = :exam_id ORDER BY q.question_order ASC, q.id ASC');
        $stmt->execute(['exam_id' => $examId]);
        $questions = $stmt->fetchAll();
        
        $totalScore = 0;
        $totalMarks = 0;
        foreach ($questions as $q) {
            $totalMarks += $q['marks'];
            $answerText = trim((string) ($_POST['answer_' . $q['id']] ?? ''));
            $isCorrect = false;
            $marksObtained = 0;
            
            if ($q['question_type'] === 'mcq' || $q['question_type'] === 'true_false') {
                if ($answerText !== '' && $q['correct_answer'] !== null) {
                    $isCorrect = strcasecmp($answerText, $q['correct_answer']) === 0;
                    $marksObtained = $isCorrect ? $q['marks'] : 0;
                }
            } else {
                $marksObtained = 0;
            }
            
            $totalScore += $marksObtained;
            
            $stmt = $pdo->prepare('INSERT INTO online_exam_answers (attempt_id, question_id, answer_text, is_correct, marks_obtained) VALUES (:attempt_id, :question_id, :answer_text, :is_correct, :marks_obtained) ON DUPLICATE KEY UPDATE answer_text = :answer_text, is_correct = :is_correct, marks_obtained = :marks_obtained');
            $stmt->execute([
                'attempt_id' => $attemptId,
                'question_id' => $q['id'],
                'answer_text' => $answerText,
                'is_correct' => $isCorrect ? 1 : 0,
                'marks_obtained' => $marksObtained,
            ]);
        }
        
        $percentage = $totalMarks > 0 ? round(($totalScore / $totalMarks) * 100, 2) : 0;
        $passed = $percentage >= $exam['pass_mark'];
        
        $stmt = $pdo->prepare('UPDATE online_exam_attempts SET score = :score, percentage = :percentage, passed = :passed, status = "graded" WHERE id = :id');
        $stmt->execute([
            'score' => $totalScore,
            'percentage' => $percentage,
            'passed' => $passed ? 1 : 0,
            'id' => $attemptId,
        ]);
        
        flash('success', 'Exam submitted successfully!');
        redirect('exam_results.php?attempt_id=' . $attemptId);
        exit;
    }
}

$stmt = $pdo->prepare('SELECT q.*, a.answer_text, a.marks_obtained FROM online_exam_questions q LEFT JOIN online_exam_answers a ON a.question_id = q.id AND a.attempt_id = :attempt_id WHERE q.exam_id = :exam_id ORDER BY q.question_order ASC, q.id ASC');
$stmt->execute(['exam_id' => $examId, 'attempt_id' => $attemptId]);
$questions = $stmt->fetchAll();

if ($exam['randomize_questions']) {
    shuffle($questions);
}

foreach ($questions as $index => $q) {
    $questions[$index]['question_order'] = $index + 1;
    if ($q['options']) {
        $options = json_decode($q['options'], true);
        if ($exam['randomize_answers']) {
            shuffle($options);
        }
        $questions[$index]['options'] = $options;
    }
}

$startTime = $attempt['start_time'] ?? date('Y-m-d H:i:s');
$endTime = date('Y-m-d H:i:s', strtotime($startTime . ' + ' . $exam['duration_minutes'] . ' minutes'));
$timeRemaining = max(0, strtotime($endTime) - time());

require_once __DIR__ . '/includes/header.php';
?>
<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 2px solid #2563eb;">
        <div>
            <h1 style="margin: 0; font-size: 22px; color: #172033;"><?= e($exam['title']) ?></h1>
            <p class="muted" style="margin: 4px 0 0 0; font-size: 14px;">
                <?= e($exam['subject_name']) ?> • <?= e($exam['teacher_name']) ?> • <?= e($exam['duration_minutes']) ?> minutes
            </p>
        </div>
        <div style="text-align: right;">
            <p style="margin: 0; font-size: 14px;"><strong>Time Remaining:</strong></p>
            <p id="timer" style="margin: 4px 0 0 0; font-size: 24px; font-weight: 700; color: #2563eb; font-family: monospace;"><?= gmdate('H:i:s', $timeRemaining) ?></p>
        </div>
    </div>

    <div style="background: #f8fafc; border-radius: 10px; padding: 16px; margin-bottom: 20px;">
        <h3 style="margin: 0 0 8px 0; font-size: 16px; color: #172033;"><i class="fa-solid fa-circle-info"></i> Instructions</h3>
        <p style="margin: 0; font-size: 14px; line-height: 1.7;"><?= nl2br(e($exam['description'] ?? 'Answer all questions and submit before time runs out. The exam will auto-submit when the timer expires.')) ?></p>
        <p class="muted" style="margin: 8px 0 0 0; font-size: 13px;">Pass Mark: <?= e($exam['pass_mark']) ?>% • Total Marks: <?= e($exam['total_marks']) ?> • Questions: <?= count($questions) ?></p>
    </div>

    <form method="post" id="examForm">
        <input type="hidden" name="action" value="submit">
        <?php foreach ($questions as $q): ?>
            <div style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px; margin-bottom: 16px; background: #fff;">
                <div style="display: flex; justify-content: space-between; align-items: start; gap: 8px; margin-bottom: 12px;">
                    <strong style="font-size: 15px; color: #172033;">Q<?= e($q['question_order']) ?>. <?= e($q['question_text']) ?></strong>
                    <span class="badge" style="background: #e0f2fe; color: #075985;"><?= e($q['marks']) ?> mark<?= $q['marks'] > 1 ? 's' : '' ?></span>
                </div>
                <?php if ($q['question_image']): ?>
                    <img src="<?= e($q['question_image']) ?>" alt="Question image" style="max-width: 100%; max-height: 300px; border-radius: 8px; margin-bottom: 12px; border: 1px solid #e2e8f0;">
                <?php endif; ?>
                <?php if ($q['question_type'] === 'mcq' && $q['options']): ?>
                    <?php foreach ($q['options'] as $opt): ?>
                        <label style="display: flex; align-items: center; gap: 8px; padding: 10px; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 8px; cursor: pointer; transition: all 0.2s;">
                            <input type="radio" name="answer_<?= e($q['id']) ?>" value="<?= e($opt) ?>" required style="width: 18px; height: 18px; accent-color: #2563eb;">
                            <span style="font-size: 14px;"><?= e($opt) ?></span>
                        </label>
                    <?php endforeach; ?>
                <?php elseif ($q['question_type'] === 'true_false'): ?>
                    <label style="display: flex; align-items: center; gap: 8px; padding: 10px; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 8px; cursor: pointer;">
                        <input type="radio" name="answer_<?= e($q['id']) ?>" value="True" required style="width: 18px; height: 18px; accent-color: #2563eb;">
                        <span style="font-size: 14px;">True</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 8px; padding: 10px; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 8px; cursor: pointer;">
                        <input type="radio" name="answer_<?= e($q['id']) ?>" value="False" required style="width: 18px; height: 18px; accent-color: #2563eb;">
                        <span style="font-size: 14px;">False</span>
                    </label>
                <?php elseif ($q['question_type'] === 'short_answer'): ?>
                    <input type="text" name="answer_<?= e($q['id']) ?>" required placeholder="Type your answer..." style="width: 100%; padding: 12px; border: 1px solid #cbd5e0; border-radius: 8px; font-size: 14px;">
                <?php else: ?>
                    <textarea name="answer_<?= e($q['id']) ?>" rows="6" required placeholder="Write your essay answer here..." style="width: 100%; padding: 12px; border: 1px solid #cbd5e0; border-radius: 8px; font-size: 14px; resize: vertical; font-family: inherit;"></textarea>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        
        <div style="display: flex; gap: 12px; flex-wrap: wrap; margin-top: 20px;">
            <button type="submit" class="button" onclick="return confirm('Are you sure you want to submit? This action cannot be undone.');"><i class="fa-solid fa-paper-plane"></i> Submit Exam</button>
            <a href="student_portal.php?student_id=<?= e($studentId) ?>" class="button secondary" onclick="return confirm('Leaving now will submit your exam automatically. Are you sure?');"><i class="fa-solid fa-arrow-left"></i> Exit (Submit)</a>
        </div>
    </form>
</div>

<script>
const timeRemaining = <?= $timeRemaining ?>;
const timerEl = document.getElementById('timer');

function updateTimer() {
    if (timeRemaining <= 0) {
        timerEl.textContent = '00:00:00';
        timerEl.style.color = '#dc2626';
        document.getElementById('examForm').submit();
        return;
    }
    
    const hours = Math.floor(timeRemaining / 3600);
    const minutes = Math.floor((timeRemaining % 3600) / 60);
    const seconds = timeRemaining % 60;
    
    timerEl.textContent = String(hours).padStart(2, '0') + ':' + String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
    
    if (timeRemaining <= 60) {
        timerEl.style.color = '#dc2626';
    } else if (timeRemaining <= 300) {
        timerEl.style.color = '#f59e0b';
    }
}

setInterval(function() {
    timeRemaining--;
    updateTimer();
}, 1000);

window.addEventListener('beforeunload', function(e) {
    if (timeRemaining > 0) {
        e.preventDefault();
        e.returnValue = 'Your exam will be submitted. Are you sure?';
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
