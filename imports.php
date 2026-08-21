<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'super_admin', 'school_admin']);

$error = '';
$message = '';

$classes = $pdo->query('SELECT id, name, section FROM classes ORDER BY name ASC, section ASC')->fetchAll();
$terms = $pdo->query('SELECT * FROM assessment_terms ORDER BY created_at DESC')->fetchAll();

if (is_post() && isset($_POST['action']) && $_POST['action'] === 'import_students') {
    $classId = (int) ($_POST['class_id'] ?? 0);
    $section = trim((string) ($_POST['section'] ?? ''));
    $pasteData = trim((string) ($_POST['paste_data'] ?? ''));
    $imported = 0;
    $errors = [];

    if ($classId <= 0) {
        $errors[] = 'Please select a class.';
    } elseif ($pasteData === '') {
        $errors[] = 'Please paste student data.';
    } else {
        $lines = explode("\n", $pasteData);
        $header = null;
        foreach ($lines as $lineIndex => $line) {
            $line = trim($line);
            if ($line === '') continue;
            
            $cells = str_getcsv($line);
            if ($header === null) {
                $header = array_map('trim', array_map('strtolower', $cells));
                continue;
            }
            
            $row = array_combine($header, $cells);
            if (!$row) continue;
            
            $firstName = trim((string) ($row['first name'] ?? $row['first_name'] ?? ''));
            $lastName = trim((string) ($row['last name'] ?? $row['last_name'] ?? ''));
            $gender = strtolower(trim((string) ($row['gender'] ?? '')));
            $parentPhone = trim((string) ($row['parent phone'] ?? $row['parent_phone'] ?? $row['phone'] ?? ''));
            $parentEmail = trim((string) ($row['parent email'] ?? $row['parent_email'] ?? $row['email'] ?? ''));
            $studentSection = trim((string) ($row['section'] ?? $section));
            
            if ($firstName === '' && $lastName === '') {
                $errors[] = "Row " . ($lineIndex + 1) . ": First name and last name are required.";
                continue;
            }
            
            if ($gender === '' || !in_array($gender, ['male', 'female', 'other'], true)) {
                $gender = 'male';
            }
            
            $name = trim($firstName . ' ' . $lastName);
            $admissionNo = 'ADM-' . strtoupper(substr(uniqid(), -6));
            $passwordHash = password_hash('password123', PASSWORD_DEFAULT);
            $plainPassword = 'password123';
            
            try {
                $stmt = $pdo->prepare('INSERT INTO students (admission_no, name, gender, dob, class_id, guardian_name, guardian_phone, status, password_hash, plain_password) VALUES (:admission_no, :name, :gender, :dob, :class_id, :guardian_name, :guardian_phone, :status, :password_hash, :plain_password)');
                $stmt->execute([
                    'admission_no' => $admissionNo,
                    'name' => $name,
                    'gender' => $gender,
                    'dob' => null,
                    'class_id' => $classId,
                    'guardian_name' => trim(($firstName ?? '') . ' ' . ($lastName ?? '')),
                    'guardian_phone' => $parentPhone ?: null,
                    'status' => 'active',
                    'password_hash' => $passwordHash,
                    'plain_password' => $plainPassword,
                ]);
                $imported++;
            } catch (PDOException $e) {
                $errors[] = "Row " . ($lineIndex + 1) . ": " . $e->getMessage();
            }
        }
        
        if ($imported > 0) {
            $message = "Successfully imported {$imported} student(s). Default password: password123";
        }
        if (!empty($errors)) {
            $error = implode('<br>', $errors);
        }
    }
}

if (isset($_GET['download'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="assessment_template_' . date('Y-m-d') . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['student_id', 'subject_id', 'ca_score', 'exam_score']);
    fputcsv($output, ['1', '1', '25.5', '55.0']);
    fputcsv($output, ['2', '1', '28.0', '62.0']);
    fclose($output);
    exit;
}

if (is_post() && isset($_FILES['csv_file'])) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'import') {
        $termId = (int) ($_POST['term_id'] ?? 0);
        $file = $_FILES['csv_file']['tmp_name'];
        if (($handle = fopen($file, 'r')) !== false) {
            $header = fgetcsv($handle);
            $count = 0;
            while (($row = fgetcsv($handle)) !== false) {
                $data = array_combine($header, $row);
                try {
                    $studentId = (int) ($data['student_id'] ?? $data['Student ID'] ?? 0);
                    $subjectId = (int) ($data['subject_id'] ?? $data['Subject ID'] ?? 0);
                    $caScore = $data['ca_score'] ?? $data['CA Score'] ?? null;
                    $examScore = $data['exam_score'] ?? $data['Exam Score'] ?? null;
                    
                    $caScore = $caScore !== '' && $caScore !== null ? (float) $caScore : null;
                    $examScore = $examScore !== '' && $examScore !== null ? (float) $examScore : null;
                    
                    if ($studentId > 0 && $subjectId > 0) {
                        $totalScore = ($caScore ?? 0) + ($examScore ?? 0);
                        $stmt = $pdo->prepare('SELECT grade, remark FROM grading_rules WHERE :score BETWEEN min_score AND max_score AND scheme = "GES" LIMIT 1');
                        $stmt->execute(['score' => $totalScore]);
                        $row = $stmt->fetch();
                        $grade = $row ? $row['grade'] : 'F9';
                        $remarks = $row ? $row['remark'] : 'Fail';
                        
                        $stmt = $pdo->prepare('
                            INSERT INTO assessments (student_id, subject_id, term_id, ca_score, exam_score, grade, remarks) 
                            VALUES (:student_id, :subject_id, :term_id, :ca_score, :exam_score, :grade, :remarks)
                            ON DUPLICATE KEY UPDATE ca_score = VALUES(ca_score), exam_score = VALUES(exam_score), grade = VALUES(grade), remarks = VALUES(remarks)
                        ');
                        $stmt->execute([
                            'student_id' => $studentId,
                            'subject_id' => $subjectId,
                            'term_id' => $termId,
                            'ca_score' => $caScore,
                            'exam_score' => $examScore,
                            'grade' => $grade,
                            'remarks' => $remarks
                        ]);
                        $count++;
                    }
                } catch (PDOException $e) {}
            }
            fclose($handle);
            $message = "Imported {$count} assessment records.";
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-title">
    <h1><i class="fa-solid fa-file-import"></i> Bulk Import Assessments</h1>
    <div class="actions">
        <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
    </div>
</div>

<div class="card">
    <h2>CSV Import</h2>
    <?php if ($message): ?>
        <div class="alert alert-success"><?= e($message) ?></div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <div class="form-grid">
            <label>
                <i class="fa-solid fa-calendar-days"></i> Term
                <select name="term_id" required>
                    <?php foreach ($terms as $t): ?>
                        <option value="<?= e($t['id']) ?>"><?= e($t['name']) ?> (<?= e($t['academic_year']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <i class="fa-solid fa-file-csv"></i> CSV File
                <input type="file" name="csv_file" accept=".csv" required>
            </label>
        </div>
        <p class="muted">Columns: student_id, subject_id, ca_score, exam_score</p>
        <button type="submit" style="margin-top: 16px;"><i class="fa-solid fa-file-import"></i> Import Assessments</button>
    </form>
    <div style="margin-top: 16px;">
        <a href="imports.php?download=1" class="button secondary"><i class="fa-solid fa-download"></i> Download Template</a>
    </div>
</div>

<div class="card" style="margin-top: 24px;">
    <h2><i class="fa-solid fa-user-graduate"></i> Import Students</h2>
    <p class="muted">Paste a list of students below. Default password for all imported students: <strong>password123</strong></p>
    <?php if ($message): ?>
        <div class="alert alert-success"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post">
        <input type="hidden" name="action" value="import_students">
        <div class="form-grid">
            <label>
                <i class="fa-solid fa-school"></i> Class
                <select name="class_id" required>
                    <option value="">Select Class</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= e($c['id']) ?>"><?= e($c['name']) ?> <?= e($c['section'] ?? '') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <i class="fa-solid fa-layer-group"></i> Section
                <input type="text" name="section" placeholder="e.g. A, B, C">
            </label>
        </div>
        <label style="margin-top: 16px;">
            <i class="fa-solid fa-table"></i> Student Data
            <textarea name="paste_data" rows="12" required placeholder="First Name,Last Name,Gender,Section,Parent Phone,Parent Email&#10;John,Doe,male,A,0241234567,parent@example.com&#10;Jane,Smith,female,B,0247654321,parent2@example.com" style="font-family: monospace; font-size: 13px; white-space: pre; overflow-x: auto;"></textarea>
        </label>
        <p class="muted" style="margin-top: 8px;">Columns: First Name, Last Name, Gender, Section, Parent Phone, Parent Email (header row required)</p>
        <button type="submit" style="margin-top: 16px;"><i class="fa-solid fa-file-import"></i> Import Students</button>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>