<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

function handle_passport_upload(array $file, ?int $studentId): array
{
    $targetDir = __DIR__ . '/uploads/';
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    $tmp = $file['tmp_name'] ?? '';
    if (!is_uploaded_file($tmp)) {
        return ['error' => 'Passport upload failed.', 'filename' => null];
    }

    if (@getimagesize($tmp) === false) {
        return ['error' => 'The file is not a valid image.', 'filename' => null];
    }

    $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) {
        return ['error' => 'Allowed image types: jpg, jpeg, png, webp, gif.', 'filename' => null];
    }

    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        return ['error' => 'Passport image must be 2MB or smaller.', 'filename' => null];
    }

    $base = $studentId > 0 ? $studentId : time();
    $filename = 'passport_' . $base . '_' . time() . '.' . $ext;

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    if (!move_uploaded_file($tmp, $targetDir . $filename)) {
        return ['error' => 'Could not save the passport image.', 'filename' => null];
    }

    return ['error' => null, 'filename' => $filename];
}

function generate_link_code(PDO $pdo): string
{
    do {
        $code = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
        $stmt = $pdo->prepare('SELECT id FROM students WHERE link_code = :link_code');
        $stmt->execute(['link_code' => $code]);
    } while ($stmt->fetch());

    return $code;
}

require_role(['admin', 'teacher', 'super_admin', 'school_admin']);
require_once __DIR__ . '/includes/header.php';

if (is_post() && isset($_FILES['csv_file'])) {
    $action = (string) ($_POST['action'] ?? '');
    
    if ($action === 'import') {
        $file = $_FILES['csv_file']['tmp_name'];
        if (($handle = fopen($file, 'r')) !== false) {
            $header = fgetcsv($handle);
            $count = 0;
            $pdo->beginTransaction();
            while (($row = fgetcsv($handle)) !== false) {
                $data = array_combine($header, $row);
                try {
                    $stmt = $pdo->prepare('INSERT INTO students (admission_no, name, gender, dob, skin_colour, phone, email, address, class_id, guardian_name, guardian_phone, enrollment_date, status) VALUES (:admission_no, :name, :gender, :dob, :skin_colour, :phone, :email, :address, :class_id, :guardian_name, :guardian_phone, :enrollment_date, :status)');
                    $stmt->execute([
                        'admission_no' => $data['admission_no'] ?? $data['Admission No'] ?? '',
                        'name' => $data['name'] ?? $data['Name'] ?? '',
                        'gender' => $data['gender'] ?? $data['Gender'] ?? 'male',
                        'dob' => $data['dob'] ?? $data['DOB'] ?? null,
                        'skin_colour' => $data['skin_colour'] ?? $data['Skin Colour'] ?? $data['Skin Color'] ?? null,
                        'phone' => $data['phone'] ?? $data['Phone'] ?? '',
                        'email' => $data['email'] ?? $data['Email'] ?? '',
                        'address' => $data['address'] ?? $data['Address'] ?? '',
                        'class_id' => $data['class_id'] ?? $data['Class ID'] ?? null,
                        'guardian_name' => $data['guardian_name'] ?? $data['Guardian Name'] ?? '',
                        'guardian_phone' => $data['guardian_phone'] ?? $data['Guardian Phone'] ?? '',
                        'enrollment_date' => $data['enrollment_date'] ?? $data['Enrollment Date'] ?? null,
                        'status' => $data['status'] ?? $data['Status'] ?? 'active',
                    ]);
                    $count++;
                } catch (PDOException $e) {}
            }
            $pdo->commit();
            fclose($handle);
            flash('success', "Imported $count students.");
            redirect('students.php');
        }
    }
}

if (is_post()) {
    $id = (int) ($_POST['id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM students WHERE id = :id');
        $stmt->execute(['id' => $id]);
        flash('success', 'Student deleted.');
        redirect('students.php');
    }

    if ($action === 'generate_link_code') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $code = generate_link_code($pdo);
            $pdo->prepare('UPDATE students SET link_code = :link_code, link_code_expires_at = DATE_ADD(NOW(), INTERVAL 7 DAY) WHERE id = :id')
                ->execute(['link_code' => $code, 'id' => $id]);
            flash('success', 'Link code generated (valid for 7 days). Share it with the parent so they can connect this student.');
        }
        redirect('students.php?edit=' . $id);
    }

    $id = (int) ($_POST['id'] ?? 0);
    $admissionNo = trim((string) ($_POST['admission_no'] ?? ''));
    $name = trim((string) ($_POST['name'] ?? ''));
    $gender = (string) ($_POST['gender'] ?? 'male');
    $dob = $_POST['dob'] === '' ? null : (string) $_POST['dob'];
    $skinColour = $_POST['skin_colour'] === '' ? null : (string) $_POST['skin_colour'];
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    $classId = $_POST['class_id'] === '' ? null : (int) $_POST['class_id'];
    $guardianName = trim((string) ($_POST['guardian_name'] ?? ''));
    $guardianPhone = trim((string) ($_POST['guardian_phone'] ?? ''));
    $guardianId = $_POST['guardian_id'] === '' ? null : (int) $_POST['guardian_id'];
    $enrollmentDate = $_POST['enrollment_date'] === '' ? null : (string) $_POST['enrollment_date'];
    $status = (string) ($_POST['status'] ?? 'active');
    $password = trim((string) ($_POST['password'] ?? ''));

    if ($admissionNo === '' || $name === '') {
        flash('error', 'Admission number and name are required.');
    } elseif (!in_array($gender, ['male', 'female', 'other'], true)) {
        flash('error', 'Invalid gender.');
    } elseif ($skinColour !== null && !in_array($skinColour, ['light', 'medium', 'dark', 'other'], true)) {
        flash('error', 'Invalid skin colour.');
    } elseif (!in_array($status, ['active', 'inactive', 'graduated'], true)) {
        flash('error', 'Invalid status.');
    } else {
        try {
            if ($id > 0) {
                $passportPicture = $editStudent['passport_picture'] ?? null;
                $passwordHash = $editStudent['password_hash'] ?? null;

                if (!empty($_FILES['passport_picture']['tmp_name'])) {
                    $upload = handle_passport_upload($_FILES['passport_picture'], $id);
                    if ($upload['error']) {
                        flash('error', $upload['error']);
                    } else {
                        if (!empty($passportPicture)) {
                            @unlink(__DIR__ . '/uploads/' . $passportPicture);
                        }
                        $passportPicture = $upload['filename'];
                    }
                }

                if ($password !== '') {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    $plainPassword = $password;
                } else {
                    $plainPassword = $editStudent['plain_password'] ?? null;
                }

                $stmt = $pdo->prepare('UPDATE students SET admission_no = :admission_no, name = :name, gender = :gender, dob = :dob, skin_colour = :skin_colour, phone = :phone, email = :email, address = :address, class_id = :class_id, guardian_id = :guardian_id, guardian_name = :guardian_name, guardian_phone = :guardian_phone, enrollment_date = :enrollment_date, status = :status, passport_picture = :passport_picture, password_hash = :password_hash, plain_password = :plain_password WHERE id = :id');
                $stmt->execute([
                    'admission_no' => $admissionNo,
                    'name' => $name,
                    'gender' => $gender,
                    'dob' => $dob,
                    'skin_colour' => $skinColour,
                    'phone' => $phone,
                    'email' => $email,
                    'address' => $address,
                    'class_id' => $classId,
                    'guardian_id' => $guardianId,
                    'guardian_name' => $guardianName,
                    'guardian_phone' => $guardianPhone,
                    'enrollment_date' => $enrollmentDate,
                    'status' => $status,
                    'passport_picture' => $passportPicture,
                    'password_hash' => $passwordHash,
                    'plain_password' => $plainPassword,
                    'id' => $id,
                ]);
                flash('success', 'Student updated.');
            } else {
                $passwordHash = $password !== '' ? password_hash($password, PASSWORD_DEFAULT) : null;
                $plainPassword = $password !== '' ? $password : null;
                $stmt = $pdo->prepare('INSERT INTO students (admission_no, name, gender, dob, skin_colour, phone, email, address, class_id, guardian_id, guardian_name, guardian_phone, enrollment_date, status, passport_picture, password_hash, plain_password) VALUES (:admission_no, :name, :gender, :dob, :skin_colour, :phone, :email, :address, :class_id, :guardian_id, :guardian_name, :guardian_phone, :enrollment_date, :status, :passport_picture, :password_hash, :plain_password)');
                $stmt->execute([
                    'admission_no' => $admissionNo,
                    'name' => $name,
                    'gender' => $gender,
                    'dob' => $dob,
                    'skin_colour' => $skinColour,
                    'phone' => $phone,
                    'email' => $email,
                    'address' => $address,
                    'class_id' => $classId,
                    'guardian_id' => $guardianId,
                    'guardian_name' => $guardianName,
                    'guardian_phone' => $guardianPhone,
                    'enrollment_date' => $enrollmentDate,
                    'status' => $status,
                    'passport_picture' => null,
                    'password_hash' => $passwordHash,
                    'plain_password' => $plainPassword,
                ]);
                $newId = (int) $pdo->lastInsertId();

                if (!empty($_FILES['passport_picture']['tmp_name'])) {
                    $upload = handle_passport_upload($_FILES['passport_picture'], $newId);
                    if ($upload['error']) {
                        flash('error', $upload['error']);
                    } else {
                        $pdo->prepare('UPDATE students SET passport_picture = :passport_picture WHERE id = :id')
                            ->execute(['passport_picture' => $upload['filename'], 'id' => $newId]);
                    }
                }

                flash('success', 'Student created.');
            }
        } catch (PDOException $exception) {
            flash('error', 'Admission number must be unique.');
        }

        redirect('students.php');
    }
}

$id = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editStudent = null;
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM students WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $editStudent = $stmt->fetch() ?: null;
}

$stmt = $pdo->query('SELECT * FROM students ORDER BY created_at DESC');
$students = $stmt->fetchAll();

$classes = $pdo->query('SELECT id, name, section FROM classes ORDER BY name ASC, section ASC')->fetchAll();
$guardians = $pdo->query("SELECT id, full_name, username FROM users WHERE role = 'parent' ORDER BY full_name ASC")->fetchAll();
?>
<div class="page-title">
    <h1><i class="fa-solid fa-user-graduate"></i> Students</h1>
    <div class="actions">
        <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
    </div>
</div>

<div class="grid quick-nav-grid">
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
        <h2><?= $editStudent ? 'Edit Student' : 'Add Student' ?></h2>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= e($editStudent['id'] ?? 0) ?>">
            
            <div class="form-section">
                <div class="form-section-title"><i class="fa-solid fa-id-card"></i> Basic Information</div>
                <div class="form-grid">
                    <label>
                        Admission No
                        <div style="display: flex; gap: 8px;">
                            <input type="text" id="admission_no" name="admission_no" value="<?= e($editStudent['admission_no'] ?? '') ?>" required style="flex: 1;">
                            <button type="button" onclick="generateAdmissionNo()" title="Generate random admission number" style="white-space: nowrap; padding: 0 18px; min-height: 48px;"><i class="fa-solid fa-rotate"></i> Generate</button>
                        </div>
                    </label>
                    <label>
                        Full Name
                        <input type="text" name="name" value="<?= e($editStudent['name'] ?? '') ?>" required placeholder="Enter student full name">
                    </label>
                    <label>
                        Gender
                        <select name="gender">
                            <option value="male" <?= ($editStudent['gender'] ?? 'male') === 'male' ? 'selected' : '' ?>>Male</option>
                            <option value="female" <?= ($editStudent['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                            <option value="other" <?= ($editStudent['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                        </select>
                    </label>
                    <label>
                        Skin Colour
                        <select name="skin_colour">
                            <option value="">Prefer not to say</option>
                            <option value="light" <?= ($editStudent['skin_colour'] ?? '') === 'light' ? 'selected' : '' ?>>Light</option>
                            <option value="medium" <?= ($editStudent['skin_colour'] ?? '') === 'medium' ? 'selected' : '' ?>>Medium</option>
                            <option value="dark" <?= ($editStudent['skin_colour'] ?? '') === 'dark' ? 'selected' : '' ?>>Dark</option>
                            <option value="other" <?= ($editStudent['skin_colour'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                        </select>
                    </label>
                    <label>
                        Date of Birth
                        <input type="date" name="dob" value="<?= e($editStudent['dob'] ?? '') ?>">
                    </label>
                    <label>
                        Phone
                        <input type="text" name="phone" value="<?= e($editStudent['phone'] ?? '') ?>" placeholder="Student phone number">
                    </label>
                    <label>
                        Email
                        <input type="email" name="email" value="<?= e($editStudent['email'] ?? '') ?>" placeholder="student@example.com">
                    </label>
                    <label style="grid-column: 1 / -1;">
                        Address
                        <input type="text" name="address" value="<?= e($editStudent['address'] ?? '') ?>" placeholder="Full address">
                    </label>
                </div>
            </div>
            
            <div class="form-section">
                <div class="form-section-title"><i class="fa-solid fa-school"></i> Class & Enrollment</div>
                <div class="form-grid">
                    <label>
                        Class
                        <select name="class_id">
                            <option value="">No class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?= e($class['id']) ?>" <?= (isset($editStudent['class_id']) && (int) $editStudent['class_id'] === (int) $class['id']) ? 'selected' : '' ?>><?= e($class['name']) ?> <?= e($class['section'] ?? '') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>
                        Enrollment Date
                        <input type="date" name="enrollment_date" value="<?= e($editStudent['enrollment_date'] ?? '') ?>">
                    </label>
                    <label>
                        Status
                        <select name="status">
                            <option value="active" <?= ($editStudent['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= ($editStudent['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            <option value="graduated" <?= ($editStudent['status'] ?? '') === 'graduated' ? 'selected' : '' ?>>Graduated</option>
                        </select>
                    </label>
                </div>
            </div>
            
            <div class="form-section">
                <div class="form-section-title"><i class="fa-solid fa-user-group"></i> Guardian Information</div>
                <div class="form-grid">
                    <label>
                        Guardian Name
                        <input type="text" name="guardian_name" value="<?= e($editStudent['guardian_name'] ?? '') ?>" placeholder="Guardian full name">
                    </label>
                    <label>
                        Guardian Phone
                        <input type="text" name="guardian_phone" value="<?= e($editStudent['guardian_phone'] ?? '') ?>" placeholder="Guardian phone number">
                    </label>
                    <label style="grid-column: 1 / -1;">
                        Linked Guardian (Parent Portal)
                        <select name="guardian_id">
                            <option value="">None</option>
                            <?php foreach ($guardians as $guardian): ?>
                                <option value="<?= e($guardian['id']) ?>" <?= (isset($editStudent['guardian_id']) && (int) $editStudent['guardian_id'] === (int) $guardian['id']) ? 'selected' : '' ?>><?= e($guardian['full_name']) ?> (<?= e($guardian['username']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <small class="muted">Link this student to a parent account so they appear in the parent portal. Choose None to unlink.</small>
                    </label>
                    <?php if ($editStudent): ?>
                    <label style="grid-column: 1 / -1;">
                        Parent Link Code
                        <div style="display: flex; gap: 8px; align-items: center;">
                            <input type="text" value="<?= e($editStudent['link_code'] ?? '') ?>" readonly placeholder="Not generated" style="flex: 1;">
                            <button type="submit" name="action" value="generate_link_code" title="Generate a new link code" style="white-space: nowrap; padding: 0 18px; min-height: 48px;"><i class="fa-solid fa-rotate"></i> Generate</button>
                        </div>
                        <small class="muted">
                            <?php if (!empty($editStudent['link_code'])): ?>
                                Code valid until <?= e($editStudent['link_code_expires_at'] ?? 'n/a') ?>. One-time use — it is cleared after a parent links this student. Regenerate for a new code.
                            <?php else: ?>
                                Share this code with the parent. They enter it with the admission number in the parent portal (or during sign-up) to connect this student. It is one-time use and expires after 7 days.
                            <?php endif; ?>
                        </small>
                    </label>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="form-section">
                <div class="form-section-title"><i class="fa-solid fa-lock"></i> Portal Access</div>
                <div class="form-grid">
                    <label>
                        Portal Password
                        <div style="display: flex; gap: 8px;">
                            <input type="text" id="portal_password" name="password" value="" placeholder="Leave blank to keep unchanged" autocomplete="new-password" style="flex: 1;">
                            <button type="button" onclick="generatePortalPassword()" title="Generate random password" style="white-space: nowrap; padding: 0 18px; min-height: 48px;"><i class="fa-solid fa-key"></i> Generate</button>
                        </div>
                        <small class="muted">Used to sign in to the student portal. Leave blank to skip.</small>
                    </label>
                    <label style="grid-column: 1 / -1;">
                        Passport Picture
                        <?php if (!empty($editStudent['passport_picture'])): ?>
                            <img src="uploads/<?= e($editStudent['passport_picture']) ?>" alt="Passport" style="display: block; width: 120px; height: 120px; object-fit: cover; border-radius: 10px; margin-bottom: 12px; border: 2px solid var(--border);">
                        <?php endif; ?>
                        <input type="file" name="passport_picture" accept="image/*" style="padding: 12px;">
                        <small class="muted">JPG, PNG, WEBP or GIF, max 2MB. Leave empty to keep the current picture.</small>
                    </label>
                </div>
            </div>
            
            <button type="submit" style="margin-top: 24px; padding: 14px 28px; font-size: 1rem;"><i class="fa-solid fa-save"></i> <?= $editStudent ? 'Update Student' : 'Create Student' ?></button>
            <?php if ($editStudent): ?>
                <a class="button secondary" href="students.php" style="margin-top: 24px; margin-left: 8px;">Cancel</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="card">
        <h2>Student List</h2>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Photo</th>
                    <th>Adm No</th>
                    <th>Name</th>
                    <th>Gender</th>
                    <th>Skin Colour</th>
                    <th>Class</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($students as $student): 
                    $classKey = array_search($student['class_id'], array_column($classes, 'id'));
                    $class = $classKey !== false ? $classes[$classKey] : null;
                ?>
                    <tr>
                        <td>
                            <?php if (!empty($student['passport_picture'])): ?>
                                <img src="uploads/<?= e($student['passport_picture']) ?>" alt="Passport" style="width: 44px; height: 44px; object-fit: cover; border-radius: 6px; border: 1px solid #e5e7eb;">
                            <?php else: ?>
                                <span class="muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td><code><?= e($student['admission_no']) ?></code></td>
                        <td><?= e($student['name']) ?></td>
                        <td><?= e($student['gender']) ?></td>
                        <td><?= e($student['skin_colour'] ?? '-') ?></td>
                        <td><?= $class ? e($class['name'] . ' ' . ($class['section'] ?? '')) : '-' ?></td>
                        <td><span class="badge"><?= e($student['status']) ?></span></td>
                        <td>
                            <div class="actions">
                                <?php
                                    $whatsappLink = '';
                                    $phone = preg_replace('/[^0-9]/', '', (string) ($student['guardian_phone'] ?? ''));
                                    if ($phone !== '') {
                                        if (str_starts_with($phone, '0')) {
                                            $phone = '233' . substr($phone, 1);
                                        }
                                        $whatsappLink = 'https://wa.me/' . $phone;
                                    }
                                ?>
                                <?php if (!empty($whatsappLink)): ?>
                                    <a href="<?= e($whatsappLink) ?>" target="_blank" rel="noopener" class="whatsapp-btn" title="Contact parent via WhatsApp"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>
                                <?php endif; ?>
                                <a class="button secondary" href="student_portal.php?student_id=<?= e($student['id']) ?>">Portal</a>
                                <a class="button secondary" href="view_student.php?id=<?= e($student['id']) ?>">View</a>
                                <a class="button secondary" href="students.php?edit=<?= e($student['id']) ?>">Edit</a>
                                <form method="post" onsubmit="return confirm('Delete this student?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= e($student['id']) ?>">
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

<div class="card" style="margin-top: 24px;">
    <h2>Import Students</h2>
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
    <p class="muted" style="margin-top: 8px;">Expected columns: admission_no, name, gender, dob, skin_colour, phone, email, address, class_id, guardian_name, guardian_phone, enrollment_date, status</p>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
function generateAdmissionNo() {
    const prefix = 'ST';
    const num = Math.floor(100000 + Math.random() * 900000);
    document.getElementById('admission_no').value = prefix + num;
}

function generatePortalPassword() {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    let pw = '';
    for (let i = 0; i < 10; i++) {
        pw += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    document.getElementById('portal_password').value = pw;
}
</script>
