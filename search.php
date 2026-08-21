<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'teacher', 'super_admin', 'school_admin']);
require_once __DIR__ . '/includes/header.php';

$search = trim((string) ($_GET['search'] ?? ''));
$type = $_GET['type'] ?? 'all';

$results = [];
if ($search !== '') {
    $searchTerm = '%' . $search . '%';
    
    if ($type === 'all' || $type === 'students') {
        $stmt = $pdo->prepare('SELECT id AS row_id, admission_no AS label, name AS sublabel, "Student" AS type FROM students WHERE admission_no LIKE :t1 OR name LIKE :t2 OR phone LIKE :t3 OR email LIKE :t4');
        $stmt->execute(['t1' => $searchTerm, 't2' => $searchTerm, 't3' => $searchTerm, 't4' => $searchTerm]);
        $results = array_merge($results, $stmt->fetchAll());
    }
    
    if ($type === 'all' || $type === 'teachers') {
        $stmt = $pdo->prepare('SELECT id AS row_id, name AS label, email AS sublabel, "Teacher" AS type FROM teachers WHERE name LIKE :t1 OR email LIKE :t2 OR phone LIKE :t3');
        $stmt->execute(['t1' => $searchTerm, 't2' => $searchTerm, 't3' => $searchTerm]);
        $results = array_merge($results, $stmt->fetchAll());
    }
    
    if ($type === 'all' || $type === 'assessments') {
        $stmt = $pdo->prepare('SELECT a.id AS row_id, st.name AS label, CONCAT(c.name, " - ", sub.name, " - ", a.grade) AS sublabel, "Assessment" AS type FROM assessments a JOIN students st ON st.id = a.student_id JOIN classes c ON c.id = st.class_id JOIN subjects sub ON sub.id = a.subject_id WHERE st.name LIKE :t1 OR st.admission_no LIKE :t2 OR sub.name LIKE :t3 OR a.grade LIKE :t4');
        $stmt->execute(['t1' => $searchTerm, 't2' => $searchTerm, 't3' => $searchTerm, 't4' => $searchTerm]);
        $results = array_merge($results, $stmt->fetchAll());
    }
}
?>
<div class="page-title">
    <h1><i class="fa-solid fa-magnifying-glass"></i> Search</h1>
    <div class="actions">
        <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
    </div>
</div>

<div class="card">
    <form method="get">
        <div class="form-grid">
            <label style="grid-column: 1 / -1;">
                <i class="fa-solid fa-magnifying-glass"></i> Search
                <input type="text" name="search" value="<?= e($search) ?>" placeholder="Enter name, admission no, email, phone..." autofocus>
            </label>
            <label>
                Search In
                <select name="type">
                    <option value="all" <?= $type === 'all' ? 'selected' : '' ?>>All</option>
                    <option value="students" <?= $type === 'students' ? 'selected' : '' ?>>Students Only</option>
                    <option value="teachers" <?= $type === 'teachers' ? 'selected' : '' ?>>Teachers Only</option>
                    <option value="assessments" <?= $type === 'assessments' ? 'selected' : '' ?>>Assessments Only</option>
                </select>
            </label>
        </div>
        <button type="submit" style="margin-top: 16px;"><i class="fa-solid fa-search"></i> Search</button>
    </form>
</div>

<?php if ($search !== ''): ?>
<div class="card" style="margin-top: 24px;">
    <h2>Search Results (<?= e(count($results)) ?>)</h2>
    <?php if ($results): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Name</th>
                        <th>Details</th>
                        <th>View</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $result): ?>
                        <tr>
                            <td><span class="badge"><?= e($result['type']) ?></span></td>
                            <td><?= e($result['label']) ?></td>
                            <td><?= e($result['sublabel']) ?></td>
                            <td>
                                <?php if ($result['type'] === 'Student'): ?>
                                    <a href="view_student.php?id=<?= e($result['row_id']) ?>" class="button secondary">View</a>
                                <?php elseif ($result['type'] === 'Teacher'): ?>
                                    <a href="teachers.php?edit=<?= e($result['row_id']) ?>" class="button secondary">View</a>
                                <?php elseif ($result['type'] === 'Assessment'): ?>
                                    <a href="assessment.php?term=<?= e($_GET['term'] ?? '') ?>&class=<?= e($_GET['class'] ?? '') ?>" class="button secondary">View</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="muted">No results found for "<?= e($search) ?>"</p>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
