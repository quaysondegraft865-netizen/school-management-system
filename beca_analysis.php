<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'teacher', 'super_admin', 'school_admin']);

$error = '';
$message = '';
$becaResults = [];
$filters = [
    'academic_year' => $_GET['academic_year'] ?? '',
    'subject' => $_GET['subject'] ?? '',
    'student' => $_GET['student'] ?? '',
];

$years = $pdo->query('SELECT DISTINCT academic_year FROM beca_results ORDER BY academic_year DESC')->fetchAll(PDO::FETCH_COLUMN);
$subjects = $pdo->query('SELECT DISTINCT subject FROM beca_results ORDER BY subject ASC')->fetchAll(PDO::FETCH_COLUMN);

if (is_post()) {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'import') {
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $rawScore = (float) ($_POST['raw_score'] ?? 0);
        $academicYear = trim((string) ($_POST['academic_year'] ?? date('Y') . '-' . (date('Y') + 1)));

        if ($studentId <= 0 || $subject === '' || $rawScore < 0) {
            $error = 'Student, subject, and valid score are required.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO beca_results (student_id, subject, raw_score, academic_year) VALUES (:student_id, :subject, :raw_score, :academic_year)');
            $stmt->execute([
                'student_id' => $studentId,
                'subject' => $subject,
                'raw_score' => $rawScore,
                'academic_year' => $academicYear,
            ]);
            flash('success', 'BECE result imported.');
            redirect('beca_analysis.php');
        }
    }

    if ($action === 'analyze') {
        $year = trim((string) ($_POST['academic_year'] ?? ''));
        $subject = trim((string) ($_POST['subject'] ?? ''));

        if ($year === '' || $subject === '') {
            $error = 'Academic year and subject are required for analysis.';
        } else {
            $stmt = $pdo->prepare('
                SELECT 
                    b.*,
                    s.name AS student_name,
                    s.admission_no,
                    (SELECT COUNT(*) FROM beca_results WHERE subject = :subject AND academic_year = :year) AS total_students,
                    (SELECT COUNT(*) FROM beca_results WHERE subject = :subject AND academic_year = :year AND raw_score > b.raw_score) + 1 AS rank_position
                FROM beca_results b
                JOIN students s ON s.id = b.student_id
                WHERE b.academic_year = :year AND b.subject = :subject
                ORDER BY b.raw_score DESC
            ');
            $stmt->execute(['year' => $year, 'subject' => $subject]);
            $results = $stmt->fetchAll();
            $total = count($results);

            foreach ($results as $row) {
                $percentage = $total > 0 ? ($row['rank_position'] / $total) * 100 : 0;
                $standardized = $row['raw_score'];
                $grade = $standardized >= 80 ? 'A' : ($standardized >= 65 ? 'B' : ($standardized >= 50 ? 'C' : ($standardized >= 40 ? 'D' : 'F')));
                $remark = $grade === 'A' ? 'Excellent' : ($grade === 'B' ? 'Very Good' : ($grade === 'C' ? 'Good' : ($grade === 'D' ? 'Pass' : 'Fail')));

                $ustmt = $pdo->prepare('UPDATE beca_results SET standardized_score = :std, rank_position = :rank, total_students = :total, percentage = :pct, grade = :grade, remark = :remark WHERE id = :id');
                $ustmt->execute([
                    'std' => $standardized,
                    'rank' => $row['rank_position'],
                    'total' => $total,
                    'pct' => round($percentage, 2),
                    'grade' => $grade,
                    'remark' => $remark,
                    'id' => $row['id'],
                ]);
            }
            flash('success', 'Analysis completed for ' . e($subject) . ' (' . e($year) . ').');
            redirect('beca_analysis.php?academic_year=' . urlencode($year) . '&subject=' . urlencode($subject));
        }
    }
}

$where = ['1=1'];
$params = [];
if ($filters['academic_year'] !== '') {
    $where[] = 'b.academic_year = :year';
    $params['year'] = $filters['academic_year'];
}
if ($filters['subject'] !== '') {
    $where[] = 'b.subject = :subject';
    $params['subject'] = $filters['subject'];
}
if ($filters['student'] !== '') {
    $where[] = 's.name LIKE :student';
    $params['student'] = '%' . $filters['student'] . '%';
}

$stmt = $pdo->prepare('SELECT b.*, s.name AS student_name, s.admission_no FROM beca_results b JOIN students s ON s.id = b.student_id WHERE ' . implode(' AND ', $where) . ' ORDER BY b.academic_year DESC, b.raw_score DESC');
$stmt->execute($params);
$becaResults = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-title">
    <h1><i class="fa-solid fa-chart-column"></i> BECE Analysis</h1>
    <div class="actions">
        <button type="button" class="button secondary" onclick="document.getElementById('importModal').style.display='flex';"><i class="fa-solid fa-upload"></i> Import Result</button>
        <button type="button" class="button secondary" onclick="document.getElementById('analyzeModal').style.display='flex';"><i class="fa-solid fa-magnifying-glass-chart"></i> Analyze</button>
    </div>
</div>

<div class="card">
    <form method="get" class="form-grid">
        <label>
            <i class="fa-solid fa-calendar"></i> Academic Year
            <select name="academic_year" onchange="this.form.submit()">
                <option value="">All Years</option>
                <?php foreach ($years as $y): ?>
                    <option value="<?= e($y) ?>" <?= $filters['academic_year'] === $y ? 'selected' : '' ?>><?= e($y) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            <i class="fa-solid fa-book"></i> Subject
            <select name="subject" onchange="this.form.submit()">
                <option value="">All Subjects</option>
                <?php foreach ($subjects as $s): ?>
                    <option value="<?= e($s) ?>" <?= $filters['subject'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            <i class="fa-solid fa-user"></i> Student
            <input type="text" name="student" value="<?= e($filters['student']) ?>" placeholder="Search student...">
        </label>
        <button type="submit" style="align-self: end;"><i class="fa-solid fa-filter"></i> Filter</button>
    </form>
</div>

<div class="card" style="margin-top: 24px;">
    <?php if ($message): ?>
        <div class="alert alert-success"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Admission No</th>
                    <th>Subject</th>
                    <th>Year</th>
                    <th>Raw Score</th>
                    <th>Standardized</th>
                    <th>Rank</th>
                    <th>Total</th>
                    <th>Percentage</th>
                    <th>Grade</th>
                    <th>Remark</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($becaResults)): ?>
                    <tr><td colspan="11" class="muted">No BECE results found. Import results to get started.</td></tr>
                <?php else: ?>
                    <?php foreach ($becaResults as $r): ?>
                        <tr>
                            <td><?= e($r['student_name']) ?></td>
                            <td><?= e($r['admission_no']) ?></td>
                            <td><?= e($r['subject']) ?></td>
                            <td><?= e($r['academic_year']) ?></td>
                            <td><?= e($r['raw_score']) ?></td>
                            <td><?= e($r['standardized_score'] ?? '-') ?></td>
                            <td><?= e($r['rank_position'] ?? '-') ?></td>
                            <td><?= e($r['total_students'] ?? '-') ?></td>
                            <td><?= e($r['percentage'] ?? '-') ?></td>
                            <td><span class="badge badge-<?= $r['grade'] === 'A' ? 'success' : ($r['grade'] === 'F' ? 'danger' : 'warning') ?>"><?= e($r['grade'] ?? '-') ?></span></td>
                            <td><?= e($r['remark'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="importModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); align-items: center; justify-content: center; z-index: 1000;">
    <div class="card" style="max-width: 500px; width: 90%; margin: 0; position: relative;">
        <button type="button" onclick="this.closest('#importModal').style.display='none';" style="position: absolute; top: 12px; right: 16px; background: none; border: none; font-size: 20px; cursor: pointer;">&times;</button>
        <h2>Import BECE Result</h2>
        <form method="post">
            <input type="hidden" name="action" value="import">
            <div class="form-grid">
                <label>
                    Student
                    <select name="student_id" required>
                        <option value="">Select Student</option>
                        <?php
                        $stmt = $pdo->query('SELECT id, name, admission_no FROM students ORDER BY name ASC');
                        foreach ($stmt->fetchAll() as $s):
                        ?>
                            <option value="<?= e($s['id']) ?>"><?= e($s['name']) ?> (<?= e($s['admission_no']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Subject
                    <input type="text" name="subject" required placeholder="e.g. Mathematics">
                </label>
                <label>
                    Raw Score
                    <input type="number" name="raw_score" min="0" max="100" step="0.1" required>
                </label>
                <label>
                    Academic Year
                    <input type="text" name="academic_year" value="<?= e(date('Y') . '-' . (date('Y') + 1)) ?>">
                </label>
            </div>
            <button type="submit" style="margin-top: 16px;"><i class="fa-solid fa-upload"></i> Import</button>
        </form>
    </div>
</div>

<div id="analyzeModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); align-items: center; justify-content: center; z-index: 1000;">
    <div class="card" style="max-width: 500px; width: 90%; margin: 0; position: relative;">
        <button type="button" onclick="this.closest('#analyzeModal').style.display='none';" style="position: absolute; top: 12px; right: 16px; background: none; border: none; font-size: 20px; cursor: pointer;">&times;</button>
        <h2>Analyze Results</h2>
        <p class="muted">Calculate rankings, percentages, and grades for a subject/year.</p>
        <form method="post">
            <input type="hidden" name="action" value="analyze">
            <div class="form-grid">
                <label>
                    Academic Year
                    <select name="academic_year" required>
                        <option value="">Select Year</option>
                        <?php foreach ($years as $y): ?>
                            <option value="<?= e($y) ?>"><?= e($y) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Subject
                    <select name="subject" required>
                        <option value="">Select Subject</option>
                        <?php foreach ($subjects as $s): ?>
                            <option value="<?= e($s) ?>"><?= e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <button type="submit" style="margin-top: 16px;"><i class="fa-solid fa-chart-column"></i> Run Analysis</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
