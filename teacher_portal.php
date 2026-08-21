<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'teacher', 'super_admin', 'school_admin']);

$teacherId = current_user()['id'] ?? null;

$stmt = $pdo->prepare('SELECT * FROM teachers WHERE id = :id');
$stmt->execute(['id' => $teacherId]);
$teacher = $stmt->fetch();

$stmt = $pdo->prepare('SELECT s.*, c.name AS class_name, c.section FROM subjects s JOIN classes c ON c.id = s.class_id WHERE s.teacher_id = :teacher_id');
$stmt->execute(['teacher_id' => $teacherId]);
$assignedSubjects = $stmt->fetchAll();

$activeTerm = $pdo->query('SELECT * FROM assessment_terms WHERE status = "active" ORDER BY created_at DESC LIMIT 1')->fetch();

$stmt = $pdo->prepare('SELECT COUNT(*) as pending FROM assessments a JOIN subjects s ON s.id = a.subject_id WHERE s.teacher_id = :teacher_id AND a.grade IS NULL');
$stmt->execute(['teacher_id' => $teacherId]);
$pendingAssessments = $stmt->fetch()['pending'] ?? 0;

$stmt = $pdo->prepare('SELECT st.name AS student_name, st.admission_no, sub.name AS subject_name, a.ca_score, a.exam_score, a.grade FROM assessments a JOIN subjects sub ON sub.id = a.subject_id JOIN students st ON st.id = a.student_id WHERE sub.teacher_id = :teacher_id ORDER BY a.id DESC LIMIT 5');
$stmt->execute(['teacher_id' => $teacherId]);
$recentScores = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Teacher Portal - Nkroful Agric SHS</title>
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
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border-bottom: 1px solid #e2e8f0; padding: 12px; text-align: left; vertical-align: top; }
        th { background: #f8fafc; font-size: 13px; text-transform: uppercase; letter-spacing: .04em; }
        .actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .muted { color: #64748b; }
    </style>
</head>
<body>
<div class="app">
    <main class="content">
        <div class="page-title">
            <h1><i class="fa-solid fa-chalkboard-user"></i> Teacher Portal</h1>
            <div class="actions">
                <a href="teacher_login.php" class="button secondary"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </div>
        </div>

        <div class="card">
            <h2><i class="fa-solid fa-book-open"></i> My Subjects - Assessments</h2>
            <?php if ($assignedSubjects): ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Subject</th><th>Class</th><th>Enter Scores</th></tr></thead>
                        <tbody>
                            <?php foreach ($assignedSubjects as $sub): ?>
                                <tr>
                                    <td><?= e($sub['name']) ?></td>
                                    <td><?= e($sub['class_name']) ?> <?= e($sub['section'] ?? '') ?></td>
                                    <td><a href="assessment.php?term=<?= e($activeTerm['id'] ?? 1) ?>&class=<?= e($sub['class_id']) ?>" class="button secondary">Enter Scores</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="muted">No subjects assigned. Contact admin to assign subjects.</p>
            <?php endif; ?>
        </div>

        <div class="card" style="margin-top: 24px;">
            <h2><i class="fa-solid fa-chart-line"></i> Recent Scores Entered</h2>
            <?php if ($recentScores): ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Student</th><th>Subject</th><th>CA</th><th>Exam</th><th>Grade</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentScores as $score): ?>
                                <tr>
                                    <td><?= e($score['student_name']) ?> (<?= e($score['admission_no']) ?>)</td>
                                    <td><?= e($score['subject_name']) ?></td>
                                    <td><strong><?= e($score['ca_score'] ?? '-') ?></strong></td>
                                    <td><strong><?= e($score['exam_score'] ?? '-') ?></strong></td>
                                    <td><span class="badge"><?= e($score['grade'] ?? '-') ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="muted">No scores entered yet.</p>
            <?php endif; ?>
        </div>

        <div class="card" style="margin-top: 24px;">
            <h2><i class="fa-solid fa-file-invoice"></i> Report Cards</h2>
            <p class="muted">Generate report cards for your assigned subjects and classes.</p>
            <a href="report_card.php" class="button"><i class="fa-solid fa-file-invoice"></i> Generate Report Cards</a>
        </div>

    </main>
</div>
</body>
</html>