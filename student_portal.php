<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

$studentId = $_GET['student_id'] ?? ($_SESSION['student_id'] ?? 0);

if ($studentId <= 0) {
    redirect('student_login.php');
}

$userRole = current_user()['role'] ?? '';
if (!in_array($userRole, ['admin', 'teacher', 'parent', 'student', 'school_admin', 'super_admin'], true) && (int) ($_SESSION['student_id'] ?? 0) !== $studentId) {
    flash('error', 'Access denied.');
    redirect('student_login.php');
}

$stmt = $pdo->prepare('SELECT s.*, c.name AS class_name, c.section AS class_section FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = :id');
$stmt->execute(['id' => $studentId]);
$student = $stmt->fetch();

if (!$student) {
    flash('error', 'Student not found.');
    redirect('student_login.php');
}

$stmt = $pdo->prepare('SELECT COUNT(*) as total, SUM(CASE WHEN status = "present" THEN 1 ELSE 0 END) as present FROM attendance WHERE student_id = :id');
$stmt->execute(['id' => $studentId]);
$attStats = $stmt->fetch();
$attendancePercent = $attStats['total'] > 0 ? round($attStats['present'] / $attStats['total'] * 100) : 0;

$stmt = $pdo->prepare('SELECT f.* FROM fees f WHERE f.student_id = :id AND f.status = "unpaid" ORDER BY f.due_date ASC');
$stmt->execute(['id' => $studentId]);
$outstandingFees = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT b.* FROM behavior_records b WHERE b.student_id = :id ORDER BY b.created_at DESC LIMIT 5');
$stmt->execute(['id' => $studentId]);
$behaviorRecords = $stmt->fetchAll();

$availableExams = [];
$examAttempts = [];
$attemptMap = [];
$classId = (int) ($student['class_id'] ?? 0);
if ($classId > 0) {
    $stmt = $pdo->prepare('SELECT e.*, s.name AS subject_name, u.full_name AS teacher_name FROM online_exams e JOIN subjects s ON s.id = e.subject_id JOIN users u ON u.id = e.teacher_id WHERE e.class_id = :class_id AND e.status = "published" AND (e.start_time IS NULL OR e.start_time <= NOW()) AND (e.end_time IS NULL OR e.end_time >= NOW()) ORDER BY e.created_at DESC');
    $stmt->execute(['class_id' => $classId]);
    $availableExams = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT exam_id, status, submitted_at FROM online_exam_attempts WHERE student_id = :student_id');
    $stmt->execute(['student_id' => $studentId]);
    $examAttempts = $stmt->fetchAll();
    foreach ($examAttempts as $att) {
        $attemptMap[$att['exam_id']] = $att;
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

$stmt = $pdo->prepare('SELECT a.*, sub.name AS subject_name, t.name AS term_name FROM assessments a JOIN subjects sub ON sub.id = a.subject_id JOIN assessment_terms t ON t.id = a.term_id WHERE a.student_id = :id ORDER BY t.created_at DESC, sub.name ASC LIMIT 10');
$stmt->execute(['id' => $studentId]);
$recentAssessments = $stmt->fetchAll();

// Exercises for student's class
$exercises = [];
$exerciseSubmissions = [];
$classId = (int) ($student['class_id'] ?? 0);
if ($classId > 0) {
    $stmt = $pdo->prepare('SELECT e.*, sub.name AS subject_name, u.full_name AS teacher_name FROM exercises e JOIN subjects sub ON sub.id = e.subject_id JOIN users u ON u.id = e.teacher_id WHERE e.class_id = :class_id AND e.status = "published" ORDER BY e.due_date ASC, e.created_at DESC');
    $stmt->execute(['class_id' => $classId]);
    $exercises = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT es.*, e.title AS exercise_title FROM exercise_submissions es JOIN exercises e ON e.id = es.exercise_id WHERE es.student_id = :student_id ORDER BY es.submitted_at DESC');
    $stmt->execute(['student_id' => $studentId]);
    $exerciseSubmissions = $stmt->fetchAll();
    $submissionMap = [];
    foreach ($exerciseSubmissions as $sub) {
        $submissionMap[$sub['exercise_id']] = $sub;
    }
}

// SBA scores for download
$sbaStmt = $pdo->prepare('SELECT sba.*, sub.name AS subject_name, t.name AS term_name, t.academic_year FROM sba_scores sba JOIN subjects sub ON sub.id = sba.subject_id JOIN assessment_terms t ON t.id = sba.term_id WHERE sba.student_id = :student_id ORDER BY t.created_at DESC, sub.name ASC');
$sbaStmt->execute(['student_id' => $studentId]);
$sbaScores = $sbaStmt->fetchAll();

// Active term (used for subject registration)
$activeTerm = $pdo->query("SELECT * FROM assessment_terms WHERE status = 'active' ORDER BY created_at DESC LIMIT 1")->fetch()
    ?: $pdo->query("SELECT * FROM assessment_terms ORDER BY created_at DESC LIMIT 1")->fetch();
$termId = (int) ($activeTerm['id'] ?? 0);

// Subject registration actions
if (is_post()) {
    if (isset($_POST['register_subjects'])) {
        $selected = $_POST['subjects'] ?? [];
        if ($termId > 0 && is_array($selected) && $selected) {
            foreach ($selected as $sid) {
                $sid = (int) $sid;
                if ($sid <= 0) {
                    continue;
                }
                $pdo->prepare('INSERT IGNORE INTO student_subjects (student_id, subject_id, term_id) VALUES (:student_id, :subject_id, :term_id)')
                    ->execute(['student_id' => $studentId, 'subject_id' => $sid, 'term_id' => $termId]);
            }
            flash('success', 'Subjects registered successfully.');
        } else {
            flash('error', 'Select at least one subject and ensure an active term exists.');
        }
        redirect('student_portal.php?student_id=' . $studentId);
    }

    if (isset($_POST['change_password'])) {
        $newPassword = trim((string) ($_POST['new_password'] ?? ''));
        if ($newPassword === '') {
            flash('error', 'Password cannot be empty.');
        } else {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE students SET password_hash = :password_hash, plain_password = :plain_password WHERE id = :id')
                ->execute(['password_hash' => $hash, 'plain_password' => $newPassword, 'id' => $studentId]);
            flash('success', 'Portal password updated successfully.');
        }
        redirect('student_portal.php?student_id=' . $studentId);
    }
}

// Registered subjects for the current term
$regStmt = $pdo->prepare('SELECT ss.id AS ss_id, ss.subject_id, sub.name AS subject_name, sub.code AS subject_code FROM student_subjects ss JOIN subjects sub ON sub.id = ss.subject_id WHERE ss.student_id = :sid AND (ss.term_id <=> :tid) ORDER BY sub.name ASC');
$regStmt->execute(['sid' => $studentId, 'tid' => $termId ?: null]);
$registeredSubjects = $regStmt->fetchAll();

$registeredIds = array_column($registeredSubjects, 'subject_id');
$idList = $registeredIds ? implode(',', array_map('intval', $registeredIds)) : '0';

if ($student['class_id']) {
    $availStmt = $pdo->prepare("SELECT id, name, code FROM subjects WHERE class_id = :cid AND id NOT IN ($idList) ORDER BY name ASC");
    $availStmt->execute(['cid' => $student['class_id']]);
} else {
    $availStmt = $pdo->prepare("SELECT id, name, code FROM subjects WHERE id NOT IN ($idList) ORDER BY name ASC");
    $availStmt->execute();
}
$availableSubjects = $availStmt->fetchAll();
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>
<div class="page-title">
    <h1><i class="fa-solid fa-user-graduate"></i> Student Portal - <?= e($student['name']) ?></h1>
    <div class="actions">
        <?php if ((current_user()['role'] ?? '') !== 'student'): ?>
            <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
        <?php endif; ?>
        <a href="student_login.php" class="button secondary"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </div>
</div>

<div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));">
    <div class="card">
        <h2><i class="fa-solid fa-id-card"></i> Profile</h2>
        <div style="text-align: center; margin-bottom: 16px;">
            <?php if (!empty($student['passport_picture'])): ?>
                <img src="uploads/<?= e($student['passport_picture']) ?>" alt="Passport" style="display: inline-block; width: 140px; height: 140px; object-fit: cover; border-radius: 50%; border: 3px solid #2563eb;">
            <?php else: ?>
                <div style="display: inline-flex; align-items: center; justify-content: center; width: 140px; height: 140px; border-radius: 50%; background: #2563eb; color: #fff; font-size: 2.5rem; font-weight: bold;">
                    <?= e(strtoupper(substr($student['name'] ?? '?', 0, 1))) ?>
                </div>
            <?php endif; ?>
        </div>
        <table style="width: 100%;">
            <tr><th>Admission No</th><td><?= e($student['admission_no']) ?></td></tr>
            <tr><th>Class</th><td><?= e($student['class_name'] ?? '-') ?> <?= e($student['class_section'] ?? '') ?></td></tr>
            <tr><th>Gender</th><td><?= e(ucfirst($student['gender'])) ?></td></tr>
            <tr><th>Skin Colour</th><td><?= e($student['skin_colour'] ?? '-') ?></td></tr>
            <tr><th>Phone</th><td><?= e($student['phone'] ?? '-') ?></td></tr>
            <tr><th>Status</th><td><span class="badge"><?= e($student['status']) ?></span></td></tr>
        </table>
    </div>

    <div class="card">
        <h2><i class="fa-solid fa-key"></i> Account Password</h2>
        <p class="muted" style="margin-bottom: 12px;">
            <?php if (!empty($student['plain_password'])): ?>
                Your portal password: <code style="font-size: 1.1rem; background: #f1f5f9; padding: 4px 10px; border-radius: 6px; letter-spacing: 1px;"><?= e($student['plain_password']) ?></code>
            <?php else: ?>
                No portal password set yet. Create one below to secure your account.
            <?php endif; ?>
        </p>
        <form method="post">
            <input type="hidden" name="change_password" value="1">
            <label style="font-weight: 600; color: #4a5568; font-size: 0.9rem; display: block; margin-bottom: 8px;">
                New Password
                <input type="password" name="new_password" required autocomplete="new-password" style="width: 100%; padding: 12px; border: 1px solid #cbd5e0; border-radius: 8px; font-size: 1rem; margin-top: 6px;">
            </label>
            <button type="submit" style="margin-top: 8px;">Update Password</button>
        </form>
    </div>
    
    <div class="card">
        <h2><i class="fa-solid fa-calendar-check"></i> Attendance</h2>
        <div style="text-align: center; padding: 20px;">
            <strong style="font-size: 3rem; color: #2563eb;"><?= e($attendancePercent) ?>%</strong>
            <p style="color: #64748b; margin-top: 8px;">Overall Attendance</p>
        </div>
    </div>
    
    <div class="card">
        <h2><i class="fa-solid fa-money-bill-wave"></i> Fees</h2>
        <?php if ($outstandingFees): ?>
            <p style="color: #dc2626; margin-bottom: 8px;"><strong><?= count($outstandingFees) ?> unpaid fee(s)</strong></p>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Title</th><th>Amount</th><th>Due</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($outstandingFees as $fee): ?>
                            <tr>
                                <td><?= e($fee['title']) ?></td>
                                <td><?= e(number_format($fee['amount'], 2)) ?></td>
                                <td><small><?= e($fee['due_date']) ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="color: #16a34a;"><i class="fa-solid fa-check-circle"></i> All fees paid</p>
        <?php endif; ?>
    </div>
    
    <div class="card">
        <h2><i class="fa-solid fa-exclamation-triangle"></i> Behavior Records</h2>
        <?php if ($behaviorRecords): ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Date</th><th>Type</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($behaviorRecords as $b): ?>
                            <tr>
                                <td><small><?= e(date('d/m/Y', strtotime($b['created_at'] ?? $b['date'] ?? ''))) ?></small></td>
                                <td><span class="badge" style="background: <?= $b['type'] === 'positive' ? '#16a34a' : '#dc2626' ?>;"><?= e(ucfirst($b['type'])) ?></span></td>
                                <td><?= e($b['action'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="muted">No behavior records.</p>
        <?php endif; ?>
    </div>
</div>

<?php if ($student['class_id']): ?>
<div class="card">
    <h2><i class="fa-solid fa-calendar-days"></i> Timetable</h2>
    <p class="muted">View your class timetable for the current term.</p>
    <?php
    $classId = (int) $student['class_id'];
    $termIdForTimetable = (int) ($activeTerm['id'] ?? 0);
    if ($termIdForTimetable > 0):
    ?>
        <a href="timetable.php?class=<?= e($classId) ?>&amp;term=<?= e($termIdForTimetable) ?>" class="button"><i class="fa-solid fa-table-cells"></i> View Timetable</a>
    <?php else: ?>
        <p class="muted">No active term available. Please contact your school admin.</p>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="card" style="margin-top: 24px;">
    <h2><i class="fa-solid fa-dumbbell"></i> Exercises</h2>
    <p class="muted">Complete your assigned exercises below.</p>
    <?php if (empty($exercises)): ?>
        <p class="muted">No exercises assigned yet.</p>
    <?php else: ?>
        <?php foreach ($exercises as $exercise): 
            $submission = $submissionMap[$exercise['id']] ?? null;
        ?>
            <div style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; margin-bottom: 12px; background: #f8fafc;">
                <div style="display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap; gap: 8px;">
                    <div>
                        <strong style="font-size: 15px; color: #172033;"><?= e($exercise['title']) ?></strong>
                        <p class="muted" style="margin: 4px 0 0 0; font-size: 13px;">
                            <?= e($exercise['subject_name']) ?> • <?= e($exercise['teacher_name']) ?> • Due: <?= e(date('d M Y H:i', strtotime($exercise['due_date']))) ?>
                        </p>
                        <p style="margin: 8px 0 0 0; font-size: 14px;"><?= nl2br(e($exercise['instructions'])) ?></p>
                        <p class="muted" style="margin: 4px 0 0 0; font-size: 12px;">Total Marks: <?= e($exercise['total_marks']) ?></p>
                    </div>
                    <span class="badge" style="background: <?= $submission ? '#dcfce7' : '#fef3c7' ?>; color: <?= $submission ? '#166534' : '#92400e' ?>;">
                        <?= $submission ? 'Submitted' : 'Pending' ?>
                    </span>
                </div>
                <?php 
                $canTake = false;
                if (!$submission) {
                    if (!$exercise['due_date'] || strtotime($exercise['due_date']) > time()) {
                        $canTake = true;
                    }
                }
                if ($canTake): ?>
                    <a href="take_exercise.php?student_id=<?= e($studentId) ?>&amp;exercise_id=<?= e($exercise['id']) ?>" class="button" style="margin-top: 12px;"><i class="fa-solid fa-pen-to-square"></i> Take Exercise</a>
                <?php elseif ($submission): ?>
                    <div style="margin-top: 12px; padding: 10px; background: #fff; border-radius: 8px; border: 1px solid #e2e8f0;">
                        <p style="margin: 0; font-size: 13px;"><strong>Your submission:</strong> <?= nl2br(e($submission['submission_text'])) ?></p>
                        <p class="muted" style="margin: 4px 0 0 0; font-size: 12px;">Submitted on <?= e(date('d M Y H:i', strtotime($submission['submitted_at']))) ?></p>
                        <?php if ($submission['marks_obtained'] !== null): ?>
                            <p style="margin: 8px 0 0 0; font-size: 14px;"><strong>Marks:</strong> <span style="color: #2563eb; font-size: 16px;"><?= e($submission['marks_obtained']) ?> / <?= e($exercise['total_marks']) ?></span></p>
                            <?php if ($submission['feedback']): ?>
                                <p style="margin: 4px 0 0 0; font-size: 13px;"><strong>Feedback:</strong> <?= nl2br(e($submission['feedback'])) ?></p>
                            <?php endif; ?>
                        <?php else: ?>
                            <p class="muted" style="margin: 8px 0 0 0; font-size: 12px;">Awaiting grading...</p>
                        <?php endif; ?>
                    </div>
                <?php elseif ($exercise['due_date'] && strtotime($exercise['due_date']) <= time()): ?>
                    <p class="muted" style="margin-top: 12px; font-size: 13px; color: #dc2626;"><i class="fa-solid fa-clock"></i> This exercise is overdue and can no longer be taken.</p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<div class="card" style="margin-top: 24px;">
    <h2><i class="fa-solid fa-book"></i> Register Subjects
        <?php if ($activeTerm): ?>
            <small class="muted" style="font-weight: 400; font-size: 13px;"> &mdash; <?= e($activeTerm['name']) ?> (<?= e($activeTerm['academic_year']) ?>)</small>
        <?php endif; ?>
    </h2>

    <?php if ($registeredSubjects): ?>
        <h3 style="margin: 8px 0; font-size: 14px;">Registered Subjects</h3>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Subject</th><th>Code</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($registeredSubjects as $rs): ?>
                    <tr>
                        <td><?= e($rs['subject_name']) ?></td>
                        <td><?= e($rs['subject_code'] ?? '-') ?></td>
                        <td>
                            <form method="post" onsubmit="return confirm('Remove this subject?');" style="display: inline;">
                                <input type="hidden" name="unregister" value="1">
                                <input type="hidden" name="student_subject_id" value="<?= e($rs['ss_id']) ?>">
                                <button type="submit" class="danger" style="padding: 4px 10px; font-size: 12px;">Remove</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="muted">No subjects registered yet.</p>
    <?php endif; ?>

    <?php if ($availableSubjects && $termId > 0): ?>
        <form method="post" style="margin-top: 16px;">
            <input type="hidden" name="register_subjects" value="1">
            <div class="form-grid">
                <?php foreach ($availableSubjects as $sub): ?>
                    <label style="display: flex; align-items: center; gap: 8px; font-weight: 400;">
                        <input type="checkbox" name="subjects[]" value="<?= e($sub['id']) ?>">
                        <?= e($sub['name']) ?> <small class="muted">(<?= e($sub['code'] ?? '') ?>)</small>
                    </label>
                <?php endforeach; ?>
            </div>
            <button type="submit" style="margin-top: 16px;"><i class="fa-solid fa-plus"></i> Register Selected</button>
        </form>
    <?php elseif ($termId <= 0): ?>
        <p class="muted" style="margin-top: 12px;">An active term is required to register subjects. Please contact the school admin.</p>
    <?php else: ?>
        <p class="muted" style="margin-top: 12px;">No additional subjects available to register.</p>
    <?php endif; ?>
</div>

<div class="card" style="margin-top: 24px;">
    <h2><i class="fa-solid fa-file-pen"></i> Available Exams</h2>
    <?php if (!$student['class_id']): ?>
        <p class="muted">You need to be assigned to a class to see available exams. Please contact your school administrator.</p>
    <?php elseif (empty($availableExams)): ?>
        <p class="muted">No exams available at the moment.</p>
    <?php else: ?>
        <p class="muted" style="margin-bottom: 16px;">Take your assigned online examinations below.</p>
        <?php foreach ($availableExams as $exam): 
            $attempt = $attemptMap[$exam['id']] ?? null;
        ?>
            <div style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; margin-bottom: 12px; background: #f8fafc;">
                <div style="display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap; gap: 8px;">
                    <div>
                        <strong style="font-size: 15px; color: #172033;"><?= e($exam['title']) ?></strong>
                        <p class="muted" style="margin: 4px 0 0 0; font-size: 13px;">
                            <?= e($exam['subject_name']) ?> • <?= e($exam['teacher_name']) ?> • <?= e($exam['duration_minutes']) ?> mins
                        </p>
                        <p class="muted" style="margin: 4px 0 0 0; font-size: 12px;">Pass Mark: <?= e($exam['pass_mark']) ?>% • Total Marks: <?= e($exam['total_marks']) ?></p>
                    </div>
                    <span class="badge" style="background: <?= $attempt ? '#dcfce7' : '#fef3c7' ?>; color: <?= $attempt ? '#166534' : '#92400e' ?>;">
                        <?= $attempt ? ucfirst($attempt['status']) : 'Not Started' ?>
                    </span>
                </div>
                <?php if (!$attempt): ?>
                    <a href="take_exam.php?student_id=<?= e($studentId) ?>&amp;exam_id=<?= e($exam['id']) ?>" class="button" style="margin-top: 12px;"><i class="fa-solid fa-pen-to-square"></i> Start Exam</a>
                <?php elseif ($attempt['status'] === 'in_progress'): ?>
                    <a href="take_exam.php?student_id=<?= e($studentId) ?>&amp;exam_id=<?= e($exam['id']) ?>" class="button" style="margin-top: 12px;"><i class="fa-solid fa-play"></i> Continue Exam</a>
                <?php elseif ($attempt['status'] === 'submitted' || $attempt['status'] === 'graded'): ?>
                    <a href="exam_results.php?attempt_id=<?= e($attempt['id']) ?>" class="button secondary" style="margin-top: 12px;"><i class="fa-solid fa-chart-column"></i> View Results</a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<div class="card" style="margin-top: 24px;">
    <h2><i class="fa-solid fa-chart-line"></i> Recent Results</h2>
    <?php if ($recentAssessments): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Term</th>
                        <th>Subject</th>
                        <th>CA</th>
                        <th>Exam</th>
                        <th>Total</th>
                        <th>Grade</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentAssessments as $a): ?>
                        <?php $total = ($a['ca_score'] ?? 0) + ($a['exam_score'] ?? 0); ?>
                        <tr>
                            <td><?= e($a['term_name']) ?></td>
                            <td><?= e($a['subject_name']) ?></td>
                            <td><?= e($a['ca_score'] ?? '-') ?></td>
                            <td><?= e($a['exam_score'] ?? '-') ?></td>
                            <td><strong><?= e($total) ?></strong></td>
                            <td><span class="badge"><?= e($a['grade']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="muted">No assessment records found.</p>
    <?php endif; ?>
</div>

<div class="card" style="margin-top: 24px;">
    <h2><i class="fa-solid fa-calculator"></i> SBA Results
        <?php if (!empty($sbaScores)): ?>
            <a href="sba_download.php?student_id=<?= e($studentId) ?>" target="_blank" class="button secondary" style="float: right; font-size: 12px; padding: 6px 12px;"><i class="fa-solid fa-download"></i> Download</a>
        <?php endif; ?>
    </h2>
    <?php if (!empty($sbaScores)): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Term</th>
                        <th>Subject</th>
                        <th>Test 1</th>
                        <th>Group</th>
                        <th>Test 2</th>
                        <th>Project</th>
                        <th>SBA /50</th>
                        <th>Exam /50</th>
                        <th>Total</th>
                        <th>Grade</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sbaScores as $sba): 
                        $total = ($sba['total_score'] ?? 0);
                    ?>
                        <tr>
                            <td><?= e($sba['term_name']) ?></td>
                            <td><?= e($sba['subject_name']) ?></td>
                            <td><?= e($sba['test1'] ?? '-') ?></td>
                            <td><?= e($sba['group_work'] ?? '-') ?></td>
                            <td><?= e($sba['test2'] ?? '-') ?></td>
                            <td><?= e($sba['project'] ?? '-') ?></td>
                            <td><?= e($sba['sba_total'] ?? '-') ?></td>
                            <td><?= e($sba['exam_score'] ?? '-') ?></td>
                            <td><strong><?= e($total) ?></strong></td>
                            <td><span class="badge"><?= e($sba['grade'] ?? '-') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="muted">No SBA results available yet.</p>
    <?php endif; ?>
</div>

<div class="card" style="margin-top: 24px;">
    <h2><i class="fa-solid fa-file-lines"></i> Transcript
        <a href="transcript.php?student_id=<?= e($studentId) ?>" target="_blank" class="button secondary" style="float: right; font-size: 12px; padding: 6px 12px;"><i class="fa-solid fa-download"></i> Download</a>
    </h2>
    <?php if ($transcript): ?>
        <p class="muted" style="margin-bottom: 12px;">Cumulative Average: <strong style="color: #2563eb;"><?= e($overallAverage) ?></strong></p>
        <?php foreach ($transcript as $term): ?>
            <h3 style="margin: 16px 0 8px; font-size: 15px; color: #172033;">
                <?= e($term['term_name']) ?> <?php if ($term['academic_year']): ?><small style="color: #64748b;">(<?= e($term['academic_year']) ?>)</small><?php endif; ?>
                <span class="muted" style="font-weight: 400; font-size: 13px;"> &mdash; Term Average: <?= $term['count'] > 0 ? round($term['total'] / $term['count'], 2) : '-' ?></span>
            </h3>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>CA</th>
                            <th>Exam</th>
                            <th>Total</th>
                            <th>Grade</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($term['rows'] as $row): ?>
                            <tr>
                                <td><?= e($row['subject_name']) ?></td>
                                <td><?= e($row['ca_score'] ?? '-') ?></td>
                                <td><?= e($row['exam_score'] ?? '-') ?></td>
                                <td><strong><?= e($row['total']) ?></strong></td>
                                <td><span class="badge"><?= e($row['grade'] ?? '-') ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p class="muted">No transcript records found.</p>
    <?php endif; ?>
</div>

<div class="card" style="margin-top: 24px;">
    <h2><i class="fa-solid fa-chart-line"></i> Performance Trend</h2>
    <?php
    $stmt = $pdo->prepare('SELECT at.name AS term_name, AVG(a.ca_score + a.exam_score) AS avg_score FROM assessments a JOIN assessment_terms at ON at.id = a.term_id WHERE a.student_id = :id GROUP BY at.id ORDER BY at.created_at');
    $stmt->execute(['id' => $studentId]);
    $performance = $stmt->fetchAll();
    ?>
    <?php if (count($performance) > 1): ?>
        <div style="height: 180px;">
            <canvas id="performanceChart"></canvas>
        </div>
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            const ctx = document.getElementById('performanceChart').getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: <?= json_encode(array_column($performance, 'term_name')) ?>,
                    datasets: [{
                        label: 'Average Score',
                        data: <?= json_encode(array_map(function($p) { return round($p['avg_score'], 1); }, $performance)) ?>,
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37, 99, 235, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, max: 100 } } }
            });
        </script>
    <?php else: ?>
        <p class="muted">Not enough data for trend.</p>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>