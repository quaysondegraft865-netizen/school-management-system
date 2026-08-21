<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'super_admin', 'school_admin']);

$error = '';
$message = '';
$alumniList = [];
$selectedAlumni = null;
$alumniId = $_GET['id'] ?? 0;

$stmt = $pdo->query('SELECT * FROM alumni ORDER BY graduation_year DESC, last_name ASC, first_name ASC');
$alumniList = $stmt->fetchAll();

if ($alumniId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM alumni WHERE id = :id');
    $stmt->execute(['id' => $alumniId]);
    $selectedAlumni = $stmt->fetch() ?: null;
}

if (is_post()) {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM alumni WHERE id = :id');
        $stmt->execute(['id' => $id]);
        flash('success', 'Alumni record deleted.');
        redirect('alumni.php');
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $studentId = !empty($_POST['student_id']) ? (int) $_POST['student_id'] : null;
        $firstName = trim((string) ($_POST['first_name'] ?? ''));
        $lastName = trim((string) ($_POST['last_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $gradYear = trim((string) ($_POST['graduation_year'] ?? ''));
        $occupation = trim((string) ($_POST['current_occupation'] ?? ''));
        $employer = trim((string) ($_POST['employer'] ?? ''));
        $address = trim((string) ($_POST['address'] ?? ''));
        $notes = trim((string) ($_POST['notes'] ?? ''));

        if ($firstName === '' || $lastName === '' || $gradYear === '') {
            $error = 'First name, last name, and graduation year are required.';
        } else {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE alumni SET student_id = :student_id, first_name = :first_name, last_name = :last_name, email = :email, phone = :phone, graduation_year = :graduation_year, current_occupation = :current_occupation, employer = :employer, address = :address, notes = :notes WHERE id = :id');
                $stmt->execute([
                    'student_id' => $studentId,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'phone' => $phone,
                    'graduation_year' => $gradYear,
                    'current_occupation' => $occupation,
                    'employer' => $employer,
                    'address' => $address,
                    'notes' => $notes,
                    'id' => $id,
                ]);
                flash('success', 'Alumni record updated.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO alumni (student_id, first_name, last_name, email, phone, graduation_year, current_occupation, employer, address, notes) VALUES (:student_id, :first_name, :last_name, :email, :phone, :graduation_year, :current_occupation, :employer, :address, :notes)');
                $stmt->execute([
                    'student_id' => $studentId,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'phone' => $phone,
                    'graduation_year' => $gradYear,
                    'current_occupation' => $occupation,
                    'employer' => $employer,
                    'address' => $address,
                    'notes' => $notes,
                ]);
                flash('success', 'Alumni record created.');
            }
            redirect('alumni.php');
        }
    }
}

$students = $pdo->query('SELECT id, name, admission_no FROM students ORDER BY name ASC')->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-title">
    <h1><i class="fa-solid fa-user-graduate"></i> Alumni & Records</h1>
    <div class="actions">
        <button type="button" class="button secondary" onclick="document.getElementById('alumniModal').style.display='flex';"><i class="fa-solid fa-plus"></i> Add Alumni</button>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Graduation Year</th>
                    <th>Occupation</th>
                    <th>Employer</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($alumniList)): ?>
                    <tr><td colspan="7" class="muted">No alumni records yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($alumniList as $a): ?>
                        <tr>
                            <td><strong><?= e($a['first_name'] . ' ' . $a['last_name']) ?></strong></td>
                            <td><?= e($a['email'] ?? '-') ?></td>
                            <td><?= e($a['phone'] ?? '-') ?></td>
                            <td><?= e($a['graduation_year']) ?></td>
                            <td><?= e($a['current_occupation'] ?? '-') ?></td>
                            <td><?= e($a['employer'] ?? '-') ?></td>
                            <td>
                                <div class="actions">
                                    <a href="?id=<?= e($a['id']) ?>" class="button secondary" style="padding: 4px 10px; font-size: 0.78rem;"><i class="fa-solid fa-pen"></i> Edit</a>
                                    <form method="post" style="display: inline;">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= e($a['id']) ?>">
                                        <button type="submit" class="button danger" style="padding: 4px 10px; font-size: 0.78rem;" onclick="return confirm('Delete this record?');"><i class="fa-solid fa-trash"></i></button>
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

<div id="alumniModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); align-items: center; justify-content: center; z-index: 1000;">
    <div class="card" style="max-width: 600px; width: 90%; margin: 0; position: relative; max-height: 90vh; overflow-y: auto;">
        <button type="button" onclick="this.closest('#alumniModal').style.display='none';" style="position: absolute; top: 12px; right: 16px; background: none; border: none; font-size: 20px; cursor: pointer;">&times;</button>
        <h2><?= $selectedAlumni ? 'Edit' : 'Add' ?> Alumni Record</h2>
        <form method="post">
            <?php if ($selectedAlumni): ?>
                <input type="hidden" name="id" value="<?= e($selectedAlumni['id']) ?>">
            <?php endif; ?>
            <div class="form-grid">
                <label>
                    Student (optional)
                    <select name="student_id">
                        <option value="">None</option>
                        <?php foreach ($students as $s): ?>
                            <option value="<?= e($s['id']) ?>" <?= $selectedAlumni && $selectedAlumni['student_id'] == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?> (<?= e($s['admission_no']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    First Name
                    <input type="text" name="first_name" required value="<?= e($selectedAlumni['first_name'] ?? '') ?>">
                </label>
                <label>
                    Last Name
                    <input type="text" name="last_name" required value="<?= e($selectedAlumni['last_name'] ?? '') ?>">
                </label>
                <label>
                    Email
                    <input type="email" name="email" value="<?= e($selectedAlumni['email'] ?? '') ?>">
                </label>
                <label>
                    Phone
                    <input type="text" name="phone" value="<?= e($selectedAlumni['phone'] ?? '') ?>">
                </label>
                <label>
                    Graduation Year
                    <input type="text" name="graduation_year" required value="<?= e($selectedAlumni['graduation_year'] ?? '') ?>">
                </label>
                <label>
                    Current Occupation
                    <input type="text" name="current_occupation" value="<?= e($selectedAlumni['current_occupation'] ?? '') ?>">
                </label>
                <label>
                    Employer
                    <input type="text" name="employer" value="<?= e($selectedAlumni['employer'] ?? '') ?>">
                </label>
                <label style="grid-column: 1 / -1;">
                    Address
                    <textarea name="address" rows="2"><?= e($selectedAlumni['address'] ?? '') ?></textarea>
                </label>
                <label style="grid-column: 1 / -1;">
                    Notes
                    <textarea name="notes" rows="3"><?= e($selectedAlumni['notes'] ?? '') ?></textarea>
                </label>
            </div>
            <button type="submit" style="margin-top: 16px;"><i class="fa-solid fa-save"></i> Save Alumni Record</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
