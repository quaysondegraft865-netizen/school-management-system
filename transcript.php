<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config.php';

$studentId = (int) ($_GET['student_id'] ?? ($_SESSION['student_id'] ?? 0));
$role = current_user()['role'] ?? '';
$isOwn = ($_SESSION['student_id'] ?? 0) == $studentId;

if ($studentId <= 0 || !($isOwn || in_array($role, ['admin', 'super_admin', 'teacher'], true))) {
    redirect('student_login.php');
}

$stmt = $pdo->prepare('SELECT s.*, c.name AS class_name, c.section AS class_section FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = :id');
$stmt->execute(['id' => $studentId]);
$student = $stmt->fetch();

if (!$student) {
    redirect('student_login.php');
}

$schoolName = $config['app_name'] ?? 'School Management System';
$schoolLogo = 'assets/logo.jpg';

if (!empty($student['class_id'])) {
    $stmt = $pdo->prepare('SELECT s.logo_url FROM schools s JOIN classes c ON c.school_id = s.id WHERE c.id = :class_id LIMIT 1');
    $stmt->execute(['class_id' => $student['class_id']]);
    $school = $stmt->fetch();
    if ($school && !empty($school['logo_url'])) {
        $schoolLogo = $school['logo_url'];
    }
}

$stmt = $pdo->prepare('SELECT a.*, sub.name AS subject_name, sub.code AS subject_code, t.name AS term_name, t.academic_year, t.id AS term_id FROM assessments a JOIN subjects sub ON sub.id = a.subject_id JOIN assessment_terms t ON t.id = a.term_id WHERE a.student_id = :id ORDER BY t.created_at ASC, sub.name ASC');
$stmt->execute(['id' => $studentId]);
$allAssessments = $stmt->fetchAll();

$transcript = [];
$grandTotal = 0;
$grandCount = 0;
foreach ($allAssessments as $a) {
    $tid = $a['term_id'];
    if (!isset($transcript[$tid])) {
        $transcript[$tid] = [
            'term_name' => $a['term_name'],
            'academic_year' => $a['academic_year'],
            'rows' => [],
            'total' => 0,
            'count' => 0,
        ];
    }
    $total = ($a['ca_score'] ?? 0) + ($a['exam_score'] ?? 0);
    $transcript[$tid]['rows'][] = $a + ['total' => $total];
    $transcript[$tid]['total'] += $total;
    $transcript[$tid]['count']++;
    $grandTotal += $total;
    $grandCount++;
}
$overallAverage = $grandCount > 0 ? round($grandTotal / $grandCount, 2) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transcript - <?= e($student['name']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #172033; margin: 0; padding: 32px; background: #f1f5f9; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; padding: 36px; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,.08); }
        .doc-header { display: flex; align-items: center; gap: 16px; border-bottom: 3px solid #2563eb; padding-bottom: 16px; }
        .doc-logo-img { width: 56px; height: 56px; border-radius: 14px; object-fit: cover; border: 2px solid #2563eb; flex-shrink: 0; background: #fff; }
        .doc-logo-ph { width: 56px; height: 56px; border-radius: 14px; background: linear-gradient(135deg, #2563eb, #1d4ed8); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 24px; flex-shrink: 0; }
        .doc-title { flex: 1; }
        .doc-title h1 { margin: 0; font-size: 22px; }
        .doc-title p { margin: 4px 0 0; color: #64748b; font-size: 13px; text-transform: uppercase; letter-spacing: .06em; }
        .doc-photo { width: 88px; height: 88px; border-radius: 10px; object-fit: cover; border: 2px solid #2563eb; flex-shrink: 0; }
        .doc-photo-ph { width: 88px; height: 88px; border-radius: 10px; border: 2px dashed #cbd5e1; display: flex; align-items: center; justify-content: center; color: #94a3b8; font-size: 30px; flex-shrink: 0; }
        .meta { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin: 20px 0; }
        .meta div { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 14px; }
        .meta span { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #64748b; }
        .meta strong { font-size: 15px; }
        h2.term { font-size: 16px; margin: 22px 0 8px; color: #172033; }
        h2.term small { color: #64748b; font-weight: 400; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #e2e8f0; font-size: 13px; }
        thead tr { background: #172033; color: #fff; }
        thead th { text-transform: uppercase; font-size: 11px; letter-spacing: .06em; }
        tbody tr:nth-child(even) { background: #f8fafc; }
        .summary td { font-weight: 700; background: #eff6ff; }
        .toolbar { text-align: center; margin: 24px 0; }
        .btn { display: inline-block; background: #2563eb; color: #fff; text-decoration: none; padding: 10px 22px; border-radius: 8px; font-size: 14px; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { box-shadow: none; border-radius: 0; max-width: 100%; padding: 0; }
            .toolbar { display: none; }
            .doc-logo-img { max-height: 56px; }
        }
    </style>
</head>
<body>
    <div class="sheet">
        <div class="doc-header">
            <img class="doc-logo-img" src="<?= e($schoolLogo) ?>" alt="School Logo" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
            <div class="doc-logo-ph" style="display:none;"><i class="fa-solid fa-school"></i></div>
            <div class="doc-title">
                <h1><?= e($schoolName) ?></h1>
                <p>Academic Transcript</p>
            </div>
            <?php if (!empty($student['passport_picture'])): ?>
                <img class="doc-photo" src="uploads/<?= e($student['passport_picture']) ?>" alt="Passport">
            <?php else: ?>
                <div class="doc-photo-ph"><i class="fa-solid fa-user"></i></div>
            <?php endif; ?>
        </div>

        <div class="meta">
            <div><span>Student Name</span><strong><?= e($student['name']) ?></strong></div>
            <div><span>Admission No</span><strong><?= e($student['admission_no']) ?></strong></div>
            <div><span>Class</span><strong><?= e($student['class_name'] ?? '-') ?> <?= e($student['class_section'] ?? '') ?></strong></div>
            <div><span>Cumulative Average</span><strong><?= e($overallAverage ?? '-') ?></strong></div>
        </div>

        <?php if ($transcript): ?>
            <?php foreach ($transcript as $term): ?>
                <h2 class="term"><?= e($term['term_name']) ?> <?php if ($term['academic_year']): ?><small>(<?= e($term['academic_year']) ?>)</small><?php endif; ?>
                    <small> &mdash; Term Average: <?= $term['count'] > 0 ? round($term['total'] / $term['count'], 2) : '-' ?></small>
                </h2>
                <table>
                    <thead>
                        <tr><th>Subject</th><th>Code</th><th>CA</th><th>Exam</th><th>Total</th><th>Grade</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($term['rows'] as $row): ?>
                            <tr>
                                <td><?= e($row['subject_name']) ?></td>
                                <td><?= e($row['subject_code'] ?? '-') ?></td>
                                <td><?= e($row['ca_score'] ?? '-') ?></td>
                                <td><?= e($row['exam_score'] ?? '-') ?></td>
                                <td><strong><?= e($row['total']) ?></strong></td>
                                <td><?= e($row['grade'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="summary">
                            <td colspan="4">Term Summary (Average)</td>
                            <td colspan="2"><?= $term['count'] > 0 ? round($term['total'] / $term['count'], 2) : '-' ?></td>
                        </tr>
                    </tbody>
                </table>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color: #64748b;">No assessment records found for this student.</p>
        <?php endif; ?>

        <div class="toolbar">
            <a class="btn" href="#" onclick="window.print(); return false;"><i class="fa-solid fa-print"></i> Print / Save as PDF</a>
        </div>
    </div>
</body>
</html>
