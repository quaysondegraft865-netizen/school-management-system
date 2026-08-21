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
$termId = $_GET['term'] ?? 0;
$classId = $_GET['class'] ?? 0;

$term = null;
$classes = [];
$subjects = [];
$students = [];
$assessments = [];

if ($termId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM assessment_terms WHERE id = :id');
    $stmt->execute(['id' => $termId]);
    $term = $stmt->fetch();
}

$classes = $pdo->query('SELECT id, name, section FROM classes ORDER BY name ASC, section ASC')->fetchAll();

if ($classId > 0 && $termId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM subjects WHERE class_id = :class_id ORDER BY name ASC');
    $stmt->execute(['class_id' => $classId]);
    $subjects = $stmt->fetchAll();
    
    $stmt = $pdo->prepare('SELECT * FROM students WHERE class_id = :class_id ORDER BY name ASC');
    $stmt->execute(['class_id' => $classId]);
    $students = $stmt->fetchAll();

    if ($students) {
        $ids = array_column($students, 'id');
        $placeholders = rtrim(str_repeat('?, ', count($ids)), ', ');
        $stmt = $pdo->prepare('SELECT * FROM assessments WHERE term_id = ? AND student_id IN (' . $placeholders . ')');
        $stmt->execute(array_merge([$termId], $ids));
        foreach ($stmt->fetchAll() as $row) {
            $assessments[$row['subject_id']][$row['student_id']] = $row;
        }
    }

    foreach ($students as $student) {
        foreach ($subjects as $subject) {
            if (!isset($assessments[$subject['id']][$student['id']])) {
                $assessments[$subject['id']][$student['id']] = [
                    'ca_score' => '',
                    'exam_score' => '',
                    'grade' => '',
                    'remarks' => '',
                    'teacher_comment' => ''
                ];
            }
        }
    }
}

if (is_post()) {
    // Unsave (delete) a single assessment by id
    $deleteId = (int) ($_POST['delete_id'] ?? 0);
    if ($deleteId > 0) {
        $pdo->prepare('DELETE FROM assessments WHERE id = :id')->execute(['id' => $deleteId]);
        flash('success', 'Assessment unsaved.');
        redirect('assessment.php?term=' . $termId . '&class=' . $classId);
    }

    // Save / edit a single cell
    $saveCell = (string) ($_POST['save_cell'] ?? '');
    if ($saveCell !== '' && strpos($saveCell, ':') !== false) {
        [$sid, $subid] = array_map('intval', explode(':', $saveCell, 2));
        $caVal = $_POST['ca'][$sid][$subid] ?? '';
        $exVal = $_POST['exam'][$sid][$subid] ?? '';
        $caScore = $caVal === '' ? null : (float) $caVal;
        $examScore = $exVal === '' ? null : (float) $exVal;

        if (($caScore !== null && ($caScore < 0 || $caScore > 30)) ||
            ($examScore !== null && ($examScore < 0 || $examScore > 70))) {
            flash('error', 'CA must be 0-30 and Exam 0-70.');
        } elseif ($caScore === null && $examScore === null) {
            $pdo->prepare('DELETE FROM assessments WHERE student_id = :sid AND subject_id = :subid AND term_id = :tid')
                ->execute(['sid' => $sid, 'subid' => $subid, 'tid' => $termId]);
            flash('success', 'Assessment unsaved.');
        } else {
            $total = ($caScore ?? 0) + ($examScore ?? 0);
            $grade = calculateGrade($total);
            $remarkStmt = $pdo->prepare('SELECT remark FROM grading_rules WHERE :score BETWEEN min_score AND max_score AND scheme = "GES" LIMIT 1');
            $remarkStmt->execute(['score' => $total]);
            $remarkRow = $remarkStmt->fetch();
            $remarks = $remarkRow ? $remarkRow['remark'] : 'Fail';
            $ustmt = $pdo->prepare('INSERT INTO assessments (student_id, subject_id, term_id, ca_score, exam_score, grade, remarks, teacher_comment) VALUES (:student_id, :subject_id, :term_id, :ca_score, :exam_score, :grade, :remarks, :teacher_comment) ON DUPLICATE KEY UPDATE ca_score = VALUES(ca_score), exam_score = VALUES(exam_score), grade = VALUES(grade), remarks = VALUES(remarks), teacher_comment = VALUES(teacher_comment)');
            $ustmt->execute([
                'student_id' => $sid,
                'subject_id' => $subid,
                'term_id' => $termId,
                'ca_score' => $caScore,
                'exam_score' => $examScore,
                'grade' => $grade,
                'remarks' => $remarks,
                'teacher_comment' => null,
            ]);
            flash('success', 'Assessment saved.');
        }
        redirect('assessment.php?term=' . $termId . '&class=' . $classId);
    }

    // Bulk save all
    if (isset($_POST['ca']) && is_array($_POST['ca'])) {
        $pdo->beginTransaction();
        try {
            $saved = 0;
            $skipped = 0;
            foreach ($_POST['ca'] as $studentId => $subjectsArr) {
                foreach ($subjectsArr as $subjectId => $caVal) {
                    $sid = (int) $studentId;
                    $subid = (int) $subjectId;
                    $caScore = $caVal === '' ? null : (float) $caVal;
                    $examVal = $_POST['exam'][$studentId][$subjectId] ?? '';
                    $examScore = $examVal === '' ? null : (float) $examVal;

                    if (($caScore !== null && ($caScore < 0 || $caScore > 30)) ||
                        ($examScore !== null && ($examScore < 0 || $examScore > 70))) {
                        $skipped++;
                        continue;
                    }
                    if ($caScore === null && $examScore === null) {
                        continue;
                    }

                    $total = ($caScore ?? 0) + ($examScore ?? 0);
                    $grade = calculateGrade($total);
                    $remarkStmt = $pdo->prepare('SELECT remark FROM grading_rules WHERE :score BETWEEN min_score AND max_score AND scheme = "GES" LIMIT 1');
                    $remarkStmt->execute(['score' => $total]);
                    $remarkRow = $remarkStmt->fetch();
                    $remarks = $remarkRow ? $remarkRow['remark'] : 'Fail';

                    $ustmt = $pdo->prepare('INSERT INTO assessments (student_id, subject_id, term_id, ca_score, exam_score, grade, remarks, teacher_comment) VALUES (:student_id, :subject_id, :term_id, :ca_score, :exam_score, :grade, :remarks, :teacher_comment) ON DUPLICATE KEY UPDATE ca_score = VALUES(ca_score), exam_score = VALUES(exam_score), grade = VALUES(grade), remarks = VALUES(remarks), teacher_comment = VALUES(teacher_comment)');
                    $ustmt->execute([
                        'student_id' => $sid,
                        'subject_id' => $subid,
                        'term_id' => $termId,
                        'ca_score' => $caScore,
                        'exam_score' => $examScore,
                        'grade' => $grade,
                        'remarks' => $remarks,
                        'teacher_comment' => null,
                    ]);
                    $saved++;
                }
            }
            $pdo->commit();
            flash('success', 'Saved ' . $saved . ' assessment(s).' . ($skipped > 0 ? ' ' . $skipped . ' skipped (out of range).' : ''));
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('error', 'Failed to save assessments. Please try again.');
        }
        redirect('assessment.php?term=' . $termId . '&class=' . $classId);
    }
}

$terms = $pdo->query('SELECT * FROM assessment_terms ORDER BY created_at DESC')->fetchAll();
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-title">
    <h1><i class="fa-solid fa-file-pen"></i> Assessments</h1>
    <div class="actions">
        <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
        <a href="terms.php" class="button secondary"><i class="fa-solid fa-calendar-days"></i> Terms</a>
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
    <?php if ($message): ?>
        <div class="alert alert-success"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if (!$subjects): ?>
        <p class="muted">No subjects assigned to this class. Add subjects in the <a href="subjects.php">Subjects</a> section.</p>
    <?php elseif (!$students): ?>
        <p class="muted">No students found in this class. Go to <a href="students.php">Students page</a> and assign students to this class first.</p>
    <?php else: ?>

    <form method="post">
        <?php foreach ($students as $student): ?>
            <?php
                $hasFail = false;
                $hasPass = false;
                foreach ($subjects as $subject) {
                    $asmt = $assessments[$subject['id']][$student['id']] ?? [];
                    $remarks = strtolower($asmt['remarks'] ?? '');
                    if ($remarks === 'fail') {
                        $hasFail = true;
                    } elseif ($remarks !== '') {
                        $hasPass = true;
                    }
                }
                $rowClass = $hasFail ? 'assessment-fail' : ($hasPass ? 'assessment-pass' : '');
            ?>
            <fieldset class="<?= e($rowClass) ?>" style="border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; margin: 0 0 16px;">
                <legend style="font-weight: 700; padding: 0 8px; color: #172033;">
                    <?= e($student['name']) ?> <code style="font-size: 0.8rem; color: #64748b;"><?= e($student['admission_no']) ?></code>
                </legend>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Subject</th>
                                <th>CA (0-30)</th>
                                <th>Exam (0-70)</th>
                                <th>Grade</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subjects as $subject):
                                $asmt = $assessments[$subject['id']][$student['id']] ?? [];
                                $ca = $asmt['ca_score'] ?? '';
                                $ex = $asmt['exam_score'] ?? '';
                                $grade = $asmt['grade'] ?? '';
                            ?>
                                <tr>
                                    <td><?= e($subject['name']) ?></td>
                                    <td>
                                        <input type="number" name="ca[<?= e($student['id']) ?>][<?= e($subject['id']) ?>]" min="0" max="30" step="0.1" value="<?= e($ca) ?>" style="width: 84px; padding: 6px; font-weight: bold; color: #2563eb;">
                                    </td>
                                    <td>
                                        <input type="number" name="exam[<?= e($student['id']) ?>][<?= e($subject['id']) ?>]" min="0" max="70" step="0.1" value="<?= e($ex) ?>" style="width: 84px; padding: 6px; font-weight: bold; color: #dc2626;">
                                    </td>
                                    <td>
                                        <?php if ($grade): ?>
                                            <span class="badge" style="background: #16a34a; font-size: 0.8rem;"><?= e($grade) ?></span>
                                        <?php else: ?>
                                            <span class="muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="actions">
                                            <button type="submit" name="save_cell" value="<?= e($student['id']) ?>:<?= e($subject['id']) ?>" class="button secondary" style="padding: 4px 10px; font-size: 0.78rem;"><i class="fa-solid fa-floppy-disk"></i> Save</button>
                                            <?php if (!empty($asmt['id'])): ?>
                                                <button type="submit" name="delete_id" value="<?= e($asmt['id']) ?>" class="button danger" style="padding: 4px 10px; font-size: 0.78rem;" onclick="return confirm('Unsave this assessment?');"><i class="fa-solid fa-trash"></i> Unsave</button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </fieldset>
        <?php endforeach; ?>
        <button type="submit" style="margin-top: 8px;"><i class="fa-solid fa-save"></i> Save All</button>
    </form>
    <p class="muted" style="margin-top: 16px;">CA = Continuous Assessment (0-30), Exam = Examination (0-70), Total = 100</p>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
