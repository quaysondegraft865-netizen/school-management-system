<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'teacher', 'super_admin', 'school_admin']);

function calculateGrade($score) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT grade, remark FROM grading_rules WHERE :score BETWEEN min_score AND max_score AND scheme = "GES" LIMIT 1');
    $stmt->execute(['score' => $score]);
    $row = $stmt->fetch();
    return $row ? ['grade' => $row['grade'], 'remark' => $row['remark']] : ['grade' => 'F9', 'remark' => 'Fail'];
}

$error = '';
$message = '';
$studentId = $_GET['student'] ?? 0;
$termId = $_GET['term'] ?? 0;
$classId = $_GET['class'] ?? 0;

$student = null;
$term = null;
$class = null;
$subjects = [];
$scores = [];

if ($classId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM classes WHERE id = :id');
    $stmt->execute(['id' => $classId]);
    $class = $stmt->fetch();
}

if ($studentId > 0) {
    $stmt = $pdo->prepare('SELECT s.*, c.name AS class_name, c.section AS class_section FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = :id');
    $stmt->execute(['id' => $studentId]);
    $student = $stmt->fetch();
    if ($student) {
        $classId = (int) $student['class_id'];
        if (!$class) {
            $stmt = $pdo->prepare('SELECT * FROM classes WHERE id = :id');
            $stmt->execute(['id' => $classId]);
            $class = $stmt->fetch();
        }
    }
}

if ($termId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM assessment_terms WHERE id = :id');
    $stmt->execute(['id' => $termId]);
    $term = $stmt->fetch();
}

if ($classId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM subjects WHERE class_id = :class_id ORDER BY name ASC');
    $stmt->execute(['class_id' => $classId]);
    $subjects = $stmt->fetchAll();
}

if ($studentId > 0 && $termId > 0 && !empty($subjects)) {
    $stmt = $pdo->prepare('SELECT * FROM sba_scores WHERE student_id = :student_id AND term_id = :term_id');
    $stmt->execute(['student_id' => $studentId, 'term_id' => $termId]);
    foreach ($stmt->fetchAll() as $row) {
        $scores[$row['subject_id']] = $row;
    }

    if (is_post()) {
        $pdo->beginTransaction();
        try {
            $saved = 0;
            foreach ($subjects as $subject) {
                $subid = $subject['id'];
                $test1 = $_POST['test1'][$subid] ?? '';
                $group = $_POST['group'][$subid] ?? '';
                $test2 = $_POST['test2'][$subid] ?? '';
                $project = $_POST['project'][$subid] ?? '';
                $exam = $_POST['exam'][$subid] ?? '';

                if ($test1 === '' && $group === '' && $test2 === '' && $project === '' && $exam === '') {
                    continue;
                }

                $test1Val = $test1 === '' ? null : min((float) $test1, 20);
                $groupVal = $group === '' ? null : min((float) $group, 10);
                $test2Val = $test2 === '' ? null : min((float) $test2, 20);
                $projectVal = $project === '' ? null : min((float) $project, 10);
                $examVal = $exam === '' ? null : min((float) $exam, 100);

                $sbaRaw = ($test1Val ?? 0) + ($groupVal ?? 0) + ($test2Val ?? 0) + ($projectVal ?? 0);
                $sbaScaled = min(($sbaRaw / 60) * 50, 50);
                $examScaled = $examVal !== null ? min($examVal / 2, 50) : null;
                $total = $sbaScaled + ($examScaled ?? 0);

                $gradeInfo = calculateGrade($total);

                $ustmt = $pdo->prepare('INSERT INTO sba_scores (student_id, subject_id, term_id, test1, group_work, test2, project, exam_score, grade, remarks) VALUES (:student_id, :subject_id, :term_id, :test1, :group_work, :test2, :project, :exam_score, :grade, :remarks) ON DUPLICATE KEY UPDATE test1 = VALUES(test1), group_work = VALUES(group_work), test2 = VALUES(test2), project = VALUES(project), exam_score = VALUES(exam_score), grade = VALUES(grade), remarks = VALUES(remarks)');
                $ustmt->execute([
                    'student_id' => $studentId,
                    'subject_id' => $subid,
                    'term_id' => $termId,
                    'test1' => $test1Val,
                    'group_work' => $groupVal,
                    'test2' => $test2Val,
                    'project' => $projectVal,
                    'exam_score' => $examScaled,
                    'grade' => $gradeInfo['grade'],
                    'remarks' => $gradeInfo['remark'],
                ]);
                $saved++;
            }
            $pdo->commit();
            $message = 'Saved ' . $saved . ' subject score(s).';

            $stmt = $pdo->prepare('SELECT * FROM sba_scores WHERE student_id = :student_id AND term_id = :term_id');
            $stmt->execute(['student_id' => $studentId, 'term_id' => $termId]);
            foreach ($stmt->fetchAll() as $row) {
                $scores[$row['subject_id']] = $row;
            }
        } catch (Throwable $e) {
            $pdo->rollBack();
            $error = 'Failed to save scores. Please try again.';
        }
    }
}

$terms = $pdo->query('SELECT * FROM assessment_terms ORDER BY created_at DESC')->fetchAll();
$classes = $pdo->query('SELECT id, name, section FROM classes ORDER BY name ASC, section ASC')->fetchAll();
$students = [];
if ($classId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM students WHERE class_id = :class_id ORDER BY name ASC');
    $stmt->execute(['class_id' => $classId]);
    $students = $stmt->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-title">
    <h1><i class="fa-solid fa-calculator"></i> SBA Score Entry</h1>
    <div class="actions">
        <a href="assessment.php" class="button secondary"><i class="fa-solid fa-file-pen"></i> Classic Assessment</a>
    </div>
</div>

<div class="card">
    <form method="get" class="form-grid">
        <label>
            <i class="fa-solid fa-school"></i> Class
            <select name="class" onchange="this.form.submit()">
                <option value="">Select Class</option>
                <?php foreach ($classes as $c): ?>
                    <option value="<?= e($c['id']) ?>" <?= $classId == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?> <?= e($c['section'] ?? '') ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            <i class="fa-solid fa-user-graduate"></i> Student
            <select name="student" onchange="this.form.submit()" <?= $classId > 0 ? '' : 'disabled' ?>>
                <option value="">Select Student</option>
                <?php foreach ($students as $s): ?>
                    <option value="<?= e($s['id']) ?>" <?= $studentId == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?> (<?= e($s['admission_no']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            <i class="fa-solid fa-calendar-days"></i> Term
            <select name="term" onchange="this.form.submit()">
                <option value="">Select Term</option>
                <?php foreach ($terms as $t): ?>
                    <option value="<?= e($t['id']) ?>" <?= $termId == $t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?> (<?= e($t['academic_year']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </label>
    </form>
</div>

<?php if ($student && $term && $class && !empty($subjects)): ?>
<div class="card" style="margin-top: 24px;">
    <?php if ($message): ?>
        <div class="alert alert-success"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="meta" style="margin-bottom: 20px;">
        <div><span>Student</span><strong><?= e($student['name']) ?></strong></div>
        <div><span>Admission No</span><strong><?= e($student['admission_no']) ?></strong></div>
        <div><span>Class</span><strong><?= e($class['name']) ?> <?= e($class['section'] ?? '') ?></strong></div>
        <div><span>Term</span><strong><?= e($term['name']) ?> (<?= e($term['academic_year']) ?>)</strong></div>
    </div>

    <form method="post">
        <div class="table-wrap">
            <table class="sba-table">
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Test 1 /20</th>
                        <th>Group /10</th>
                        <th>Test 2 /20</th>
                        <th>Project /10</th>
                        <th>SBA /50</th>
                        <th>Exam /50</th>
                        <th>Total</th>
                        <th>Grade</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $grouped = ['CORE SUBJECTS' => [], 'ELECTIVE SUBJECTS' => []];
                    foreach ($subjects as $subject) {
                        $isCore = in_array(strtolower($subject['name']), ['english', 'integrated science', 'mathematics', 'social studies'], true);
                        $grouped[$isCore ? 'CORE SUBJECTS' : 'ELECTIVE SUBJECTS'][] = $subject;
                    }
                    foreach ($grouped as $groupName => $groupSubjects):
                        if (empty($groupSubjects)) continue;
                    ?>
                        <tr class="group-header">
                            <td colspan="9"><strong><?= e($groupName) ?></strong></td>
                        </tr>
                        <?php foreach ($groupSubjects as $subject):
                            $score = $scores[$subject['id']] ?? null;
                            $test1 = $score ? ($score['test1'] ?? '') : '';
                            $group = $score ? ($score['group_work'] ?? '') : '';
                            $test2 = $score ? ($score['test2'] ?? '') : '';
                            $project = $score ? ($score['project'] ?? '') : '';
                            $exam = $score && $score['exam_score'] !== null ? $score['exam_score'] * 2 : '';
                            $sba = $score ? ($score['sba_total'] ?? '') : '';
                            $total = $score ? ($score['total_score'] ?? '') : '';
                            $grade = $score ? ($score['grade'] ?? '') : '';
                        ?>
                            <tr>
                                <td><?= e($subject['name']) ?></td>
                                <td><input type="number" name="test1[<?= e($subject['id']) ?>]" min="0" max="20" step="0.1" value="<?= e($test1) ?>"></td>
                                <td><input type="number" name="group[<?= e($subject['id']) ?>]" min="0" max="10" step="0.1" value="<?= e($group) ?>"></td>
                                <td><input type="number" name="test2[<?= e($subject['id']) ?>]" min="0" max="20" step="0.1" value="<?= e($test2) ?>"></td>
                                <td><input type="number" name="project[<?= e($subject['id']) ?>]" min="0" max="10" step="0.1" value="<?= e($project) ?>"></td>
                                <td class="amount"><strong><?= $sba !== '' ? number_format($sba, 2) : '0.00' ?></strong></td>
                                <td><input type="number" name="exam[<?= e($subject['id']) ?>]" min="0" max="100" step="0.1" value="<?= e($exam) ?>"></td>
                                <td class="amount"><strong><?= $total !== '' ? number_format($total, 2) : '0.00' ?></strong></td>
                                <td><?php if ($grade): ?><span class="badge badge-success"><?= e($grade) ?></span><?php else: ?><span class="muted">-</span><?php endif; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <button type="submit" style="margin-top: 16px;"><i class="fa-solid fa-save"></i> Save Scores</button>
    </form>
</div>
<?php elseif (!$student || !$term || !$class): ?>
<div class="card" style="margin-top: 24px;">
    <p class="muted">Select a student and term to enter SBA scores.</p>
</div>
<?php elseif (empty($subjects)): ?>
<div class="card" style="margin-top: 24px;">
    <p class="muted">No subjects assigned to this class. Add subjects in the <a href="subjects.php">Subjects</a> section.</p>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
