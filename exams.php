<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'teacher', 'super_admin', 'school_admin']);

$error = '';
$message = '';
$exams = [];
$selectedExam = null;
$examId = $_GET['id'] ?? 0;

$stmt = $pdo->query('SELECT e.*, s.name AS subject_name, c.name AS class_name, u.full_name AS teacher_name FROM online_exams e JOIN subjects s ON s.id = e.subject_id JOIN classes c ON c.id = e.class_id JOIN users u ON u.id = e.teacher_id ORDER BY e.created_at DESC');
$exams = $stmt->fetchAll();

if ($examId > 0) {
    $stmt = $pdo->prepare('SELECT e.*, s.name AS subject_name, c.name AS class_name FROM online_exams e JOIN subjects s ON s.id = e.subject_id JOIN classes c ON c.id = e.class_id WHERE e.id = :id');
    $stmt->execute(['id' => $examId]);
    $selectedExam = $stmt->fetch() ?: null;
}

if (is_post()) {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM online_exams WHERE id = :id');
        $stmt->execute(['id' => $id]);
        flash('success', 'Exam deleted.');
        redirect('exams.php');
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $teacherId = (int) ($_SESSION['user_id'] ?? 0);
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $classId = (int) ($_POST['class_id'] ?? 0);
        $termId = !empty($_POST['term_id']) ? (int) $_POST['term_id'] : null;
        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $duration = (int) ($_POST['duration_minutes'] ?? 60);
        $passMark = (float) ($_POST['pass_mark'] ?? 50);
        $totalMarks = (float) ($_POST['total_marks'] ?? 100);
        $startTime = (string) ($_POST['start_time'] ?? '');
        $endTime = (string) ($_POST['end_time'] ?? '');
        $status = (string) ($_POST['status'] ?? 'draft');
        $randomizeQuestions = isset($_POST['randomize_questions']) ? 1 : 0;
        $randomizeAnswers = isset($_POST['randomize_answers']) ? 1 : 0;
        $showResults = isset($_POST['show_results']) ? 1 : 0;
        $maxAttempts = (int) ($_POST['max_attempts'] ?? 1);

        if ($subjectId <= 0 || $classId <= 0 || $title === '' || $duration <= 0) {
            $error = 'Subject, class, title, and valid duration are required.';
        } else {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE online_exams SET subject_id = :subject_id, class_id = :class_id, term_id = :term_id, title = :title, description = :description, duration_minutes = :duration, pass_mark = :pass_mark, total_marks = :total_marks, start_time = :start_time, end_time = :end_time, status = :status, randomize_questions = :randomize_questions, randomize_answers = :randomize_answers, show_results = :show_results, max_attempts = :max_attempts WHERE id = :id');
                $stmt->execute([
                    'subject_id' => $subjectId,
                    'class_id' => $classId,
                    'term_id' => $termId,
                    'title' => $title,
                    'description' => $description,
                    'duration' => $duration,
                    'pass_mark' => $passMark,
                    'total_marks' => $totalMarks,
                    'start_time' => $startTime ?: null,
                    'end_time' => $endTime ?: null,
                    'status' => $status,
                    'randomize_questions' => $randomizeQuestions,
                    'randomize_answers' => $randomizeAnswers,
                    'show_results' => $showResults,
                    'max_attempts' => $maxAttempts,
                    'id' => $id,
                ]);
                flash('success', 'Exam updated.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO online_exams (subject_id, class_id, term_id, teacher_id, title, description, duration_minutes, pass_mark, total_marks, start_time, end_time, status, randomize_questions, randomize_answers, show_results, max_attempts) VALUES (:subject_id, :class_id, :term_id, :teacher_id, :title, :description, :duration, :pass_mark, :total_marks, :start_time, :end_time, :status, :randomize_questions, :randomize_answers, :show_results, :max_attempts)');
                $stmt->execute([
                    'subject_id' => $subjectId,
                    'class_id' => $classId,
                    'term_id' => $termId,
                    'teacher_id' => $teacherId,
                    'title' => $title,
                    'description' => $description,
                    'duration' => $duration,
                    'pass_mark' => $passMark,
                    'total_marks' => $totalMarks,
                    'start_time' => $startTime ?: null,
                    'end_time' => $endTime ?: null,
                    'status' => $status,
                    'randomize_questions' => $randomizeQuestions,
                    'randomize_answers' => $randomizeAnswers,
                    'show_results' => $showResults,
                    'max_attempts' => $maxAttempts,
                ]);
                $examId = (int) $pdo->lastInsertId();
                flash('success', 'Exam created. Now add questions.');
                redirect('exams.php?id=' . $examId);
            }
            redirect('exams.php');
        }
    }
}

if (is_post() && isset($_POST['action']) && $_POST['action'] === 'add_question') {
    $examId = (int) ($_POST['exam_id'] ?? 0);
    $questionText = trim((string) ($_POST['question_text'] ?? ''));
    $questionType = (string) ($_POST['question_type'] ?? 'mcq');
    $options = trim((string) ($_POST['options'] ?? ''));
    $correctAnswer = trim((string) ($_POST['correct_answer'] ?? ''));
    $marks = (float) ($_POST['marks'] ?? 1);
    $questionImage = null;

    if ($examId <= 0 || $questionText === '' || $marks <= 0) {
        flash('error', 'Question text and marks are required.');
    } else {
        $optionsJson = null;
        if (in_array($questionType, ['mcq', 'true_false'], true) && $options !== '') {
            $optionsArray = array_values(array_filter(array_map('trim', explode("\n", $options)), function($line) { return $line !== ''; }));
            if ($questionType === 'true_false') {
                $optionsArray = ['True', 'False'];
            }
            $optionsJson = json_encode($optionsArray);
        }

        if (!empty($_FILES['question_image']['tmp_name'])) {
            $uploadDir = __DIR__ . '/uploads/exam_images/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $ext = strtolower(pathinfo($_FILES['question_image']['name'], PATHINFO_EXTENSION));
            $filename = 'exam_' . $examId . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['question_image']['tmp_name'], $uploadDir . $filename)) {
                $questionImage = 'uploads/exam_images/' . $filename;
            }
        }

        $stmt = $pdo->prepare('INSERT INTO online_exam_questions (exam_id, question_text, question_image, question_type, options, correct_answer, marks, question_order) VALUES (:exam_id, :question_text, :question_image, :question_type, :options, :correct_answer, :marks, :question_order)');
        $stmt->execute([
            'exam_id' => $examId,
            'question_text' => $questionText,
            'question_image' => $questionImage,
            'question_type' => $questionType,
            'options' => $optionsJson,
            'correct_answer' => $correctAnswer,
            'marks' => $marks,
            'question_order' => 0,
        ]);
        flash('success', 'Question added.');
        redirect('exams.php?id=' . $examId);
    }
}

if (is_post() && isset($_POST['action']) && $_POST['action'] === 'delete_question') {
    $questionId = (int) ($_POST['question_id'] ?? 0);
    $examId = (int) ($_POST['exam_id'] ?? 0);
    if ($questionId > 0) {
        $stmt = $pdo->prepare('DELETE FROM online_exam_questions WHERE id = :id');
        $stmt->execute(['id' => $questionId]);
        flash('success', 'Question deleted.');
    }
    redirect('exams.php?id=' . $examId);
}

$terms = $pdo->query('SELECT * FROM assessment_terms ORDER BY created_at DESC')->fetchAll();
$subjects = $pdo->query('SELECT * FROM subjects ORDER BY name ASC')->fetchAll();
$classes = $pdo->query('SELECT * FROM classes ORDER BY name ASC, section ASC')->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-title">
    <h1><i class="fa-solid fa-file-pen"></i> Online Exams</h1>
    <div class="actions">
        <button type="button" class="button secondary" onclick="document.getElementById('examModal').style.display='flex';"><i class="fa-solid fa-plus"></i> New Exam</button>
    </div>
</div>

<?php if ($selectedExam): 
    $stmt = $pdo->prepare('SELECT * FROM online_exam_questions WHERE exam_id = :exam_id ORDER BY question_order ASC, id ASC');
    $stmt->execute(['exam_id' => $selectedExam['id']]);
    $questions = $stmt->fetchAll();
?>
    <div class="card" style="margin-top: 24px;">
        <h2><i class="fa-solid fa-list-check"></i> Questions: <?= e($selectedExam['title']) ?></h2>
        <p class="muted"><?= e($selectedExam['subject_name']) ?> • <?= e($selectedExam['class_name']) ?> • <?= e($selectedExam['duration_minutes']) ?> mins • Pass: <?= e($selectedExam['pass_mark']) ?>%</p>
        
        <div style="margin-bottom: 16px;">
            <button type="button" class="button secondary" onclick="document.getElementById('questionModal').style.display='flex';"><i class="fa-solid fa-plus"></i> Add Question</button>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Question</th>
                        <th>Type</th>
                        <th>Marks</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($questions)): ?>
                        <tr><td colspan="5" class="muted">No questions yet. Add your first question.</td></tr>
                    <?php else: ?>
                        <?php foreach ($questions as $q): ?>
                            <tr>
                                <td><?= e($q['question_order']) ?></td>
                                <td><?= e(substr($q['question_text'], 0, 100)) ?><?= strlen($q['question_text']) > 100 ? '...' : '' ?></td>
                                <td><span class="badge badge-<?= $q['question_type'] === 'mcq' ? 'primary' : ($q['question_type'] === 'true_false' ? 'warning' : ($q['question_type'] === 'theory' ? 'danger' : 'success')) ?>"><?= e(ucfirst(str_replace('_', ' ', $q['question_type']))) ?></span></td>
                                <td><?= e($q['marks']) ?></td>
                                <td>
                                    <form method="post" style="display: inline;">
                                        <input type="hidden" name="action" value="delete_question">
                                        <input type="hidden" name="question_id" value="<?= e($q['id']) ?>">
                                        <input type="hidden" name="exam_id" value="<?= e($selectedExam['id']) ?>">
                                        <button type="submit" class="button danger" style="padding: 4px 10px; font-size: 0.78rem;" onclick="return confirm('Delete this question?');"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <p style="margin-top: 16px;"><a href="exams.php"><i class="fa-solid fa-arrow-left"></i> Back to Exams</a></p>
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
                        <th>Duration</th>
                        <th>Pass Mark</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($exams)): ?>
                        <tr><td colspan="7" class="muted">No exams created yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($exams as $exam): ?>
                            <tr>
                                <td><strong><?= e($exam['title']) ?></strong></td>
                                <td><?= e($exam['subject_name']) ?></td>
                                <td><?= e($exam['class_name']) ?></td>
                                <td><?= e($exam['duration_minutes']) ?> mins</td>
                                <td><?= e($exam['pass_mark']) ?>%</td>
                                <td><span class="badge badge-<?= $exam['status'] === 'published' ? 'success' : ($exam['status'] === 'draft' ? 'warning' : 'danger') ?>"><?= e(ucfirst($exam['status'])) ?></span></td>
                                <td>
                                    <div class="actions">
                                        <a href="?id=<?= e($exam['id']) ?>" class="button secondary" style="padding: 4px 10px; font-size: 0.78rem;"><i class="fa-solid fa-pen"></i> Edit</a>
                                        <a href="exam_dashboard.php?id=<?= e($exam['id']) ?>" class="button secondary" style="padding: 4px 10px; font-size: 0.78rem;"><i class="fa-solid fa-chart-column"></i> Analytics</a>
                                        <form method="post" style="display: inline;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= e($exam['id']) ?>">
                                            <button type="submit" class="button danger" style="padding: 4px 10px; font-size: 0.78rem;" onclick="return confirm('Delete this exam?');"><i class="fa-solid fa-trash"></i></button>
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

<div id="examModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); align-items: center; justify-content: center; z-index: 1000;">
    <div class="card" style="max-width: 700px; width: 90%; margin: 0; position: relative; max-height: 90vh; overflow-y: auto;">
        <button type="button" onclick="this.closest('#examModal').style.display='none';" style="position: absolute; top: 12px; right: 16px; background: none; border: none; font-size: 20px; cursor: pointer;">&times;</button>
        <h2><?= $selectedExam ? 'Edit' : 'New' ?> Exam</h2>
        <form method="post">
            <?php if ($selectedExam): ?>
                <input type="hidden" name="id" value="<?= e($selectedExam['id']) ?>">
            <?php endif; ?>
            <div class="form-grid">
                <label>
                    Title
                    <input type="text" name="title" required value="<?= e($selectedExam['title'] ?? '') ?>">
                </label>
                <label>
                    Subject
                    <select name="subject_id" required>
                        <option value="">Select Subject</option>
                        <?php foreach ($subjects as $s): ?>
                            <option value="<?= e($s['id']) ?>" <?= $selectedExam && $selectedExam['subject_id'] == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Class
                    <select name="class_id" required>
                        <option value="">Select Class</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= e($c['id']) ?>" <?= $selectedExam && $selectedExam['class_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?> <?= e($c['section'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Term
                    <select name="term_id">
                        <option value="">No Term</option>
                        <?php foreach ($terms as $t): ?>
                            <option value="<?= e($t['id']) ?>" <?= $selectedExam && $selectedExam['term_id'] == $t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?> (<?= e($t['academic_year']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Duration (minutes)
                    <input type="number" name="duration_minutes" min="1" required value="<?= e($selectedExam['duration_minutes'] ?? 60) ?>">
                </label>
                <label>
                    Pass Mark (%)
                    <input type="number" name="pass_mark" min="0" max="100" step="0.1" required value="<?= e($selectedExam['pass_mark'] ?? 50) ?>">
                </label>
                <label>
                    Total Marks
                    <input type="number" name="total_marks" min="1" step="0.1" required value="<?= e($selectedExam['total_marks'] ?? 100) ?>">
                </label>
                <label>
                    Max Attempts
                    <input type="number" name="max_attempts" min="1" required value="<?= e($selectedExam['max_attempts'] ?? 1) ?>">
                </label>
                <label>
                    Start Time
                    <input type="datetime-local" name="start_time" value="<?= e($selectedExam['start_time'] ?? '') ?>">
                </label>
                <label>
                    End Time
                    <input type="datetime-local" name="end_time" value="<?= e($selectedExam['end_time'] ?? '') ?>">
                </label>
                <label>
                    Status
                    <select name="status">
                        <option value="draft" <?= $selectedExam && $selectedExam['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                        <option value="published" <?= $selectedExam && $selectedExam['status'] === 'published' ? 'selected' : '' ?>>Published</option>
                        <option value="closed" <?= $selectedExam && $selectedExam['status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
                        <option value="archived" <?= $selectedExam && $selectedExam['status'] === 'archived' ? 'selected' : '' ?>>Archived</option>
                    </select>
                </label>
                <label style="grid-column: 1 / -1;">
                    Description
                    <textarea name="description" rows="3"><?= e($selectedExam['description'] ?? '') ?></textarea>
                </label>
                <label style="grid-column: 1 / -1;">
                    <input type="checkbox" name="randomize_questions" value="1" <?= $selectedExam && $selectedExam['randomize_questions'] ? 'checked' : '' ?> style="width: auto;"> Randomize Questions
                </label>
                <label style="grid-column: 1 / -1;">
                    <input type="checkbox" name="randomize_answers" value="1" <?= $selectedExam && $selectedExam['randomize_answers'] ? 'checked' : '' ?> style="width: auto;"> Randomize Answers
                </label>
                <label style="grid-column: 1 / -1;">
                    <input type="checkbox" name="show_results" value="1" <?= $selectedExam && $selectedExam['show_results'] ? 'checked' : '' ?> style="width: auto;"> Show Results Immediately
                </label>
            </div>
            <button type="submit" style="margin-top: 16px;"><i class="fa-solid fa-save"></i> Save Exam</button>
        </form>
    </div>
</div>

<?php if ($selectedExam): ?>
<div id="questionModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); align-items: center; justify-content: center; z-index: 1000;">
    <div class="card" style="max-width: 700px; width: 90%; margin: 0; position: relative; max-height: 90vh; overflow-y: auto;">
        <button type="button" onclick="this.closest('#questionModal').style.display='none';" style="position: absolute; top: 12px; right: 16px; background: none; border: none; font-size: 20px; cursor: pointer;">&times;</button>
        <h2>Add Question</h2>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add_question">
            <input type="hidden" name="exam_id" value="<?= e($selectedExam['id']) ?>">
            <div class="form-grid">
                <label style="grid-column: 1 / -1;">
                    Question Text
                    <textarea name="question_text" rows="3" required></textarea>
                </label>
                <label>
                    Type
                    <select name="question_type" id="questionType" onchange="toggleOptions()">
                        <option value="mcq">Multiple Choice</option>
                        <option value="true_false">True / False</option>
                        <option value="short_answer">Short Answer</option>
                        <option value="theory">Theory / Essay</option>
                    </select>
                </label>
                <label>
                    Marks
                    <input type="number" name="marks" min="0.1" step="0.1" required value="1">
                </label>
                <label style="grid-column: 1 / -1;" id="optionsLabel">
                    Options (one per line)
                    <textarea name="options" rows="4" placeholder="Option A&#10;Option B&#10;Option C&#10;Option D"></textarea>
                </label>
                <label style="grid-column: 1 / -1;">
                    Correct Answer
                    <input type="text" name="correct_answer" placeholder="For MCQ: option text. For True/False: True or False. For theory: model answer.">
                </label>
                <label>
                    Question Image
                    <input type="file" name="question_image" accept="image/*">
                </label>
            </div>
            <button type="submit" style="margin-top: 16px;"><i class="fa-solid fa-save"></i> Save Question</button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
function toggleOptions() {
    const type = document.getElementById('questionType').value;
    const optionsLabel = document.getElementById('optionsLabel');
    if (type === 'mcq' || type === 'true_false') {
        optionsLabel.style.display = 'flex';
    } else {
        optionsLabel.style.display = 'none';
    }
}
</script>
