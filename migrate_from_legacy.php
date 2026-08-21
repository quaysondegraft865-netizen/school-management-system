<?php
/**
 * Legacy Database Migration Script
 *
 * Migrates data from the old `open` database schema to the new `school_management` schema.
 *
 * Usage:
 *   1. Import the legacy database: mysql -u root -p open < _archive_legacy/legacy_open_database.sql
 *   2. Run this script: php migrate_from_legacy.php
 */

$config = require __DIR__ . '/config.php';

$legacyDsn = "mysql:host={$config['db_host']};dbname=open;charset={$config['db_charset']}";
$newDsn = "mysql:host={$config['db_host']};dbname={$config['db_name']};charset={$config['db_charset']}";

try {
    $legacy = new PDO($legacyDsn, $config['db_user'], $config['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $new = new PDO($newDsn, $config['db_user'], $config['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage() . "\n");
}

$log = function (string $msg) {
    echo "[MIGRATION] " . $msg . "\n";
};

$log("Starting legacy data migration...");

// ------------------------------------------------------------------
// 1. Migrate Schools
// ------------------------------------------------------------------
$log("Migrating schools...");
$schools = $legacy->query('SELECT * FROM settings WHERE type = "system_name"')->fetchAll();
$schoolId = null;

if (!empty($schools)) {
    $schoolCode = 'SCH-' . strtoupper(substr(uniqid(), -8));
    $stmt = $new->prepare('INSERT INTO schools (school_code, code, name, address, phone, email, status, subscription_status, settings) VALUES (:school_code, :code, :name, :address, :phone, :email, "active", "trial", :settings)');
    $stmt->execute([
        'school_code' => $schoolCode,
        'code' => $schoolCode,
        'name' => $schools[0]['description'] ?: 'Migrated School',
        'address' => null,
        'phone' => null,
        'email' => null,
        'settings' => json_encode(['migrated_from' => 'legacy_open_db']),
    ]);
    $schoolId = (int) $new->lastInsertId();
    $log("Created school ID: $schoolId");
}

// ------------------------------------------------------------------
// 2. Migrate Teachers
// ------------------------------------------------------------------
$log("Migrating teachers...");
$teachers = $legacy->query('SELECT * FROM teacher')->fetchAll();
$teacherIdMap = [];

foreach ($teachers as $t) {
    $email = $t['email'] ?: 'teacher' . $t['teacher_id'] . '@legacy.local';
    $phone = $t['phone'] ?: null;
    $qualification = $t['qualification'] ?: null;
    $joiningDate = !empty($t['date_of_joining']) ? $t['date_of_joining'] : null;

    $stmt = $new->prepare('INSERT INTO teachers (teacher_code, name, email, phone, address, qualification, joining_date) VALUES (:teacher_code, :name, :email, :phone, :address, :qualification, :joining_date)');
    $stmt->execute([
        'teacher_code' => 'TCH-' . strtoupper(substr(uniqid(), -6)),
        'name' => $t['name'],
        'email' => $email,
        'phone' => $phone,
        'address' => $t['address'] ?: null,
        'qualification' => $qualification,
        'joining_date' => $joiningDate,
    ]);
    $newTeacherId = (int) $new->lastInsertId();
    $teacherIdMap[$t['teacher_id']] = $newTeacherId;

    $passwordHash = password_hash('teacher123', PASSWORD_DEFAULT);
    $stmt = $new->prepare('INSERT INTO users (username, password_hash, full_name, role, teacher_id, phone) VALUES (:username, :password_hash, :full_name, "teacher", :teacher_id, :phone)');
    $stmt->execute([
        'username' => 'teacher' . $newTeacherId,
        'password_hash' => $passwordHash,
        'full_name' => $t['name'],
        'teacher_id' => $newTeacherId,
        'phone' => $phone,
    ]);
}
$log("Migrated " . count($teacherIdMap) . " teachers");

// ------------------------------------------------------------------
// 3. Migrate Classes
// ------------------------------------------------------------------
$log("Migrating classes...");
$classes = $legacy->query('SELECT * FROM class')->fetchAll();
$classIdMap = [];

foreach ($classes as $c) {
    $teacherId = $teacherIdMap[$c['teacher_id']] ?? null;
    $classCode = 'CLS-' . strtoupper(substr(uniqid(), -8));
    $stmt = $new->prepare('INSERT INTO classes (school_id, class_code, name, section, academic_year, class_teacher_id) VALUES (:school_id, :class_code, :name, :section, :academic_year, :class_teacher_id)');
    $stmt->execute([
        'school_id' => $schoolId,
        'class_code' => $classCode,
        'name' => $c['name'],
        'section' => null,
        'academic_year' => date('Y') . '-' . (date('Y') + 1),
        'class_teacher_id' => $teacherId,
    ]);
    $classIdMap[$c['class_id']] = (int) $new->lastInsertId();
}
$log("Migrated " . count($classIdMap) . " classes");

// ------------------------------------------------------------------
// 4. Migrate Subjects
// ------------------------------------------------------------------
$log("Migrating subjects...");
$subjects = $legacy->query('SELECT * FROM subject')->fetchAll();
$subjectIdMap = [];

foreach ($subjects as $s) {
    $classId = $classIdMap[$s['class_id']] ?? null;
    $teacherId = $teacherIdMap[$s['teacher_id']] ?? null;
    if (!$classId) continue;

    $code = 'SUB-' . strtoupper(substr(uniqid(), -6));
    $stmt = $new->prepare('INSERT INTO subjects (name, code, class_id, teacher_id) VALUES (:name, :code, :class_id, :teacher_id)');
    $stmt->execute([
        'name' => $s['name'],
        'code' => $code,
        'class_id' => $classId,
        'teacher_id' => $teacherId,
    ]);
    $subjectIdMap[$s['subject_id']] = (int) $new->lastInsertId();
}
$log("Migrated " . count($subjectIdMap) . " subjects");

// ------------------------------------------------------------------
// 5. Migrate Students
// ------------------------------------------------------------------
$log("Migrating students...");
$students = $legacy->query('SELECT * FROM student')->fetchAll();
$studentIdMap = [];

foreach ($students as $s) {
    $classId = $classIdMap[$s['class_id']] ?? null;
    if (!$classId) continue;

    $admissionNo = 'ADM-' . strtoupper(substr(uniqid(), -8));
    $gender = in_array(strtolower($s['sex']), ['male', 'female']) ? strtolower($s['sex']) : 'other';
    $guardianName = $s['father_name'] ?: $s['mother_name'] ?: '';
    $guardianPhone = $s['phone'] ?: '';
    $dob = !empty($s['birthday']) ? date('Y-m-d', strtotime(str_replace('/', '-', $s['birthday']))) : null;

    $stmt = $new->prepare('INSERT INTO students (admission_no, name, gender, dob, phone, email, address, class_id, guardian_name, guardian_phone, enrollment_date, status, password_hash) VALUES (:admission_no, :name, :gender, :dob, :phone, :email, :address, :class_id, :guardian_name, :guardian_phone, :enrollment_date, "active", :password_hash)');
    $stmt->execute([
        'admission_no' => $admissionNo,
        'name' => $s['name'],
        'gender' => $gender,
        'dob' => $dob,
        'phone' => $s['phone'] ?: null,
        'email' => $s['email'] ?: null,
        'address' => $s['address'] ?: null,
        'class_id' => $classId,
        'guardian_name' => $guardianName,
        'guardian_phone' => $guardianPhone,
        'enrollment_date' => !empty($s['am_date']) ? date('Y-m-d', strtotime(str_replace('/', '-', $s['am_date']))) : null,
        'password_hash' => password_hash('student123', PASSWORD_DEFAULT),
    ]);
    $newStudentId = (int) $new->lastInsertId();
    $studentIdMap[$s['student_id']] = $newStudentId;
}
$log("Migrated " . count($studentIdMap) . " students");

// ------------------------------------------------------------------
// 6. Migrate Attendance
// ------------------------------------------------------------------
$log("Migrating attendance...");
$attendance = $legacy->query('SELECT * FROM attendance')->fetchAll();
$migratedAttendance = 0;

foreach ($attendance as $a) {
    $newStudentId = $studentIdMap[$a['student_id']] ?? null;
    if (!$newStudentId) continue;

    $statusMap = [
        '1' => 'present',
        '2' => 'absent',
        '3' => 'excused',
        '4' => 'late',
        '5' => 'late',
        '0' => 'absent',
    ];
    $newStatus = $statusMap[(string) $a['status']] ?? 'absent';

    $stmt = $new->prepare('INSERT IGNORE INTO attendance (student_id, class_id, attendance_date, status, remarks) VALUES (:student_id, :class_id, :attendance_date, :status, :remarks)');
    $stmt->execute([
        'student_id' => $newStudentId,
        'class_id' => null,
        'attendance_date' => $a['date'],
        'status' => $newStatus,
        'remarks' => $a['session'] ?: null,
    ]);
    $migratedAttendance++;
}
$log("Migrated $migratedAttendance attendance records");

// ------------------------------------------------------------------
// 7. Migrate Marks/Assessments
// ------------------------------------------------------------------
$log("Migrating marks...");
$marks = $legacy->query('SELECT * FROM mark')->fetchAll();
$migratedMarks = 0;

foreach ($marks as $m) {
    $newStudentId = $studentIdMap[$m['student_id']] ?? null;
    $newSubjectId = $subjectIdMap[$m['subject_id']] ?? null;
    if (!$newStudentId || !$newSubjectId) continue;

    $caScore = ($m['class_score1'] + $m['class_score2'] + $m['class_score3']) / 3;
    $examScore = $m['exam_score'];
    $total = $caScore + $examScore;

    $gradeStmt = $new->prepare('SELECT grade FROM grading_rules WHERE :total BETWEEN min_score AND max_score AND scheme = "GES" LIMIT 1');
    $gradeStmt->execute(['total' => $total]);
    $gradeRow = $gradeStmt->fetch();
    $grade = $gradeRow ? $gradeRow['grade'] : 'F9';

    $termId = 1;
    $termStmt = $new->query('SELECT id FROM assessment_terms LIMIT 1');
    $term = $termStmt->fetch();
    if ($term) $termId = (int) $term['id'];

    $stmt = $new->prepare('INSERT IGNORE INTO assessments (student_id, subject_id, term_id, ca_score, exam_score, grade, remarks) VALUES (:student_id, :subject_id, :term_id, :ca_score, :exam_score, :grade, :remarks)');
    $stmt->execute([
        'student_id' => $newStudentId,
        'subject_id' => $newSubjectId,
        'term_id' => $termId,
        'ca_score' => round($caScore, 2),
        'exam_score' => $examScore,
        'grade' => $grade,
        'remarks' => $m['comment'] ?: null,
    ]);
    $migratedMarks++;
}
$log("Migrated $migratedMarks assessment records");

// ------------------------------------------------------------------
// 8. Migrate Parents
// ------------------------------------------------------------------
$log("Migrating parents...");
$parents = $legacy->query('SELECT * FROM parent')->fetchAll();
$parentIdMap = [];

foreach ($parents as $p) {
    $username = 'parent' . $p['parent_id'];
    $passwordHash = password_hash('parent123', PASSWORD_DEFAULT);

    $stmt = $new->prepare('INSERT INTO users (username, password_hash, full_name, role, phone) VALUES (:username, :password_hash, :full_name, "parent", :phone)');
    $stmt->execute([
        'username' => $username,
        'password_hash' => $passwordHash,
        'full_name' => $p['name'],
        'phone' => $p['phone'] ?: null,
    ]);
    $newParentId = (int) $new->lastInsertId();
    $parentIdMap[$p['parent_id']] = $newParentId;
}
$log("Migrated " . count($parentIdMap) . " parents");

// ------------------------------------------------------------------
// 9. Migrate Student-Parent Links
// ------------------------------------------------------------------
$log("Migrating student-parent links...");
$links = 0;
foreach ($students as $s) {
    if (empty($s['parent_id'])) continue;
    $newStudentId = $studentIdMap[$s['student_id']] ?? null;
    $newParentId = $parentIdMap[$s['parent_id']] ?? null;
    if (!$newStudentId || !$newParentId) continue;

    $new->prepare('INSERT IGNORE INTO student_guardians (student_id, guardian_user_id, relationship) VALUES (:student_id, :guardian_user_id, "parent")')
        ->execute(['student_id' => $newStudentId, 'guardian_user_id' => $newParentId]);
    $new->prepare('UPDATE students SET guardian_id = :guardian_id WHERE id = :id AND guardian_id IS NULL')
        ->execute(['guardian_id' => $newParentId, 'id' => $newStudentId]);
    $links++;
}
$log("Migrated $links student-parent links");

// ------------------------------------------------------------------
// 10. Create Default Admin User
// ------------------------------------------------------------------
$log("Creating default admin user...");
$adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
$stmt = $new->prepare('INSERT IGNORE INTO users (username, password_hash, full_name, role) VALUES ("admin", :password_hash, "Administrator", "admin")');
$stmt->execute(['password_hash' => $adminPassword]);
$log("Default admin created: username=admin, password=admin123");

// ------------------------------------------------------------------
// Summary
// ------------------------------------------------------------------
$log("Migration completed successfully!");
$log("Summary:");
$log("  - Schools: " . ($schoolId ? 1 : 0));
$log("  - Teachers: " . count($teacherIdMap));
$log("  - Classes: " . count($classIdMap));
$log("  - Subjects: " . count($subjectIdMap));
$log("  - Students: " . count($studentIdMap));
$log("  - Parents: " . count($parentIdMap));
$log("  - Attendance records: $migratedAttendance");
$log("  - Assessment records: $migratedMarks");
$log("");
$log("Next steps:");
$log("  1. Verify the data in phpMyAdmin");
$log("  2. Login with admin / admin123");
$log("  3. Teachers can login with username 'teacher{N}' / teacher123");
$log("  4. Students can login with their admission number / student123");
$log("  5. Parents can login with username 'parent{N}' / parent123");
