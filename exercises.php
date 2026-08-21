<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'teacher', 'super_admin', 'school_admin']);

$error = '';
$message = '';
$exercises = [];
$selectedExercise = null;
$exerciseId = $_GET['id'] ?? 0;
$submissions = [];

$stmt = $pdo->query('SELECT * FROM exercises ORDER BY created_at DESC');
$exercises = $stmt->fetchAll();

if ($exerciseId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM exercises WHERE id = :id');
    $stmt->execute(['id' => $exerciseId]);
    $selectedExercise = $stmt->fetch() ?: null;

    if ($selectedExercise) {
        $stmt = $pdo->prepare('SELECT es.*, s.name AS student_name, s.admission_no FROM exercise_submissions es JOIN students s ON s.id = es.student_id WHERE es.exercise_id = :exercise_id ORDER BY es.submitted_at DESC');
        $stmt->execute(['exercise_id' => $exerciseId]);
        $submissions = $stmt->fetchAll();
    }
}

if (is_post()) {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM exercises WHERE id = :id');
        $stmt->execute(['id' => $id]);
        flash('success', 'Exercise deleted.');
        redirect('exercises.php');
    } elseif ($action === 'grade') {
        $submissionId = (int) ($_POST['submission_id'] ?? 0);
        $marks = (float) ($_POST['marks_obtained'] ?? 0);
        $feedback = trim((string) ($_POST['feedback'] ?? ''));

        $stmt = $pdo->prepare('UPDATE exercise_submissions SET marks_obtained = :marks, feedback = :feedback, graded_at = NOW(), graded_by = :grader WHERE id = :id');
        $stmt->execute([
            'marks' => $marks,
            'feedback' => $feedback,
            'grader' => $_SESSION['user_id'] ?? null,
            'id' => $submissionId,
        ]);
        flash('success', 'Submission graded.');
        redirect('exercises.php?id=' . $exerciseId);
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $teacherId = (int) ($_SESSION['user_id'] ?? 0);
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $classId = (int) ($_POST['class_id'] ?? 0);
        $termId = !empty($_POST['term_id']) ? (int) $_POST['term_id'] : null;
        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $instructions = trim((string) ($_POST['instructions'] ?? ''));
        $totalMarks = (float) ($_POST['total_marks'] ?? 0);
        $duration = !empty($_POST['duration_minutes']) ? (int) $_POST['duration_minutes'] : null;
        $dueDate = (string) ($_POST['due_date'] ?? '');
        $status = (string) ($_POST['status'] ?? 'draft');

        if ($subjectId <= 0 || $classId <= 0 || $title === '' || $instructions === '' || $totalMarks <= 0) {
            $error = 'Subject, class, title, instructions, and total marks are required.';
        } else {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE exercises SET teacher_id = :teacher_id, subject_id = :subject_id, class_id = :class_id, term_id = :term_id, title = :title, description = :description, instructions = :instructions, total_marks = :total_marks, duration_minutes = :duration, due_date = :due_date, status = :status WHERE id = :id');
                $stmt->execute([
                    'teacher_id' => $teacherId,
                    'subject_id' => $subjectId,
                    'class_id' => $classId,
                    'term_id' => $termId,
                    'title' => $title,
                    'description' => $description,
                    'instructions' => $instructions,
                    'total_marks' => $totalMarks,
                    'duration' => $duration,
                    'due_date' => $dueDate ?: null,
                    'status' => $status,
                    'id' => $id,
                ]);
                flash('success', 'Exercise updated.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO exercises (teacher_id, subject_id, class_id, term_id, title, description, instructions, total_marks, duration_minutes, due_date, status) VALUES (:teacher_id, :subject_id, :class_id, :term_id, :title, :description, :instructions, :total_marks, :duration, :due_date, :status)');
                $stmt->execute([
                    'teacher_id' => $teacherId,
                    'subject_id' => $subjectId,
                    'class_id' => $classId,
                    'term_id' => $termId,
                    'title' => $title,
                    'description' => $description,
                    'instructions' => $instructions,
                    'total_marks' => $totalMarks,
                    'duration' => $duration,
                    'due_date' => $dueDate ?: null,
                    'status' => $status,
                ]);
                flash('success', 'Exercise created.');
            }
            redirect('exercises.php');
        }
    }
}

$terms = $pdo->query('SELECT * FROM assessment_terms ORDER BY created_at DESC')->fetchAll();
$subjects = $pdo->query('SELECT * FROM subjects ORDER BY name ASC')->fetchAll();
$classes = $pdo->query('SELECT * FROM classes ORDER BY name ASC, section ASC')->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-title">
    <h1><i class="fa-solid fa-dumbbell"></i> Exercises</h1>
    <div class="actions">
        <button type="button" class="button secondary" onclick="document.getElementById('exerciseModal').style.display='flex';"><i class="fa-solid fa-plus"></i> New Exercise</button>
    </div>
</div>

<?php if ($selectedExercise): ?>
    <div class="card" style="margin-top: 24px;">
        <h2><i class="fa-solid fa-list-check"></i> Submissions for: <?= e($selectedExercise['title']) ?></h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Admission No</th>
                        <th>Submitted</th>
                        <th>Marks Obtained</th>
                        <th>Feedback</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($submissions)): ?>
                        <tr><td colspan="6" class="muted">No submissions yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($submissions as $s): ?>
                            <tr>
                                <td><?= e($s['student_name']) ?></td>
                                <td><?= e($s['admission_no']) ?></td>
                                <td><?= e($s['submitted_at'] ? date('d M Y H:i', strtotime($s['submitted_at'])) : '-') ?></td>
                                <td><?= e($s['marks_obtained'] ?? '-') ?> / <?= e($selectedExercise['total_marks']) ?></td>
                                <td><?= e($s['feedback'] ?? '-') ?></td>
                                <td>
                                    <?php if (!$s['graded_at']): ?>
                                        <form method="post" style="display: inline;">
                                            <input type="hidden" name="action" value="grade">
                                            <input type="hidden" name="submission_id" value="<?= e($s['id']) ?>">
                                            <input type="number" name="marks_obtained" min="0" max="<?= e($selectedExercise['total_marks']) ?>" step="0.1" placeholder="Marks" style="width: 70px; padding: 4px;">
                                            <input type="text" name="feedback" placeholder="Feedback" style="width: 120px; padding: 4px;">
                                            <button type="submit" class="button success" style="padding: 4px 10px; font-size: 0.78rem;"><i class="fa-solid fa-check"></i></button>
                                        </form>
                                    <?php else: ?>
                                        <span class="badge badge-success">Graded</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <p style="margin-top: 16px;"><a href="exercises.php"><i class="fa-solid fa-arrow-left"></i> Back to Exercises</a></p>
    </div>
<?php else: ?>
    <div class="card" style="margin-top: 24px;">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Subject</th>
                        <th>Class</th>
                        <th>Total Marks</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($exercises)): ?>
                        <tr><td colspan="7" class="muted">No exercises yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($exercises as $e):
                            $subject = $pdo->prepare('SELECT name FROM subjects WHERE id = :id');
                            $subject->execute(['id' => $e['subject_id']]);
                            $subjectName = $subject->fetchColumn() ?: '-';
                            $class = $pdo->prepare('SELECT name, section FROM classes WHERE id = :id');
                            $class->execute(['id' => $e['class_id']]);
                            $classRow = $class->fetch();
                            $className = $classRow ? ($classRow['name'] . ' ' . ($classRow['section'] ?? '')) : '-';
                        ?>
                            <tr>
                                <td><strong><?= e($e['title']) ?></strong></td>
                                <td><?= e($subjectName) ?></td>
                                <td><?= e($className) ?></td>
                                <td><?= e($e['total_marks']) ?></td>
                                <td><?= e($e['due_date'] ? date('d M Y H:i', strtotime($e['due_date'])) : '-') ?></td>
                                <td><span class="badge badge-<?= $e['status'] === 'published' ? 'success' : ($e['status'] === 'closed' ? 'danger' : 'warning') ?>"><?= e(ucfirst($e['status'])) ?></span></td>
                                <td>
                                    <div class="actions">
                                        <a href="?id=<?= e($e['id']) ?>" class="button secondary" style="padding: 4px 10px; font-size: 0.78rem;"><i class="fa-solid fa-eye"></i> View</a>
                                        <form method="post" style="display: inline;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= e($e['id']) ?>">
                                            <button type="submit" class="button danger" style="padding: 4px 10px; font-size: 0.78rem;" onclick="return confirm('Delete this exercise?');"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div id="exerciseModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); align-items: center; justify-content: center; z-index: 1000;">
    <div class="card" style="max-width: 700px; width: 90%; margin: 0; position: relative; max-height: 90vh; overflow-y: auto;">
        <button type="button" onclick="this.closest('#exerciseModal').style.display='none';" style="position: absolute; top: 12px; right: 16px; background: none; border: none; font-size: 20px; cursor: pointer;">&times;</button>
        <h2><?= $selectedExercise ? 'Edit' : 'New' ?> Exercise</h2>
        <form method="post">
            <?php if ($selectedExercise): ?>
                <input type="hidden" name="id" value="<?= e($selectedExercise['id']) ?>">
            <?php endif; ?>
            <div class="form-grid">
                <label>
                    Subject
                    <select name="subject_id" required>
                        <option value="">Select Subject</option>
                        <?php foreach ($subjects as $s): ?>
                            <option value="<?= e($s['id']) ?>" <?= $selectedExercise && $selectedExercise['subject_id'] == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Class
                    <select name="class_id" required>
                        <option value="">Select Class</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= e($c['id']) ?>" <?= $selectedExercise && $selectedExercise['class_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?> <?= e($c['section'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Term
                    <select name="term_id">
                        <option value="">No Term</option>
                        <?php foreach ($terms as $t): ?>
                            <option value="<?= e($t['id']) ?>" <?= $selectedExercise && $selectedExercise['term_id'] == $t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?> (<?= e($t['academic_year']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Title
                    <input type="text" name="title" required value="<?= e($selectedExercise['title'] ?? '') ?>">
                </label>
                <label>
                    Description
                    <input type="text" name="description" value="<?= e($selectedExercise['description'] ?? '') ?>">
                </label>
                <label style="grid-column: 1 / -1;">
                    Instructions
                    <textarea name="instructions" rows="4" required><?= e($selectedExercise['instructions'] ?? '') ?></textarea>
                </label>
                <label>
                    Total Marks
                    <input type="number" name="total_marks" min="1" step="0.1" required value="<?= e($selectedExercise['total_marks'] ?? 10) ?>">
                </label>
                <label>
                    Duration (minutes)
                    <input type="number" name="duration_minutes" min="1" value="<?= e($selectedExercise['duration_minutes'] ?? '') ?>">
                </label>
                <label>
                    Due Date
                    <input type="datetime-local" name="due_date" value="<?= e($selectedExercise['due_date'] ?? '') ?>">
                </label>
                <label>
                    Status
                    <select name="status">
                        <option value="draft" <?= $selectedExercise && $selectedExercise['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                        <option value="published" <?= $selectedExercise && $selectedExercise['status'] === 'published' ? 'selected' : '' ?>>Published</option>
                        <option value="closed" <?= $selectedExercise && $selectedExercise['status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
                    </select>
                </label>
            </div>
            <button type="submit" style="margin-top: 16px;"><i class="fa-solid fa-save"></i> Save Exercise</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
