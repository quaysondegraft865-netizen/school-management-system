<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'teacher', 'super_admin', 'school_admin']);

function calculateGrade($score) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT grade, remark FROM grading_rules WHERE :score BETWEEN min_score AND max_score AND scheme = "GES" LIMIT 1');
    $stmt->execute(['score' => $score]);
    $row = $stmt->fetch();
    return $row ? $row['grade'] : 'F9';
}

$error = '';
$message = '';
$termId = (int) ($_GET['term'] ?? 0);
$classId = (int) ($_GET['class'] ?? 0);

$teacherId = current_user()['id'] ?? null;

$term = null;
$classes = [];
$subjects = [];
$students = [];
$assessments = [];

$activeTerm = $pdo->query('SELECT * FROM assessment_terms WHERE status = "active" ORDER BY created_at DESC LIMIT 1')->fetch();

if ($classId > 0 && $termId == 0) {
    $termId = $activeTerm['id'] ?? 1;
}

if ($termId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM assessment_terms WHERE id = :id');
    $stmt->execute(['id' => $termId]);
    $term = $stmt->fetch();
}

$stmt = $pdo->prepare('SELECT c.id, c.name, c.section FROM classes c WHERE c.class_teacher_id = :teacher_id');
$stmt->execute(['teacher_id' => $teacherId]);
$classes = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT DISTINCT c.id, c.name, c.section FROM classes c JOIN subjects s ON s.class_id = c.id WHERE s.teacher_id = :teacher_id');
$stmt->execute(['teacher_id' => $teacherId]);
$subjectClasses = $stmt->fetchAll();

foreach ($subjectClasses as $sc) {
    $found = false;
    foreach ($classes as $c) {
        if ($c['id'] == $sc['id']) { $found = true; break; }
    }
    if (!$found) $classes[] = $sc;
}

$selectedClass = null;
if ($classId > 0) {
    foreach ($classes as $c) {
        if ($c['id'] == $classId) {
            $selectedClass = $c;
            break;
        }
    }
}

$terms = $pdo->query('SELECT * FROM assessment_terms ORDER BY created_at DESC')->fetchAll();

if ($classId > 0 && $termId == 0) {
    $termId = $activeTerm['id'] ?? 1;
    $stmt = $pdo->prepare('SELECT * FROM assessment_terms WHERE id = :id');
    $stmt->execute(['id' => $termId]);
    $term = $stmt->fetch();
}

if ($classId > 0 && $termId > 0) {
    $stmt = $pdo->prepare('SELECT c.class_teacher_id FROM classes c WHERE c.id = :class_id');
    $stmt->execute(['class_id' => $classId]);
    $cls = $stmt->fetch();
    
    $isClassTeacher = $cls && (string)$cls['class_teacher_id'] === (string)$teacherId;
    
    $stmt = $pdo->prepare('SELECT * FROM subjects WHERE class_id = :class_id ORDER BY name ASC');
    $stmt->execute(['class_id' => $classId]);
    $subjects = $stmt->fetchAll();
    
    $stmt = $pdo->prepare('SELECT * FROM students WHERE class_id = :class_id ORDER BY name ASC');
    $stmt->execute(['class_id' => $classId]);
    $students = $stmt->fetchAll();
    
    foreach ($students as $student) {
        foreach ($subjects as $subject) {
            $stmt = $pdo->prepare('SELECT * FROM assessments WHERE student_id = :student_id AND subject_id = :subject_id AND term_id = :term_id');
            $stmt->execute([
                'student_id' => $student['id'],
                'subject_id' => $subject['id'],
                'term_id' => $termId
            ]);
            $assessment = $stmt->fetch();
            $assessments[$subject['id']][$student['id']] = $assessment ?? [
                'ca_score' => '',
                'exam_score' => '',
                'grade' => '',
                'remarks' => '',
                'teacher_comment' => ''
            ];
        }
    }
}

if (is_post()) {
    $studentId = (int) ($_POST['student_id'] ?? 0);
    $subjectId = (int) ($_POST['subject_id'] ?? 0);
    $caScore = $_POST['ca_score'] === '' ? null : (float) $_POST['ca_score'];
    $examScore = $_POST['exam_score'] === '' ? null : (float) $_POST['exam_score'];
    $teacherComment = trim((string) ($_POST['teacher_comment'] ?? ''));
    
    if ($caScore !== null && ($caScore < 0 || $caScore > 30)) {
        $error = 'CA score must be between 0 and 30.';
    } elseif ($examScore !== null && ($examScore < 0 || $examScore > 70)) {
        $error = 'Exam score must be between 0 and 70.';
    } else {
        $totalScore = ($caScore ?? 0) + ($examScore ?? 0);
        $grade = calculateGrade($totalScore);
        $remarkStmt = $pdo->prepare('SELECT remark FROM grading_rules WHERE :score BETWEEN min_score AND max_score AND scheme = "GES" LIMIT 1');
        $remarkStmt->execute(['score' => $totalScore]);
        $remarkRow = $remarkStmt->fetch();
        $remarks = $remarkRow ? $remarkRow['remark'] : 'Fail';
        
        $stmt = $pdo->prepare('INSERT INTO assessments (student_id, subject_id, term_id, ca_score, exam_score, grade, remarks, teacher_comment) VALUES (:student_id, :subject_id, :term_id, :ca_score, :exam_score, :grade, :remarks, :teacher_comment) ON DUPLICATE KEY UPDATE ca_score = VALUES(ca_score), exam_score = VALUES(exam_score), grade = VALUES(grade), remarks = VALUES(remarks), teacher_comment = VALUES(teacher_comment)');
        $stmt->execute([
            'student_id' => $studentId,
            'subject_id' => $subjectId,
            'term_id' => $termId,
            'ca_score' => $caScore,
            'exam_score' => $examScore,
            'grade' => $grade,
            'remarks' => $remarks,
            'teacher_comment' => $teacherComment
        ]);
        
        $message = 'Assessment saved.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Teacher Dashboard - Nkroful Agric SHS</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body { background: #f3f6fb; font-family: Arial, sans-serif; }
        .app { display: block; min-height: 100vh; }
        .content { padding: 32px; }
        .card { background: #fff; border-radius: 14px; box-shadow: 0 8px 24px rgba(15, 23, 42, .08); padding: 24px; margin-bottom: 24px; }
        .page-title { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 24px; }
        .page-title h1 { margin: 0; }
        .button { border: 0; border-radius: 10px; padding: 10px 16px; background: #2563eb; color: #fff; font: inherit; font-weight: 700; cursor: pointer; display: inline-block; text-decoration: none; }
        .button.secondary { background: #64748b; }
        .badge { display: inline-block; border-radius: 999px; padding: 4px 10px; font-size: 12px; background: #e0f2fe; color: #075985; }
        .form-grid { display: flex; gap: 16px; flex-wrap: wrap; }
        .form-grid label { display: flex; flex-direction: column; gap: 6px; min-width: 200px; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border-bottom: 1px solid #e2e8f0; padding: 12px; text-align: left; vertical-align: top; }
        th { background: #f8fafc; font-size: 13px; text-transform: uppercase; letter-spacing: .04em; }
        .actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .muted { color: #64748b; }
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 16px; }
        .alert-success { background: #dcfce7; color: #166534; }
        .alert-error { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>
<div class="app">
    <main class="content">
        <div class="page-title">
            <h1><i class="fa-solid fa-chalkboard-user"></i> Teacher Dashboard</h1>
            <div class="actions">
                <a href="teacher_login.php" class="button secondary"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </div>
        </div>

        <div class="card">
            <p style="margin: 0; font-size: 16px; color: #172033;">
                Hello, <strong><?= e(current_user()['full_name'] ?? 'Teacher') ?></strong>! 
                Welcome to your assessment dashboard.
            </p>
            <?php if ($activeTerm): ?>
                <p class="muted" style="margin: 4px 0 0 0; font-size: 14px;">
                    Current active term: <strong><?= e($activeTerm['name']) ?> (<?= e($activeTerm['academic_year']) ?>)</strong>
                </p>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2 style="margin-top: 0; margin-bottom: 16px;">Quick Actions</h2>
            <div class="actions" style="flex-wrap: wrap;">
                <a href="sba_scores.php" class="button secondary"><i class="fa-solid fa-calculator"></i> Enter SBA Scores</a>
                <a href="exams.php" class="button secondary"><i class="fa-solid fa-file-pen"></i> Online Exams</a>
                <a href="lesson_plans.php" class="button secondary"><i class="fa-solid fa-book-open"></i> Lesson Plans</a>
                <a href="exercises.php" class="button secondary"><i class="fa-solid fa-dumbbell"></i> Exercises</a>
                <a href="assessment.php" class="button secondary"><i class="fa-solid fa-file-pen"></i> Classic Assessment</a>
                <a href="timetable.php" class="button secondary"><i class="fa-solid fa-calendar-days"></i> Timetable</a>
            </div>
        </div>

        <div class="card">
            <form method="get">
                <div class="form-grid">
                    <label>
                        <i class="fa-solid fa-calendar-days"></i> Term
                        <select name="term" onchange="this.form.submit()">
                            <option value="">Select Term</option>
                            <?php foreach ($terms as $t): ?>
                                <option value="<?= e($t['id']) ?>" <?= $termId == $t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?> (<?= e($t['academic_year']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>
                        <i class="fa-solid fa-school"></i> Class
                        <select name="class" onchange="this.form.submit()">
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?= e($c['id']) ?>" <?= $classId == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?> <?= e($c['section'] ?? '') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
            </form>
        </div>

        <?php if ($term && $classId > 0): ?>
        <div class="card" style="margin-top: 24px;">
            <h2>Assessment Entry - <?= e($term['name']) ?></h2>
            <?php if ($selectedClass): ?>
                <p class="muted" style="margin-top: 4px; font-size: 14px;">
                    <i class="fa-solid fa-school"></i> Class: <strong><?= e($selectedClass['name']) ?><?= $selectedClass['section'] ? ' - ' . e($selectedClass['section']) : '' ?></strong>
                </p>
            <?php endif; ?>
            <?php if ($message): ?>
                <div class="alert alert-success"><?= e($message) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endif; ?>
            
            <?php if (!$subjects): ?>
                <p class="muted">No subjects found for this class. <a href="subjects.php">Add subjects</a> first.</p>
            <?php elseif (!$students): ?>
                <p class="muted">No students found in this class.</p>
            <?php else: ?>
            <div style="margin-bottom: 16px;">
                <strong>Students:</strong>
                <span class="muted"><?= count($students) ?> student<?= count($students) === 1 ? '' : 's' ?> in this class</span>
                <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px;">
                    <?php foreach ($students as $student): ?>
                        <span class="badge" style="background: #e0f2fe; color: #075985;"><?= e($student['name']) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Adm No</th>
                            <?php foreach ($subjects as $s): ?>
                                <th style="text-align: center;"><?= e($s['name']) ?><br><small>CA | Ex | Grade</small></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td><strong><?= e($student['name']) ?></strong></td>
                                <td><code><?= e($student['admission_no']) ?></code></td>
                                <?php foreach ($subjects as $subject): 
                                    $asmt = $assessments[$subject['id']][$student['id']] ?? [];
                                    $ca = $asmt['ca_score'] ?? '';
                                    $ex = $asmt['exam_score'] ?? '';
                                    $grade = $asmt['grade'] ?? '';
                                ?>
                                    <td style="padding: 8px;">
                                        <form method="post" style="display: flex; flex-direction: column; gap: 4px; align-items: center;">
                                            <input type="hidden" name="student_id" value="<?= e($student['id']) ?>">
                                            <input type="hidden" name="subject_id" value="<?= e($subject['id']) ?>">
                                            <input type="number" name="ca_score" min="0" max="30" step="0.1" value="<?= e($ca) ?>" style="width: 50px; padding: 4px; font-weight: bold; color: #2563eb;" placeholder="CA">
                                            <input type="number" name="exam_score" min="0" max="70" step="0.1" value="<?= e($ex) ?>" style="width: 50px; padding: 4px; font-weight: bold; color: #dc2626;" placeholder="Ex">
                                            <?php if ($grade): ?>
                                                <span class="badge" style="background: #16a34a;"><?= e($grade) ?></span>
                                            <?php endif; ?>
                                            <button type="submit" style="padding: 2px 8px; font-size: 0.8rem;"><i class="fa-solid fa-save"></i></button>
                                        </form>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="muted" style="margin-top: 16px;">CA = Continuous Assessment (0-30), Exam = Examination (0-70), Total = 100</p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

    </main>
</div>
</body>
</html>