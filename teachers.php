<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'teacher', 'super_admin', 'school_admin']);
require_once __DIR__ . '/includes/header.php';

if (is_post() && isset($_FILES['csv_file'])) {
    $action = (string) ($_POST['action'] ?? '');
    
    if ($action === 'import') {
        $stmt = $pdo->query('SELECT teacher_code FROM teachers WHERE teacher_code IS NOT NULL ORDER BY id DESC LIMIT 1');
        $row = $stmt->fetch();
        $nextCodeNum = 1;
        if ($row && preg_match('/^TCH-(\d+)$/', $row['teacher_code'], $matches)) {
            $nextCodeNum = (int) $matches[1] + 1;
        }
        $file = $_FILES['csv_file']['tmp_name'];
        if (($handle = fopen($file, 'r')) !== false) {
            $header = fgetcsv($handle);
            $count = 0;
            while (($row = fgetcsv($handle)) !== false) {
                $data = array_combine($header, $row);
                try {
                    $teacherCode = 'TCH-' . str_pad($nextCodeNum, 3, '0', STR_PAD_LEFT);
                    $nextCodeNum++;
                    $stmt = $pdo->prepare('INSERT INTO teachers (teacher_code, name, email, phone, address, qualification, joining_date) VALUES (:teacher_code, :name, :email, :phone, :address, :qualification, :joining_date)');
                    $stmt->execute([
                        'teacher_code' => $teacherCode,
                        'name' => $data['name'] ?? $data['Name'] ?? '',
                        'email' => $data['email'] ?? $data['Email'] ?? '',
                        'phone' => $data['phone'] ?? $data['Phone'] ?? '',
                        'address' => $data['address'] ?? $data['Address'] ?? '',
                        'qualification' => $data['qualification'] ?? $data['Qualification'] ?? '',
                        'joining_date' => $data['joining_date'] ?? $data['Joining Date'] ?? null,
                    ]);
                    $count++;
                } catch (PDOException $e) {}
            }
            fclose($handle);
            flash('success', "Imported $count teachers.");
            redirect('teachers.php');
        }
    }
}

if (is_post()) {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM teachers WHERE id = :id');
        $stmt->execute(['id' => $id]);
        flash('success', 'Teacher deleted.');
        redirect('teachers.php');
    }

    $id = (int) ($_POST['id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    $qualification = trim((string) ($_POST['qualification'] ?? ''));
    $joiningDate = $_POST['joining_date'] === '' ? null : (string) $_POST['joining_date'];

    if ($name === '' || $email === '') {
        flash('error', 'Name and email are required.');
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('error', 'Invalid email format.');
    } elseif (!empty($phone) && !preg_match('/^[\d\s\+\-\(\)]{7,20}$/', $phone)) {
        flash('error', 'Invalid phone number format.');
    } elseif (!empty($joiningDate) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $joiningDate)) {
        flash('error', 'Invalid joining date format.');
    } else {
        try {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE teachers SET name = :name, email = :email, phone = :phone, address = :address, qualification = :qualification, joining_date = :joining_date WHERE id = :id');
                $stmt->execute([
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'address' => $address,
                    'qualification' => $qualification,
                    'joining_date' => $joiningDate,
                    'id' => $id,
                ]);
                flash('success', 'Teacher updated.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO teachers (name, email, phone, address, qualification, joining_date) VALUES (:name, :email, :phone, :address, :qualification, :joining_date)');
                $stmt->execute([
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'address' => $address,
                    'qualification' => $qualification,
                    'joining_date' => $joiningDate,
                ]);
                flash('success', 'Teacher created.');
            }
        } catch (PDOException $exception) {
            flash('error', 'Email already exists.');
        }

        redirect('teachers.php');
    }
}

$id = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editTeacher = null;
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM teachers WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $editTeacher = $stmt->fetch() ?: null;
}

$stmt = $pdo->query('SELECT * FROM teachers ORDER BY created_at DESC');
$teachers = $stmt->fetchAll();

?>
<div class="page-title">
    <h1><i class="fa-solid fa-chalkboard-user"></i> Teachers</h1>
    <div class="actions">
        <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
    </div>
</div>

<div class="card">
    <h2><?= $editTeacher ? 'Edit Teacher' : 'Add Teacher' ?></h2>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= e($editTeacher['id'] ?? 0) ?>">
        <div class="form-grid">
            <label>
                Name
                <input type="text" name="name" value="<?= e($editTeacher['name'] ?? '') ?>" required>
            </label>
            <label>
                Email
                <input type="email" name="email" value="<?= e($editTeacher['email'] ?? '') ?>" required>
            </label>
            <label>
                Phone
                <input type="text" name="phone" value="<?= e($editTeacher['phone'] ?? '') ?>">
            </label>
            <label>
                Address
                <input type="text" name="address" value="<?= e($editTeacher['address'] ?? '') ?>">
            </label>
            <label>
                Qualification
                <input type="text" name="qualification" value="<?= e($editTeacher['qualification'] ?? '') ?>">
            </label>
            <label>
                Joining Date
                <input type="date" name="joining_date" value="<?= e($editTeacher['joining_date'] ?? '') ?>">
            </label>
        </div>
        <button type="submit" style="margin-top: 16px;"><?= $editTeacher ? 'Update Teacher' : 'Create Teacher' ?></button>
        <?php if ($editTeacher): ?>
            <a class="button secondary" href="teachers.php" style="margin-top: 16px;">Cancel</a>
        <?php endif; ?>
    </form>
</div>

<div class="card" style="margin-top: 24px;">
    <h2>Import Teachers</h2>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="action" value="import">
        <div class="form-grid">
            <label>
                CSV File
                <input type="file" name="csv_file" accept=".csv" required>
            </label>
        </div>
        <button type="submit" style="margin-top: 16px;"><i class="fa-solid fa-upload"></i> Import CSV</button>
    </form>
    <p class="muted" style="margin-top: 8px;">Expected columns: name, email, phone, address, qualification, joining_date</p>
</div>

<div class="card" style="margin-top: 24px;">
    <fieldset style="border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; margin: 0;">
        <legend style="font-weight: 700; padding: 0 8px; color: #172033;">Teacher List</legend>
        <?php if ($teachers): ?>
            <?php foreach ($teachers as $teacher): ?>
                <div style="border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; margin-bottom: 16px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
                        <div>
                            <strong style="font-size: 1.05rem;"><?= e($teacher['name']) ?></strong>
                            <div class="muted" style="font-size: 13px;">
                                <?= e($teacher['email']) ?> &nbsp;·&nbsp; <?= e($teacher['phone'] ?? '-') ?>
                            </div>
                        </div>
                        <div class="actions">
                            <a class="button secondary" href="teachers.php?edit=<?= e($teacher['id']) ?>">Edit</a>
                            <form method="post" onsubmit="return confirm('Delete this teacher?');" style="display: inline;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= e($teacher['id']) ?>">
                                <button type="submit" class="danger">Delete</button>
                            </form>
                        </div>
                    </div>
                    <div style="display: flex; gap: 24px; flex-wrap: wrap; margin-top: 10px; font-size: 14px;">
                        <div><span class="muted">Qualification:</span> <?= e($teacher['qualification'] ?? '-') ?></div>
                        <div><span class="muted">Joining Date:</span> <?= e($teacher['joining_date'] ?? '-') ?></div>
                        <?php if (!empty($teacher['address'])): ?>
                            <div><span class="muted">Address:</span> <?= e($teacher['address']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="muted">No teachers found.</p>
        <?php endif; ?>
    </fieldset>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
