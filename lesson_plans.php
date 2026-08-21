<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'teacher', 'super_admin', 'school_admin']);

$error = '';
$message = '';
$plans = [];
$selectedPlan = null;
$planId = $_GET['id'] ?? 0;

$stmt = $pdo->query('SELECT * FROM lesson_plans ORDER BY start_time DESC');
$plans = $stmt->fetchAll();

if ($planId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM lesson_plans WHERE id = :id');
    $stmt->execute(['id' => $planId]);
    $selectedPlan = $stmt->fetch() ?: null;
}

if (is_post()) {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM lesson_plans WHERE id = :id');
        $stmt->execute(['id' => $id]);
        flash('success', 'Lesson plan deleted.');
        redirect('lesson_plans.php');
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $teacherId = (int) ($_SESSION['user_id'] ?? 0);
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $classId = (int) ($_POST['class_id'] ?? 0);
        $termId = !empty($_POST['term_id']) ? (int) $_POST['term_id'] : null;
        $topic = trim((string) ($_POST['topic'] ?? ''));
        $objectives = trim((string) ($_POST['objectives'] ?? ''));
        $materials = trim((string) ($_POST['materials'] ?? ''));
        $activities = trim((string) ($_POST['activities'] ?? ''));
        $assessment = trim((string) ($_POST['assessment'] ?? ''));
        $homework = trim((string) ($_POST['homework'] ?? ''));
        $startTime = (string) ($_POST['start_time'] ?? '');
        $endTime = (string) ($_POST['end_time'] ?? '');
        $status = (string) ($_POST['status'] ?? 'planned');

        if ($subjectId <= 0 || $classId <= 0 || $topic === '' || $objectives === '' || $activities === '' || $startTime === '' || $endTime === '') {
            $error = 'Subject, class, topic, objectives, activities, start and end time are required.';
        } else {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE lesson_plans SET teacher_id = :teacher_id, subject_id = :subject_id, class_id = :class_id, term_id = :term_id, topic = :topic, objectives = :objectives, materials = :materials, activities = :activities, assessment = :assessment, homework = :homework, start_time = :start_time, end_time = :end_time, status = :status WHERE id = :id');
                $stmt->execute([
                    'teacher_id' => $teacherId,
                    'subject_id' => $subjectId,
                    'class_id' => $classId,
                    'term_id' => $termId,
                    'topic' => $topic,
                    'objectives' => $objectives,
                    'materials' => $materials,
                    'activities' => $activities,
                    'assessment' => $assessment,
                    'homework' => $homework,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'status' => $status,
                    'id' => $id,
                ]);
                flash('success', 'Lesson plan updated.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO lesson_plans (teacher_id, subject_id, class_id, term_id, topic, objectives, materials, activities, assessment, homework, start_time, end_time, status) VALUES (:teacher_id, :subject_id, :class_id, :term_id, :topic, :objectives, :materials, :activities, :assessment, :homework, :start_time, :end_time, :status)');
                $stmt->execute([
                    'teacher_id' => $teacherId,
                    'subject_id' => $subjectId,
                    'class_id' => $classId,
                    'term_id' => $termId,
                    'topic' => $topic,
                    'objectives' => $objectives,
                    'materials' => $materials,
                    'activities' => $activities,
                    'assessment' => $assessment,
                    'homework' => $homework,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'status' => $status,
                ]);
                flash('success', 'Lesson plan created.');
            }
            redirect('lesson_plans.php');
        }
    }
}

$terms = $pdo->query('SELECT * FROM assessment_terms ORDER BY created_at DESC')->fetchAll();
$subjects = $pdo->query('SELECT * FROM subjects ORDER BY name ASC')->fetchAll();
$classes = $pdo->query('SELECT * FROM classes ORDER BY name ASC, section ASC')->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-title">
    <h1><i class="fa-solid fa-book-open"></i> Lesson Plans</h1>
    <div class="actions">
        <button type="button" class="button secondary" onclick="document.getElementById('planModal').style.display='flex';"><i class="fa-solid fa-plus"></i> New Plan</button>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Topic</th>
                    <th>Subject</th>
                    <th>Class</th>
                    <th>Teacher</th>
                    <th>Start</th>
                    <th>End</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($plans)): ?>
                    <tr><td colspan="8" class="muted">No lesson plans yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($plans as $p):
                        $teacher = $pdo->prepare('SELECT full_name FROM users WHERE id = :id');
                        $teacher->execute(['id' => $p['teacher_id']]);
                        $teacherName = $teacher->fetchColumn() ?: '-';
                        $subject = $pdo->prepare('SELECT name FROM subjects WHERE id = :id');
                        $subject->execute(['id' => $p['subject_id']]);
                        $subjectName = $subject->fetchColumn() ?: '-';
                        $class = $pdo->prepare('SELECT name, section FROM classes WHERE id = :id');
                        $class->execute(['id' => $p['class_id']]);
                        $classRow = $class->fetch();
                        $className = $classRow ? ($classRow['name'] . ' ' . ($classRow['section'] ?? '')) : '-';
                    ?>
                        <tr>
                            <td><strong><?= e($p['topic']) ?></strong></td>
                            <td><?= e($subjectName) ?></td>
                            <td><?= e($className) ?></td>
                            <td><?= e($teacherName) ?></td>
                            <td><?= e(date('d M Y H:i', strtotime($p['start_time']))) ?></td>
                            <td><?= e(date('d M Y H:i', strtotime($p['end_time']))) ?></td>
                            <td><span class="badge badge-<?= $p['status'] === 'completed' ? 'success' : ($p['status'] === 'in_progress' ? 'warning' : 'secondary') ?>"><?= e(ucfirst(str_replace('_', ' ', $p['status']))) ?></span></td>
                            <td>
                                <div class="actions">
                                    <a href="?id=<?= e($p['id']) ?>" class="button secondary" style="padding: 4px 10px; font-size: 0.78rem;"><i class="fa-solid fa-pen"></i> Edit</a>
                                    <form method="post" style="display: inline;">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= e($p['id']) ?>">
                                        <button type="submit" class="button danger" style="padding: 4px 10px; font-size: 0.78rem;" onclick="return confirm('Delete this plan?');"><i class="fa-solid fa-trash"></i></button>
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

<div id="planModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); align-items: center; justify-content: center; z-index: 1000;">
    <div class="card" style="max-width: 700px; width: 90%; margin: 0; position: relative; max-height: 90vh; overflow-y: auto;">
        <button type="button" onclick="this.closest('#planModal').style.display='none';" style="position: absolute; top: 12px; right: 16px; background: none; border: none; font-size: 20px; cursor: pointer;">&times;</button>
        <h2><?= $selectedPlan ? 'Edit' : 'New' ?> Lesson Plan</h2>
        <form method="post">
            <?php if ($selectedPlan): ?>
                <input type="hidden" name="id" value="<?= e($selectedPlan['id']) ?>">
            <?php endif; ?>
            <div class="form-grid">
                <label>
                    Subject
                    <select name="subject_id" required>
                        <option value="">Select Subject</option>
                        <?php foreach ($subjects as $s): ?>
                            <option value="<?= e($s['id']) ?>" <?= $selectedPlan && $selectedPlan['subject_id'] == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Class
                    <select name="class_id" required>
                        <option value="">Select Class</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= e($c['id']) ?>" <?= $selectedPlan && $selectedPlan['class_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?> <?= e($c['section'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Term
                    <select name="term_id">
                        <option value="">No Term</option>
                        <?php foreach ($terms as $t): ?>
                            <option value="<?= e($t['id']) ?>" <?= $selectedPlan && $selectedPlan['term_id'] == $t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?> (<?= e($t['academic_year']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Topic
                    <input type="text" name="topic" required value="<?= e($selectedPlan['topic'] ?? '') ?>">
                </label>
                <label style="grid-column: 1 / -1;">
                    Objectives
                    <textarea name="objectives" rows="3" required><?= e($selectedPlan['objectives'] ?? '') ?></textarea>
                </label>
                <label style="grid-column: 1 / -1;">
                    Materials
                    <textarea name="materials" rows="2"><?= e($selectedPlan['materials'] ?? '') ?></textarea>
                </label>
                <label style="grid-column: 1 / -1;">
                    Activities
                    <textarea name="activities" rows="4" required><?= e($selectedPlan['activities'] ?? '') ?></textarea>
                </label>
                <label style="grid-column: 1 / -1;">
                    Assessment
                    <textarea name="assessment" rows="2"><?= e($selectedPlan['assessment'] ?? '') ?></textarea>
                </label>
                <label style="grid-column: 1 / -1;">
                    Homework
                    <textarea name="homework" rows="2"><?= e($selectedPlan['homework'] ?? '') ?></textarea>
                </label>
                <label>
                    Start Time
                    <input type="datetime-local" name="start_time" required value="<?= e($selectedPlan['start_time'] ?? '') ?>">
                </label>
                <label>
                    End Time
                    <input type="datetime-local" name="end_time" required value="<?= e($selectedPlan['end_time'] ?? '') ?>">
                </label>
                <label>
                    Status
                    <select name="status">
                        <option value="planned" <?= $selectedPlan && $selectedPlan['status'] === 'planned' ? 'selected' : '' ?>>Planned</option>
                        <option value="in_progress" <?= $selectedPlan && $selectedPlan['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                        <option value="completed" <?= $selectedPlan && $selectedPlan['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="cancelled" <?= $selectedPlan && $selectedPlan['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </label>
            </div>
            <button type="submit" style="margin-top: 16px;"><i class="fa-solid fa-save"></i> Save Lesson Plan</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
