<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'teacher', 'super_admin', 'school_admin']);

$message = '';
$error = '';

if (is_post()) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_competency') {
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $competency = $_POST['competency'] ?? '';
        $rating = $_POST['rating'] ?? '';
        $termId = $_POST['term_id'] ?? 0;
        
        if ($studentId > 0 && $competency && $rating) {
            $stmt = $pdo->prepare('INSERT INTO competency_assessments (student_id, subject_id, term_id, competency, rating) VALUES (:student_id, :subject_id, :term_id, :competency, :rating)');
            $stmt->execute([
                'student_id' => $studentId,
                'subject_id' => $subjectId,
                'term_id' => $termId,
                'competency' => $competency,
                'rating' => $rating
            ]);
            $message = 'Competency assessment recorded.';
        } else {
            $error = 'All fields are required.';
        }
    }
}

$stmt = $pdo->query('SELECT id, admission_no, name FROM students ORDER BY name ASC');
$students = $stmt->fetchAll();

$stmt = $pdo->query('SELECT id, name FROM subjects ORDER BY name ASC');
$subjects = $stmt->fetchAll();

$stmt = $pdo->query('SELECT * FROM assessment_terms ORDER BY created_at DESC');
$terms = $stmt->fetchAll();

$stmt = $pdo->query('SELECT ca.*, s.name AS student_name, sb.name AS subject_name, t.name AS term_name FROM competency_assessments ca JOIN students s ON s.id = ca.student_id JOIN subjects sb ON sb.id = ca.subject_id LEFT JOIN assessment_terms t ON t.id = ca.term_id ORDER BY ca.created_at DESC LIMIT 50');
$records = $stmt->fetchAll();
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-title">
    <h1><i class="fa-solid fa-brain"></i> Competency Assessment</h1>
    <div class="actions">
        <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
    </div>
</div>

<div class="grid">
    <div class="card">
        <h2>Record Competency</h2>
        <?php if ($message): ?>
            <div class="alert alert-success"><?= e($message) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="action" value="add_competency">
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
                    <i class="fa-solid fa-book"></i> Subject
                    <select name="subject_id" required>
                        <option value="">Select Subject</option>
                        <?php foreach ($subjects as $sub): ?>
                            <option value="<?= e($sub['id']) ?>"><?= e($sub['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    <i class="fa-solid fa-calendar-days"></i> Term
                    <select name="term_id">
                        <option value="">All Terms</option>
                        <?php foreach ($terms as $t): ?>
                            <option value="<?= e($t['id']) ?>"><?= e($t['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    <i class="fa-solid fa-certificate"></i> Competency
                    <select name="competency" required>
                        <option value="">Select Competency</option>
                        <option value="creativity">Creativity & Innovation</option>
                        <option value="critical_thinking">Critical Thinking & Problem Solving</option>
                        <option value="communication">Communication & Collaboration</option>
                        <option value="digital_literacy">Digital Literacy</option>
                    </select>
                </label>
                <label>
                    <i class="fa-solid fa-star"></i> Rating
                    <select name="rating" required>
                        <option value="BE">Beginning (BE)</option>
                        <option value="AP">Approaching Proficiency (AP)</option>
                        <option value="PR">Proficient (PR)</option>
                        <option value="EX">Exceeding Expectations (EX)</option>
                    </select>
                </label>
            </div>
            <button type="submit" style="margin-top: 16px;"><i class="fa-solid fa-plus"></i> Add Record</button>
        </form>
    </div>
    
    <div class="card">
        <h2>Recent Assessments</h2>
        <div class="table-wrap" style="max-height: 400px; overflow-y: auto;">
            <table>
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Subject</th>
                        <th>Competency</th>
                        <th>Rating</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($records as $r): ?>
                        <tr>
                            <td><?= e($r['student_name']) ?></td>
                            <td><?= e($r['subject_name']) ?></td>
                            <td><?= e(ucwords(str_replace('_', ' ', $r['competency']))) ?></td>
                            <td><span class="badge"><?= e($r['rating']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($records)): ?>
                        <tr><td colspan="4" class="muted">No records found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>