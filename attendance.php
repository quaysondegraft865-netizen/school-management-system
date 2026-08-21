<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
if (!in_array(current_user()['role'] ?? '', ['admin', 'teacher', 'school_admin'], true)) {
    flash('error', 'Access denied.');
    redirect('dashboard.php');
}
require_once __DIR__ . '/includes/header.php';

if (is_post()) {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'bulk') {
        $classId = (int) ($_POST['class_id'] ?? 0);
        $attendanceDate = (string) ($_POST['attendance_date'] ?? '');
        $rows = $_POST['status'] ?? [];

        if ($classId <= 0 || $attendanceDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $attendanceDate)) {
            flash('error', 'Class and valid date are required.');
        } elseif ($attendanceDate > date('Y-m-d')) {
            flash('error', 'Attendance date cannot be in the future.');
        } else {
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('
                    INSERT INTO attendance (student_id, class_id, attendance_date, status, remarks)
                    VALUES (:student_id, :class_id, :attendance_date, :status, :remarks)
                    ON DUPLICATE KEY UPDATE status = VALUES(status), remarks = VALUES(remarks)
                ');
                $saved = 0;
                foreach ($rows as $sid => $st) {
                    $st = (string) $st;
                    if (!in_array($st, ['present', 'absent', 'late', 'excused'], true)) {
                        continue;
                    }
                    $stmt->execute([
                        'student_id' => (int) $sid,
                        'class_id' => $classId,
                        'attendance_date' => $attendanceDate,
                        'status' => $st,
                        'remarks' => null,
                    ]);
                    $saved++;
                }
                $pdo->commit();
                flash('success', 'Saved attendance for ' . $saved . ' student(s).');
            } catch (Throwable $e) {
                $pdo->rollBack();
                flash('error', 'Failed to save attendance. Please try again.');
            }
        }
        redirect('attendance.php?class_id=' . $classId . '&attendance_date=' . urlencode($attendanceDate) . '&bulk=1');
    }

    $studentId = (int) ($_POST['student_id'] ?? 0);
    $classId = $_POST['class_id'] === '' ? null : (int) $_POST['class_id'];
    $attendanceDate = (string) ($_POST['attendance_date'] ?? '');
    $status = (string) ($_POST['status'] ?? 'present');
    $remarks = trim((string) ($_POST['remarks'] ?? ''));

    if ($studentId <= 0 || $attendanceDate === '' || !in_array($status, ['present', 'absent', 'late', 'excused'], true)) {
        flash('error', 'Student, attendance date, and valid status are required.');
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $attendanceDate)) {
        flash('error', 'Invalid attendance date format.');
    } elseif ($attendanceDate > date('Y-m-d')) {
        flash('error', 'Attendance date cannot be in the future.');
    } else {
        $stmt = $pdo->prepare('
            INSERT INTO attendance (student_id, class_id, attendance_date, status, remarks)
            VALUES (:student_id, :class_id, :attendance_date, :status, :remarks)
            ON DUPLICATE KEY UPDATE
                class_id = VALUES(class_id),
                status = VALUES(status),
                remarks = VALUES(remarks)
        ');
        $stmt->execute([
            'student_id' => $studentId,
            'class_id' => $classId,
            'attendance_date' => $attendanceDate,
            'status' => $status,
            'remarks' => $remarks,
        ]);

        flash('success', 'Attendance saved.');
        redirect('attendance.php');
    }
}

$classFilter = $_GET['class_id'] ?? '';
$dateFilter = $_GET['attendance_date'] ?? date('Y-m-d');
$classId = $classFilter === '' ? null : (int) $classFilter;

$params = [];
$sql = '
    SELECT a.*, s.admission_no, s.name AS student_name, c.name AS class_name, c.section AS class_section
    FROM attendance a
    JOIN students s ON s.id = a.student_id
    LEFT JOIN classes c ON c.id = a.class_id
    WHERE 1 = 1
';

if ($classId !== null) {
    $sql .= ' AND (a.class_id = :class_id OR s.class_id = :student_class_id)';
    $params['class_id'] = $classId;
    $params['student_class_id'] = $classId;
}

if ($dateFilter !== '') {
    $sql .= ' AND a.attendance_date = :attendance_date';
    $params['attendance_date'] = $dateFilter;
}

$sql .= ' ORDER BY s.name ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$attendance = $stmt->fetchAll();

$stmt = $pdo->query('SELECT id, name, section FROM classes ORDER BY name ASC, section ASC');
$classes = $stmt->fetchAll();

$stmt = $pdo->query('SELECT id, admission_no, name, class_id FROM students WHERE status = "active" ORDER BY name ASC');
$students = $stmt->fetchAll();

?>
<div class="page-title">
    <h1><i class="fa-solid fa-calendar-check"></i> Attendance</h1>
</div>

<div class="grid">
    <div class="card">
        <h2>Mark Attendance</h2>
        <form method="post">
            <div class="form-grid">
                <label>
                    Student
                    <select name="student_id" required>
                        <option value="">Select student</option>
                        <?php foreach ($students as $student): ?>
                            <option value="<?= e($student['id']) ?>"><?= e($student['admission_no']) ?> - <?= e($student['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Class
                    <select name="class_id">
                        <option value="">Use student class</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?= e($class['id']) ?>"><?= e($class['name']) ?> <?= e($class['section'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Date
                    <input type="date" name="attendance_date" value="<?= e(date('Y-m-d')) ?>" required>
                </label>
                <label>
                    Status
                    <select name="status" required>
                        <option value="present">Present</option>
                        <option value="absent">Absent</option>
                        <option value="late">Late</option>
                        <option value="excused">Excused</option>
                    </select>
                </label>
                <label style="grid-column: 1 / -1;">
                    Remarks
                    <textarea name="remarks"></textarea>
                </label>
            </div>
            <button type="submit" style="margin-top: 16px;">Save Attendance</button>
        </form>
    </div>

    <div class="card">
        <h2>Attendance Records</h2>
        <form method="get" class="form-grid" style="margin-bottom: 16px;">
            <label>
                Class
                <select name="class_id">
                    <option value="">All classes</option>
                    <?php foreach ($classes as $class): ?>
                        <option value="<?= e($class['id']) ?>" <?= $classId === (int) $class['id'] ? 'selected' : '' ?>><?= e($class['name']) ?> <?= e($class['section'] ?? '') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Date
                <input type="date" name="attendance_date" value="<?= e($dateFilter) ?>">
            </label>
            <div style="align-self: end;">
                <button type="submit">Filter</button>
                <a class="button secondary" href="attendance.php" style="margin-left: 8px;">Clear</a>
            </div>
        </form>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Date</th>
                    <th>Admission No</th>
                    <th>Student</th>
                    <th>Class</th>
                    <th>Status</th>
                    <th>Remarks</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($attendance): ?>
                    <?php foreach ($attendance as $record): ?>
                        <tr>
                            <td><?= e($record['attendance_date']) ?></td>
                            <td><?= e($record['admission_no']) ?></td>
                            <td><?= e($record['student_name']) ?></td>
                            <td><?= e(($record['class_name'] ?? '') . ($record['class_section'] ? ' - ' . $record['class_section'] : '')) ?></td>
                            <td><span class="badge"><?= e($record['status']) ?></span></td>
                            <td><?= e($record['remarks'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="muted">No attendance records found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$bulkMode = isset($_GET['bulk']);
$bulkStudents = [];
if ($bulkMode && $classId !== null) {
    $stmt = $pdo->prepare('SELECT id, admission_no, name FROM students WHERE class_id = :class_id AND status = "active" ORDER BY name ASC');
    $stmt->execute(['class_id' => $classId]);
    $bulkStudents = $stmt->fetchAll();
}
?>

<div class="card" style="margin-top: 24px;">
    <h2><i class="fa-solid fa-users-viewfinder"></i> Bulk Mark Attendance</h2>
    <form method="get" class="form-grid" style="margin-bottom: 16px;">
        <label>
            Class
            <select name="class_id">
                <option value="">Select class</option>
                <?php foreach ($classes as $class): ?>
                    <option value="<?= e($class['id']) ?>" <?= $classId === (int) $class['id'] ? 'selected' : '' ?>><?= e($class['name']) ?> <?= e($class['section'] ?? '') ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Date
            <input type="date" name="attendance_date" value="<?= e($dateFilter) ?>">
        </label>
        <div style="align-self: end;">
            <button type="submit" name="bulk" value="1">Load Students</button>
        </div>
    </form>

    <?php if ($bulkMode && $classId !== null): ?>
        <?php if ($bulkStudents): ?>
            <form method="post">
                <input type="hidden" name="action" value="bulk">
                <input type="hidden" name="class_id" value="<?= e($classId) ?>">
                <input type="hidden" name="attendance_date" value="<?= e($dateFilter) ?>">
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Admission No</th>
                                <th>Student</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bulkStudents as $student): ?>
                                <tr>
                                    <td><code><?= e($student['admission_no']) ?></code></td>
                                    <td><?= e($student['name']) ?></td>
                                    <td>
                                        <select name="status[<?= e($student['id']) ?>]">
                                            <option value="present">Present</option>
                                            <option value="absent">Absent</option>
                                            <option value="late">Late</option>
                                            <option value="excused">Excused</option>
                                        </select>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <button type="submit" style="margin-top: 16px;"><i class="fa-solid fa-save"></i> Save All</button>
            </form>
        <?php else: ?>
            <p class="muted">No active students found in this class.</p>
        <?php endif; ?>
    <?php else: ?>
        <p class="muted">Select a class and date, then click "Load Students" to mark attendance for the whole class at once.</p>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
