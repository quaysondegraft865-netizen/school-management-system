<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'teacher', 'super_admin', 'school_admin']);
require_once __DIR__ . '/includes/header.php';

if (is_post()) {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM subjects WHERE id = :id');
        $stmt->execute(['id' => $id]);
        flash('success', 'Subject deleted.');
        redirect('subjects.php');
    }

    $id = (int) ($_POST['id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
    $classId = $_POST['class_id'] === '' ? null : (int) $_POST['class_id'];
    $teacherId = $_POST['teacher_id'] === '' ? null : (int) $_POST['teacher_id'];

    if ($name === '' || $code === '') {
        flash('error', 'Subject name and code are required.');
    } elseif (!preg_match('/^[A-Z0-9]{2,10}$/', $code)) {
        flash('error', 'Subject code must be 2-10 uppercase letters or numbers.');
    } else {
        try {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE subjects SET name = :name, code = :code, class_id = :class_id, teacher_id = :teacher_id WHERE id = :id');
                $stmt->execute([
                    'name' => $name,
                    'code' => $code,
                    'class_id' => $classId,
                    'teacher_id' => $teacherId,
                    'id' => $id,
                ]);
                flash('success', 'Subject updated.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO subjects (name, code, class_id, teacher_id) VALUES (:name, :code, :class_id, :teacher_id)');
                $stmt->execute([
                    'name' => $name,
                    'code' => $code,
                    'class_id' => $classId,
                    'teacher_id' => $teacherId,
                ]);
                flash('success', 'Subject created.');
            }
        } catch (PDOException $exception) {
            flash('error', 'Subject code must be unique.');
        }

        redirect('subjects.php');
    }
}

$id = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editSubject = null;
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM subjects WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $editSubject = $stmt->fetch() ?: null;
}

$stmt = $pdo->query('
    SELECT s.*, c.name AS class_name, t.name AS teacher_name
    FROM subjects s
    LEFT JOIN classes c ON c.id = s.class_id
    LEFT JOIN teachers t ON t.id = s.teacher_id
    ORDER BY s.name ASC
');
$subjects = $stmt->fetchAll();

$stmt = $pdo->query('SELECT id, name FROM classes ORDER BY name ASC');
$classes = $stmt->fetchAll();

$stmt = $pdo->query('SELECT id, name FROM teachers ORDER BY name ASC');
$teachers = $stmt->fetchAll();

?>
<div class="page-title">
    <h1><i class="fa-solid fa-book"></i> Subjects</h1>
    <div class="actions">
        <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
    </div>
</div>

<div class="grid quick-nav-grid">
    <a href="students.php" class="card quick-nav-card">
        <i class="fa-solid fa-user-graduate" style="font-size: 1.5rem; color: #2563eb;"></i>
        <small>Students</small>
    </a>
    <a href="teachers.php" class="card quick-nav-card">
        <i class="fa-solid fa-chalkboard-user" style="font-size: 1.5rem; color: #16a34a;"></i>
        <small>Teachers</small>
    </a>
    <a href="classes.php" class="card quick-nav-card">
        <i class="fa-solid fa-school" style="font-size: 1.5rem; color: #f59e0b;"></i>
        <small>Classes</small>
    </a>
    <a href="assessment.php" class="card quick-nav-card">
        <i class="fa-solid fa-file-pen" style="font-size: 1.5rem; color: #2563eb;"></i>
        <small>Assessments</small>
    </a>
</div>

<div class="grid main-grid-half">
    <div class="card">
        <h2><?= $editSubject ? 'Edit Subject' : 'Add Subject' ?></h2>
        <form method="post">
            <input type="hidden" name="id" value="<?= e($editSubject['id'] ?? 0) ?>">
            <div class="form-grid">
                <label>
                    <span>Subject Name</span>
                    <input type="text" name="name" id="subjectName" value="<?= e($editSubject['name'] ?? '') ?>" required>
                </label>
                <label>
                    <span>Code</span>
                    <div style="display: flex; gap: 8px;">
                        <input type="text" name="code" id="subjectCode" value="<?= e($editSubject['code'] ?? '') ?>" required style="flex: 1;">
                        <button type="button" onclick="generateCode()" class="button secondary"><i class="fa-solid fa-wand-magic-sparkles"></i> Generate</button>
                    </div>
                </label>
                <label>
                    <span>Class</span>
                    <select name="class_id">
                        <option value="">No class</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?= e($class['id']) ?>" <?= (isset($editSubject['class_id']) && (int) $editSubject['class_id'] === (int) $class['id']) ? 'selected' : '' ?>><?= e($class['name']) ?> <?= e($class['section'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    <span>Teacher</span>
                    <select name="teacher_id">
                        <option value="">No teacher</option>
                        <?php foreach ($teachers as $teacher): ?>
                            <option value="<?= e($teacher['id']) ?>" <?= (isset($editSubject['teacher_id']) && (int) $editSubject['teacher_id'] === (int) $teacher['id']) ? 'selected' : '' ?>><?= e($teacher['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <button type="submit" style="margin-top: 16px;"><?= $editSubject ? 'Update Subject' : 'Create Subject' ?></button>
            <?php if ($editSubject): ?>
                <a class="button secondary" href="subjects.php" style="margin-top: 16px;">Cancel</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="card">
        <h2>Subject List</h2>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Code</th>
                    <th>Class</th>
                    <th>Teacher</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($subjects as $subject): ?>
                    <tr>
                        <td><?= e($subject['name']) ?></td>
                        <td><span class="badge"><?= e($subject['code']) ?></span></td>
                        <td><?= e($subject['class_name'] ?? '-') ?></td>
                        <td><?= e($subject['teacher_name'] ?? '-') ?></td>
                        <td>
                            <div class="actions">
                                <a class="button secondary" href="view_subject.php?id=<?= e($subject['id']) ?>">View</a>
                                <a class="button secondary" href="subjects.php?edit=<?= e($subject['id']) ?>">Edit</a>
                                <form method="post" onsubmit="return confirm('Delete this subject?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= e($subject['id']) ?>">
                                    <button type="submit" class="danger">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
function generateCode() {
    const name = document.getElementById('subjectName').value.trim();
    if (name) {
        const words = name.split(/\s+/);
        let code = '';
        if (words.length === 1) {
            code = name.substring(0, 4).toUpperCase();
        } else {
            code = words.map(w => w[0]).join('').toUpperCase().substring(0, 4);
        }
        // Add random digit if code is short
        if (code.length < 3) {
            code = (code + Math.floor(Math.random() * 100)).substring(0, 4);
        }
        document.getElementById('subjectCode').value = code;
    }
}
</script>
