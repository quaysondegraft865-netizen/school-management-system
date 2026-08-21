<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'teacher', 'super_admin', 'school_admin']);
require_once __DIR__ . '/includes/header.php';

if (is_post()) {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM classes WHERE id = :id');
        $stmt->execute(['id' => $id]);
        flash('success', 'Class deleted.');
        redirect('classes.php');
    }

    $id = (int) ($_POST['id'] ?? 0);
    $classCode = strtoupper(trim((string) ($_POST['class_code'] ?? '')));
    $name = trim((string) ($_POST['name'] ?? ''));
    $section = trim((string) ($_POST['section'] ?? ''));
    $academicYear = trim((string) ($_POST['academic_year'] ?? ''));
    $classTeacherId = $_POST['class_teacher_id'] === '' ? null : (int) $_POST['class_teacher_id'];

    if ($classCode === '') {
        $classCode = 'CLS-' . strtoupper(substr(uniqid(), -8));
    }

    if ($name === '' || $academicYear === '') {
        flash('error', 'Class name and academic year are required.');
    } elseif (!preg_match('/^\d{4}-\d{4}$/', $academicYear)) {
        flash('error', 'Academic year must be in format YYYY-YYYY (e.g., 2026-2027).');
    } else {
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE classes SET class_code = :class_code, name = :name, section = :section, academic_year = :academic_year, class_teacher_id = :class_teacher_id WHERE id = :id');
            $stmt->execute([
                'class_code' => $classCode,
                'name' => $name,
                'section' => $section,
                'academic_year' => $academicYear,
                'class_teacher_id' => $classTeacherId,
                'id' => $id,
            ]);
            flash('success', 'Class updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO classes (class_code, name, section, academic_year, class_teacher_id) VALUES (:class_code, :name, :section, :academic_year, :class_teacher_id)');
            $stmt->execute([
                'class_code' => $classCode,
                'name' => $name,
                'section' => $section,
                'academic_year' => $academicYear,
                'class_teacher_id' => $classTeacherId,
            ]);
            flash('success', 'Class created.');
        }

        redirect('classes.php');
    }
}

$id = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editClass = null;
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM classes WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $editClass = $stmt->fetch() ?: null;
}

$stmt = $pdo->query('
    SELECT c.*, t.name AS teacher_name, (SELECT COUNT(*) FROM students WHERE class_id = c.id) AS student_count
    FROM classes c
    LEFT JOIN teachers t ON t.id = c.class_teacher_id
    ORDER BY c.academic_year DESC, c.name ASC
');
$classes = $stmt->fetchAll();

$stmt = $pdo->query('SELECT id, name FROM teachers ORDER BY name ASC');
$teachers = $stmt->fetchAll();

?>
<div class="page-title">
    <h1><i class="fa-solid fa-school"></i> Classes</h1>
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
    <a href="subjects.php" class="card quick-nav-card">
        <i class="fa-solid fa-book" style="font-size: 1.5rem; color: #dc2626;"></i>
        <small>Subjects</small>
    </a>
    <a href="assessment.php" class="card quick-nav-card">
        <i class="fa-solid fa-file-pen" style="font-size: 1.5rem; color: #2563eb;"></i>
        <small>Assessments</small>
    </a>
</div>

<div class="grid main-grid-half">
    <div class="card">
        <h2><?= $editClass ? 'Edit Class' : 'Add Class' ?></h2>
        <form method="post">
            <input type="hidden" name="id" value="<?= e($editClass['id'] ?? 0) ?>">
            <div class="form-grid">
                <label>
                    Class Code
                    <div class="flex items-center space-x-2">
                        <input type="text" name="class_code" id="class_code" value="<?= e($editClass['class_code'] ?? '') ?>" required class="flex-1">
                        <button type="button" onclick="generateClassCode()" class="button secondary" style="margin-top: 0;">Generate</button>
                    </div>
                </label>
                <label>
                    Class Name
                    <input type="text" name="name" value="<?= e($editClass['name'] ?? '') ?>" required>
                </label>
                <label>
                    Section
                    <input type="text" name="section" value="<?= e($editClass['section'] ?? '') ?>">
                </label>
                <label>
                    Academic Year
                    <input type="text" name="academic_year" value="<?= e($editClass['academic_year'] ?? date('Y') . '-' . (date('Y') + 1)) ?>" required>
                </label>
                <label>
                    Class Teacher
                    <select name="class_teacher_id">
                        <option value="">No teacher</option>
                        <?php foreach ($teachers as $teacher): ?>
                            <option value="<?= e($teacher['id']) ?>" <?= (isset($editClass['class_teacher_id']) && (int) $editClass['class_teacher_id'] === (int) $teacher['id']) ? 'selected' : '' ?>><?= e($teacher['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <button type="submit" style="margin-top: 16px;"><?= $editClass ? 'Update Class' : 'Create Class' ?></button>
            <?php if ($editClass): ?>
                <a class="button secondary" href="classes.php" style="margin-top: 16px;">Cancel</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="card">
        <h2>Class List</h2>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Section</th>
                    <th>Year</th>
                    <th>Teacher</th>
                    <th>Students</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($classes as $class): ?>
                    <tr>
                        <td><span class="badge"><?= e($class['class_code']) ?></span></td>
                        <td><?= e($class['name']) ?></td>
                        <td><?= e($class['section'] ?? '-') ?></td>
                        <td><?= e($class['academic_year']) ?></td>
                        <td><?= e($class['teacher_name'] ?? '-') ?></td>
                        <td><a href="view_class.php?id=<?= e($class['id']) ?>"><strong><?= e($class['student_count']) ?></strong> &nbsp;students</a></td>
                        <td>
                            <div class="actions">
                                <a class="button secondary" href="view_class.php?id=<?= e($class['id']) ?>">View</a>
                                <a class="button secondary" href="classes.php?edit=<?= e($class['id']) ?>">Edit</a>
                                <form method="post" onsubmit="return confirm('Delete this class?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= e($class['id']) ?>">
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

<script>
    function generateClassCode() {
        const code = 'CLS-' + Math.random().toString(36).substring(2, 10).toUpperCase();
        document.getElementById('class_code').value = code;
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
