<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'super_admin', 'school_admin']);

$message = '';
$error = '';

if (is_post()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM assessment_terms WHERE id = :id');
        $stmt->execute(['id' => $id]);
        flash('success', 'Term deleted.');
        redirect('terms.php');
    }

    $id = (int) ($_POST['id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    $academicYear = trim((string) ($_POST['academic_year'] ?? ''));
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';

    if ($name === '' || $academicYear === '' || $startDate === '' || $endDate === '') {
        flash('error', 'All fields are required.');
    } else {
        try {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE assessment_terms SET name = :name, academic_year = :academic_year, start_date = :start_date, end_date = :end_date WHERE id = :id');
                $stmt->execute([
                    'name' => $name,
                    'academic_year' => $academicYear,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'id' => $id,
                ]);
                flash('success', 'Term updated.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO assessment_terms (name, academic_year, start_date, end_date) VALUES (:name, :academic_year, :start_date, :end_date)');
                $stmt->execute([
                    'name' => $name,
                    'academic_year' => $academicYear,
                    'start_date' => $startDate,
                    'end_date' => $endDate
                ]);
                flash('success', 'Term created.');
            }
        } catch (PDOException $exception) {
            flash('error', 'Term name must be unique.');
        }

        redirect('terms.php');
    }
}

$id = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editTerm = null;
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM assessment_terms WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $editTerm = $stmt->fetch() ?: null;
}

$stmt = $pdo->query('SELECT * FROM assessment_terms ORDER BY created_at DESC');
$terms = $stmt->fetchAll();
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-title">
    <h1><i class="fa-solid fa-calendar-days"></i> Assessment Terms</h1>
    <div class="actions">
        <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
    </div>
</div>

<div class="grid">
    <div class="card">
        <h2><i class="fa-solid fa-plus"></i> <?= $editTerm ? 'Edit Term' : 'Create Term' ?></h2>
        <?php if ($message): ?>
            <div class="alert alert-success"><?= e($message) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>
            <form method="post">
                <input type="hidden" name="id" value="<?= e($editTerm['id'] ?? 0) ?>">
                <div class="form-grid">
                    <label>
                        <span>Term Name</span>
                        <input type="text" name="name" value="<?= e($editTerm['name'] ?? '') ?>" required>
                    </label>
                    <label>
                        <span>Academic Year</span>
                        <input type="text" name="academic_year" value="<?= e($editTerm['academic_year'] ?? '') ?>" required>
                    </label>
                    <label>
                        <span>Start Date</span>
                        <input type="date" name="start_date" value="<?= e($editTerm['start_date'] ?? '') ?>" required>
                    </label>
                    <label>
                        <span>End Date</span>
                        <input type="date" name="end_date" value="<?= e($editTerm['end_date'] ?? '') ?>" required>
                    </label>
                </div>
                <button type="submit" class="button primary" style="margin-top: 16px;"><i class="fa-solid fa-<?= $editTerm ? 'save' : 'plus' ?>"></i> <?= $editTerm ? 'Update Term' : 'Create Term' ?></button>
                <?php if ($editTerm): ?>
                    <a class="button secondary" href="terms.php" style="margin-top: 16px;">Cancel</a>
                <?php endif; ?>
            </form>
    </div>
</div>

<div class="card" style="margin-top: 24px;">
    <h2><i class="fa-solid fa-list"></i> Terms List</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Year</th>
                    <th>Period</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($terms): ?>
                    <?php foreach ($terms as $term): ?>
                        <tr>
                            <td><strong><?= e($term['name']) ?></strong></td>
                            <td><?= e($term['academic_year']) ?></td>
                            <td><small><?= e(date('d/m/Y', strtotime($term['start_date']))) ?> - <?= e(date('d/m/Y', strtotime($term['end_date']))) ?></small></td>
                            <td><span class="badge" style="background: <?= $term['status'] === 'active' ? '#2563eb' : ($term['status'] === 'locked' ? '#f59e0b' : '#16a34a') ?>;"><?= e($term['status'] === 'active' ? 'Active' : ($term['status'] === 'locked' ? 'Locked' : 'Published')) ?></span></td>
                            <td>
                                <div class="actions">
                                    <a class="button secondary" href="terms.php?edit=<?= e($term['id']) ?>"><i class="fa-solid fa-pen"></i> Edit</a>
                                    <form method="post" onsubmit="return confirm('Delete this term?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= e($term['id']) ?>">
                                        <button type="submit" class="danger"><i class="fa-solid fa-trash"></i> Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="muted">No terms created yet. Add your first term above.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<p style="text-align: center; color: #64748b; margin-top: 24px; font-size: 0.85rem;">Developed by DE-GRAFT QUAYSON</p>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
