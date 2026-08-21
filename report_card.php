<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config.php';
require_role(['admin', 'super_admin', 'school_admin']);

$schoolName = $config['app_name'] ?? 'Nkroful Agriculture Senior High School';
$classes = $pdo->query('SELECT id, name, section FROM classes ORDER BY name ASC, section ASC')->fetchAll();
$terms = $pdo->query('SELECT * FROM assessment_terms ORDER BY created_at DESC')->fetchAll();
$subjects = $pdo->query('SELECT id, name, code FROM subjects ORDER BY name ASC')->fetchAll();

$classId = $_GET['class_id'] ?? '';
$termId = $_GET['term_id'] ?? '';
$studentId = $_GET['student_id'] ?? '';

$studentList = [];
$student = null;
$assessmentData = [];

if ($studentId > 0 && $termId > 0) {
    $stmt = $pdo->prepare('
        SELECT a.*, s.name AS student_name, s.admission_no, c.name AS class_name, c.section AS class_section, sub.name AS subject_name
        FROM assessments a
        JOIN students s ON s.id = a.student_id
        JOIN classes c ON c.id = s.class_id
        JOIN subjects sub ON sub.id = a.subject_id
        WHERE a.student_id = :student_id AND a.term_id = :term_id
        ORDER BY sub.name ASC
    ');
    $stmt->execute(['student_id' => $studentId, 'term_id' => $termId]);
    $assessmentData = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT s.*, c.name AS class_name, c.section AS class_section FROM students s JOIN classes c ON c.id = s.class_id WHERE s.id = :id');
    $stmt->execute(['id' => $studentId]);
    $student = $stmt->fetch();
} elseif ($classId > 0 && $termId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM students WHERE class_id = :class_id ORDER BY name ASC');
    $stmt->execute(['class_id' => $classId]);
    $studentList = $stmt->fetchAll();
}
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-title">
    <h1><i class="fa-solid fa-file-invoice"></i> Report Cards</h1>
    <div class="actions">
        <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
    </div>
</div>

<div class="card">
    <h2><i class="fa-solid fa-wand-magic-sparkles"></i> Generate Report Card</h2>
    <form method="get" class="report-filter-form">
        <div class="form-grid">
            <label>
                <i class="fa-solid fa-school"></i> Class
                <select name="class_id" onchange="this.form.submit()" class="form-select">
                    <option value="">Select Class</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= e($c['id']) ?>" <?= $classId == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?> <?= e($c['section'] ?? '') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <i class="fa-solid fa-calendar-days"></i> Term
                <select name="term_id" onchange="this.form.submit()" class="form-select">
                    <option value="">Select Term</option>
                    <?php foreach ($terms as $t): ?>
                        <option value="<?= e($t['id']) ?>" <?= $termId == $t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?> (<?= e($t['academic_year']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php if ($classId > 0 && $termId > 0): ?>
                <label>
                    <i class="fa-solid fa-user-graduate"></i> Student
                    <select name="student_id" onchange="this.form.submit()" class="form-select">
                        <option value="">Select Student</option>
                        <?php foreach ($studentList as $s): ?>
                            <option value="<?= e($s['id']) ?>" <?= $studentId == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?> (<?= e($s['admission_no']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php endif; ?>
        </div>
        <?php if ($studentId > 0 && $termId > 0 && empty($assessmentData)): ?>
            <div class="alert alert-info" style="margin-top: 16px;"><i class="fa-solid fa-circle-info"></i> No assessment data found for this student in the selected term.</div>
        <?php endif; ?>
    </form>
</div>

<?php if (!empty($assessmentData)): ?>
<div class="report-card-container">
    <div class="report-card" id="reportCard">
        <div class="report-header">
            <div class="report-header-left">
                <div class="report-logo">
                    <img src="assets/logo.jpg" alt="Nkroful Agric SHS" style="height: 56px; width: auto; border-radius: 14px;">
                </div>
                <?php if (!empty($student['passport_picture'])): ?>
                    <div class="report-student-photo">
                        <img src="uploads/<?= e($student['passport_picture']) ?>" alt="Passport">
                    </div>
                <?php else: ?>
                    <div class="report-student-photo-placeholder">
                        <i class="fa-solid fa-user"></i>
                    </div>
                <?php endif; ?>
            </div>
            <div class="report-school-info">
                <h2 class="report-school-name"><?= e($schoolName) ?></h2>
                <p class="report-school-detail">Academic Report Card</p>
            </div>
            <div class="report-term-badge">
                <span class="report-term-label">TERM</span>
                <span class="report-term-value"><?= e(($terms[array_search($termId, array_column($terms, 'id'))]['name'] ?? '')) ?></span>
            </div>
        </div>

        <div class="report-divider"></div>

        <div class="report-student-info">
            <div class="student-info-row">
                <div class="student-info-item">
                    <span class="student-info-label"><i class="fa-solid fa-user"></i> Student Name</span>
                    <span class="student-info-value"><?= e($student['name']) ?></span>
                </div>
                <div class="student-info-item">
                    <span class="student-info-label"><i class="fa-solid fa-hashtag"></i> Admission No</span>
                    <span class="student-info-value"><?= e($student['admission_no']) ?></span>
                </div>
                <div class="student-info-item">
                    <span class="student-info-label"><i class="fa-solid fa-school"></i> Class</span>
                    <span class="student-info-value"><?= e($student['class_name']) ?> (<?= e($student['class_section'] ?? '-') ?>)</span>
                </div>
            </div>
        </div>

        <div class="report-divider"></div>

        <div class="report-table-wrap">
            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width: 40%;">Subject</th>
                        <th style="width: 15%;">CA (30)</th>
                        <th style="width: 15%;">Exam (70)</th>
                        <th style="width: 15%;">Total</th>
                        <th style="width: 15%;">Grade</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $totalScore = 0;
                    $subjectCount = count($assessmentData);
                    foreach ($assessmentData as $a):
                        $total = ($a['ca_score'] ?? 0) + ($a['exam_score'] ?? 0);
                        $totalScore += $total;
                    ?>
                        <tr>
                            <td><strong><?= e($a['subject_name']) ?></strong></td>
                            <td><?= e($a['ca_score'] ?? '-') ?></td>
                            <td><?= e($a['exam_score'] ?? '-') ?></td>
                            <td><span class="report-total"><?= e($total) ?></span></td>
                            <td><span class="report-grade-badge grade-<?= strtolower($a['grade'] ?? '') ?>"><?= e($a['grade'] ?? '-') ?></span></td>
                        </tr>
                        <?php if (!empty($a['remarks'])): ?>
                            <tr class="remarks-row">
                                <td colspan="5">
                                    <span class="report-remarks"><i class="fa-solid fa-message"></i> <?= e($a['remarks']) ?></span>
                                </td>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="report-total-row">
                        <td><strong>Summary</strong></td>
                        <td colspan="2"><strong>Average Score</strong></td>
                        <td><strong><?= $subjectCount > 0 ? round($totalScore / $subjectCount, 2) : '-' ?></strong></td>
                        <td><strong><?= $subjectCount > 0 ? round(($totalScore / $subjectCount / 100) * 100, 2) . '%' : '-' ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="report-divider"></div>

        <div class="report-footer">
            <div class="signature-block">
                <div class="signature-line"></div>
                <p class="signature-label">Class Teacher</p>
            </div>
            <div class="signature-block">
                <div class="signature-line"></div>
                <p class="signature-label">Principal</p>
            </div>
            <div class="signature-block">
                <div class="signature-line"></div>
                <p class="signature-label">Parent / Guardian</p>
            </div>
        </div>

        <div class="report-actions">
            <button onclick="window.print()" class="button primary"><i class="fa-solid fa-print"></i> Print Report Card</button>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
.report-filter-form {
    max-width: 100%;
}

.form-select {
    appearance: none;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23343a40' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e");
    background-repeat: no-repeat;
    background-position: right 0.75rem center;
    background-size: 16px 12px;
    padding-right: 2.5rem;
}

.report-card-container {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 32px;
    margin-top: 24px;
}

.report-card {
    background: #ffffff;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
    padding: 32px;
    max-width: 900px;
    margin: 0 auto;
}

.report-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
}

.report-logo {
    width: 56px;
    height: 56px;
    background: linear-gradient(135deg, #2563eb, #1d4ed8);
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    font-size: 26px;
    flex-shrink: 0;
}

.report-header-left {
    display: flex;
    align-items: center;
    gap: 12px;
}

.report-student-photo {
    width: 56px;
    height: 56px;
    border-radius: 50%;
    overflow: hidden;
    border: 3px solid #2563eb;
    flex-shrink: 0;
    background: #f1f5f9;
}

.report-student-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.report-student-photo-placeholder {
    width: 56px;
    height: 56px;
    border-radius: 50%;
    border: 3px dashed #cbd5e1;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #94a3b8;
    font-size: 22px;
    background: #f8fafc;
    flex-shrink: 0;
}

.report-school-info {
    text-align: center;
    flex: 1;
}

.report-school-name {
    margin: 0;
    font-size: 22px;
    font-weight: 700;
    color: #172033;
}

.report-school-detail {
    margin: 4px 0 0;
    color: #64748b;
    font-weight: 600;
    font-size: 14px;
    text-transform: uppercase;
    letter-spacing: 0.06em;
}

.report-term-badge {
    display: flex;
    flex-direction: column;
    align-items: center;
    background: linear-gradient(135deg, #2563eb, #1d4ed8);
    color: #ffffff;
    padding: 8px 18px;
    border-radius: 10px;
    min-width: 100px;
}

.report-term-label {
    font-size: 10px;
    font-weight: 700;
    opacity: 0.85;
    letter-spacing: 0.08em;
}

.report-term-value {
    font-weight: 700;
    font-size: 14px;
}

.report-divider {
    border: 0;
    border-top: 2px dashed #e2e8f0;
    margin: 20px 0;
}

.report-student-info {
    background: #f8fafc;
    border-radius: 10px;
    padding: 18px 20px;
    border: 1px solid #e2e8f0;
}

.student-info-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 14px;
}

.student-info-item {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.student-info-label {
    font-size: 12px;
    font-weight: 600;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.student-info-label i {
    margin-right: 6px;
}

.student-info-value {
    font-weight: 700;
    color: #172033;
    font-size: 15px;
}

.report-table-wrap {
    overflow-x: auto;
}

.report-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
}

.report-table th,
.report-table td {
    padding: 14px 16px;
    text-align: left;
    border-bottom: 1px solid #e2e8f0;
}

.report-table thead tr {
    background: linear-gradient(135deg, #172033, #263652);
    color: #ffffff;
}

.report-table thead tr th {
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    font-weight: 700;
    border-bottom: none;
}

.report-table tbody tr:nth-child(even) {
    background: #f8fafc;
}

.report-table tbody tr:hover {
    background: #f1f5f9;
}

.report-total {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 40px;
    padding: 6px 10px;
    background: #dbeafe;
    color: #1e40af;
    border-radius: 8px;
    font-weight: 700;
    font-size: 14px;
}

.report-grade-badge {
    display: inline-block;
    border-radius: 8px;
    padding: 6px 12px;
    font-size: 13px;
    font-weight: 700;
    min-width: 44px;
    text-align: center;
    background: #e0f2fe;
    color: #075985;
}

.report-grade-badge.grade-a {
    background: #dcfce7;
    color: #166534;
}

.report-grade-badge.grade-b {
    background: #dbeafe;
    color: #1e40af;
}

.report-grade-badge.grade-c {
    background: #fef3c7;
    color: #92400e;
}

.report-grade-badge.grade-d {
    background: #ffedd5;
    color: #9a3412;
}

.report-grade-badge.grade-f {
    background: #fee2e2;
    color: #991b1b;
}

.remarks-row td {
    padding: 8px 16px;
    background: #fffbeb !important;
}

.remarks-row td:hover {
    background: #fef3c7 !important;
}

.report-remarks {
    font-size: 13px;
    color: #78350f;
    font-style: italic;
}

.report-remarks i {
    margin-right: 6px;
    color: #f59e0b;
}

.report-total-row {
    background: #f8fafc !important;
}

.report-total-row td {
    border-bottom: none;
    font-weight: 700;
    color: #172033;
}

.report-footer {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 24px;
    flex-wrap: wrap;
    margin-top: 8px;
}

.signature-block {
    display: flex;
    flex-direction: column;
    align-items: center;
    min-width: 140px;
}

.signature-line {
    width: 100%;
    border-bottom: 1px solid #334155;
    margin-bottom: 8px;
    min-height: 40px;
}

.signature-label {
    margin: 0;
    font-size: 12px;
    font-weight: 600;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: 0.06em;
}

.report-actions {
    text-align: center;
    margin-top: 20px;
}

.report-actions .button {
    padding: 12px 24px;
    font-size: 14px;
}

@media (max-width: 768px) {
    .report-card-container {
        padding: 16px;
    }

    .report-card {
        padding: 20px;
    }

    .report-header {
        flex-direction: column;
        text-align: center;
    }

    .report-term-badge {
        align-self: center;
    }

    .report-footer {
        flex-direction: column;
        align-items: stretch;
    }

    .signature-block {
        width: 100%;
    }
}

@media print {
    body {
        background: #ffffff !important;
    }

    .sidebar,
    .page-title,
    .card:first-child,
    .report-actions,
    footer,
    .report-student-photo,
    .report-student-photo-placeholder {
        display: none !important;
    }

    .content {
        padding: 0 !important;
    }

    .report-card {
        box-shadow: none !important;
        border: none !important;
        padding: 0 !important;
        margin: 0 !important;
        max-width: 100% !important;
    }

    .report-card-container {
        border: none !important;
        padding: 0 !important;
        margin: 0 !important;
        background: transparent !important;
    }

    .report-divider {
        border-color: #cbd5e1 !important;
    }

    .report-school-name {
        font-size: 20px !important;
    }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
