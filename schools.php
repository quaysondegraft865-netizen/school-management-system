<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'super_admin']);
require_once __DIR__ . '/includes/header.php';

$message = '';
$messageType = '';
$editSchool = null;

if (is_post()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete' && isset($_POST['id'])) {
        $id = (int) $_POST['id'];
        $stmt = $pdo->prepare('DELETE FROM schools WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $message = 'School deleted successfully.';
        $messageType = 'success';
    }

    if ($action === 'edit' && isset($_POST['id'])) {
        $id = (int) $_POST['id'];
        $stmt = $pdo->prepare('SELECT * FROM schools WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $editSchool = $stmt->fetch();

        if (!$editSchool) {
            $message = 'School not found.';
            $messageType = 'error';
        }
    }

    if ($action === 'update' && isset($_POST['id'])) {
        $id = (int) $_POST['id'];
        $name = trim((string) ($_POST['name'] ?? ''));
        $address = trim((string) ($_POST['address'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $status = trim((string) ($_POST['status'] ?? 'active'));

        if ($name === '') {
            $message = 'School name is required.';
            $messageType = 'error';
        } else {
            $stmt = $pdo->prepare('UPDATE schools SET name = :name, address = :address, phone = :phone, email = :email, status = :status WHERE id = :id');
            $stmt->execute([
                'name' => $name,
                'address' => $address !== '' ? $address : null,
                'phone' => $phone !== '' ? $phone : null,
                'email' => $email !== '' ? $email : null,
                'status' => $status,
                'id' => $id,
            ]);
            $message = 'School updated successfully.';
            $messageType = 'success';
        }
    }
}

$stmt = $pdo->query('SELECT * FROM schools ORDER BY created_at DESC');
$schools = $stmt->fetchAll();
?>
<div class="page-title">
    <h1><i class="fa-solid fa-building-columns"></i> Schools</h1>
    <div class="actions">
        <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
        <a href="register_school.php" class="button"><i class="fa-solid fa-plus"></i> Register School</a>
    </div>
</div>

<?php if ($message !== ''): ?>
    <div class="alert alert-<?= e($messageType) ?>"><?= e($message) ?></div>
<?php endif; ?>

<?php if ($editSchool): ?>
    <div class="card">
        <h2>Edit School</h2>
        <form method="post">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= e($editSchool['id']) ?>">
            <div class="form-grid">
                <label>
                    School Name
                    <input type="text" name="name" value="<?= e($editSchool['name']) ?>" required>
                </label>
                <label>
                    School Code
                    <input type="text" value="<?= e($editSchool['school_code']) ?>" disabled>
                </label>
                <label>
                    Address
                    <input type="text" name="address" value="<?= e($editSchool['address'] ?? '') ?>">
                </label>
                <label>
                    Phone
                    <input type="text" name="phone" value="<?= e($editSchool['phone'] ?? '') ?>">
                </label>
                <label>
                    Email
                    <input type="email" name="email" value="<?= e($editSchool['email'] ?? '') ?>">
                </label>
                <label>
                    Status
                    <select name="status">
                        <option value="active" <?= $editSchool['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $editSchool['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        <option value="suspended" <?= $editSchool['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                    </select>
                </label>
            </div>
            <div class="actions" style="margin-top: 16px;">
                <button type="submit" class="button">Update School</button>
                <a href="schools.php" class="button secondary">Cancel</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<div class="card">
    <h2>School List</h2>
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Code</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($schools): ?>
                <?php foreach ($schools as $school): ?>
                    <tr>
                        <td><span class="badge"><?= e($school['school_code']) ?></span></td>
                        <td><?= e($school['name']) ?></td>
                        <td><?= e($school['email'] ?? '-') ?></td>
                        <td><?= e($school['phone'] ?? '-') ?></td>
                        <td><span class="badge"><?= e($school['status']) ?></span></td>
                        <td>
                            <div class="actions">
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="action" value="edit">
                                    <input type="hidden" name="id" value="<?= e($school['id']) ?>">
                                    <button type="submit" class="button secondary">Edit</button>
                                </form>
                                <form method="post" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this school? This action cannot be undone.');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= e($school['id']) ?>">
                                    <button type="submit" class="button danger">Delete</button>
                                </form>
                                <a class="button secondary" href="view_school.php?id=<?= e($school['id']) ?>">View</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="6" class="muted">No schools registered yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
