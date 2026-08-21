<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'teacher', 'super_admin', 'school_admin']);
require_once __DIR__ . '/includes/header.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    redirect('students.php');
}

$stmt = $pdo->prepare('
    SELECT s.*, c.name AS class_name, c.section AS class_section
    FROM students s
    LEFT JOIN classes c ON c.id = s.class_id
    WHERE s.id = :id
');
$stmt->execute(['id' => $id]);
$student = $stmt->fetch();

if (!$student) {
    flash('error', 'Student not found.');
    redirect('students.php');
}

$stmt = $pdo->prepare('SELECT f.*, s.name AS student_name FROM fees f JOIN students s ON s.id = f.student_id WHERE f.student_id = :id ORDER BY f.due_date DESC');
$stmt->execute(['id' => $id]);
$fees = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT a.*, c.name AS class_name FROM attendance a LEFT JOIN classes c ON c.id = a.class_id WHERE a.student_id = :id ORDER BY a.attendance_date DESC LIMIT 30');
$stmt->execute(['id' => $id]);
$attendance = $stmt->fetchAll();
?>
<div class="page-title">
    <h1><i class="fa-solid fa-user-graduate"></i> Student Profile: <?= e($student['name']) ?></h1>
    <div class="actions">
        <?php
            $whatsappLink = '';
            $phone = preg_replace('/[^0-9]/', '', (string) ($student['guardian_phone'] ?? ''));
            if ($phone !== '') {
                if (str_starts_with($phone, '0')) {
                    $phone = '233' . substr($phone, 1);
                }
                $whatsappLink = 'https://wa.me/' . $phone;
            }
        ?>
        <?php if (!empty($whatsappLink)): ?>
            <a href="<?= e($whatsappLink) ?>" target="_blank" rel="noopener" class="whatsapp-btn" title="Contact parent via WhatsApp"><i class="fa-brands fa-whatsapp"></i> Contact Parent</a>
        <?php endif; ?>
        <a href="student_portal.php?student_id=<?= e($student['id']) ?>" class="button secondary"><i class="fa-solid fa-user"></i> Student Portal</a>
        <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
        <a href="students.php" class="button secondary">Back to List</a>
    </div>
</div>

<div class="grid">
    <div class="card">
        <h2>Personal Information</h2>
        <?php if ($student['passport_picture']): ?>
            <img src="uploads/<?= e($student['passport_picture']) ?>" alt="Passport" style="display: block; width: 120px; height: 120px; object-fit: cover; border-radius: 8px; border: 1px solid #e5e7eb; margin-bottom: 16px;">
        <?php endif; ?>
        <table>
            <tr><th>Admission No</th><td><?= e($student['admission_no']) ?></td></tr>
            <tr><th>Name</th><td><?= e($student['name']) ?></td></tr>
            <tr><th>Gender</th><td><?= e(ucfirst($student['gender'])) ?></td></tr>
            <tr><th>Skin Colour</th><td><?= e($student['skin_colour'] ?? '-') ?></td></tr>
            <tr><th>DOB</th><td><?= e($student['dob'] ?? '-') ?></td></tr>
            <tr><th>Phone</th><td><?= e($student['phone'] ?? '-') ?></td></tr>
            <tr><th>Email</th><td><?= e($student['email'] ?? '-') ?></td></tr>
            <tr><th>Class</th><td><?= e(($student['class_name'] ?? '-') . ($student['class_section'] ? ' - ' . $student['class_section'] : '')) ?></td></tr>
            <tr><th>Status</th><td><span class="badge"><?= e($student['status']) ?></span></td></tr>
        </table>
    </div>
    
    <div class="card">
        <h2>Guardian Information</h2>
        <table>
            <tr><th>Name</th><td><?= e($student['guardian_name'] ?? '-') ?></td></tr>
            <tr><th>Phone</th><td><?= e($student['guardian_phone'] ?? '-') ?></td></tr>
            <tr><th>Enrollment Date</th><td><?= e($student['enrollment_date'] ?? '-') ?></td></tr>
        </table>
        <?php if (!empty($whatsappLink)): ?>
            <a href="<?= e($whatsappLink) ?>" target="_blank" rel="noopener" class="whatsapp-btn" style="margin-top: 12px;"><i class="fa-brands fa-whatsapp"></i> Chat on WhatsApp</a>
        <?php endif; ?>
    </div>
</div>

<div class="card" style="margin-top: 24px;">
    <h2>Fee History</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Amount</th>
                    <th>Paid</th>
                    <th>Due Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($fees): ?>
                    <?php foreach ($fees as $fee): ?>
                        <tr>
                            <td><?= e($fee['title']) ?></td>
                            <td><?= e(number_format($fee['amount'], 2)) ?></td>
                            <td><?= e(number_format($fee['paid_amount'], 2)) ?></td>
                            <td><?= e($fee['due_date']) ?></td>
                            <td><span class="badge"><?= e($fee['status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="muted">No fee records found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card" style="margin-top: 24px;">
    <h2>Recent Attendance</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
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
                            <td><?= e($record['class_name'] ?? '-') ?></td>
                            <td><span class="badge"><?= e($record['status']) ?></span></td>
                            <td><?= e($record['remarks'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="muted">No attendance records found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>