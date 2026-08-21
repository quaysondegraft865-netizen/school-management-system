<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/sms.php';

$token = trim((string) ($_GET['token'] ?? ''));
$payload = null;
$error = '';

if ($token !== '') {
    $payload = validate_sms_token($token);

    if (!$payload) {
        $error = 'This link is invalid or has expired. Please contact the school for a new link.';
    } else {
        $stmt = $pdo->prepare('SELECT id, token, status, consumed_at, term_id, student_id, parent_user_id FROM sms_notifications WHERE token = :token');
        $stmt->execute(['token' => $token]);
        $record = $stmt->fetch();

        if (!$record) {
            $error = 'This link has already been used or is no longer valid. Please contact the school.';
            $payload = null;
        } elseif ((int) $record['consumed_at'] > 0) {
            $error = 'This link has already been used. Please contact the school for a new link if needed.';
            $payload = null;
        } else {
            $stmt = $pdo->prepare('UPDATE sms_notifications SET consumed_at = NOW() WHERE id = :id');
            $stmt->execute(['id' => (int) $record['id']]);
        }
    }
}

$parentName = '';
$children = [];
$assessmentsByStudent = [];
$feesByStudent = [];
$attendanceByStudent = [];
$termInfo = null;

if ($payload) {
    $parentId = (int) $payload['parent_id'];
    $termId = (int) $payload['term_id'];

    $stmt = $pdo->prepare('SELECT full_name FROM users WHERE id = :id');
    $stmt->execute(['id' => $parentId]);
    $parent = $stmt->fetch();
    $parentName = $parent['full_name'] ?? 'Parent';

    $stmt = $pdo->prepare('SELECT t.name AS term_name, t.academic_year FROM assessment_terms t WHERE t.id = :id');
    $stmt->execute(['id' => $termId]);
    $termInfo = $stmt->fetch();

    $studentIds = array_map('intval', $payload['student_ids']);
    $in = implode(',', array_fill(0, count($studentIds), '?'));

    $stmt = $pdo->prepare('SELECT * FROM students WHERE id IN (' . $in . ')');
    $stmt->execute($studentIds);
    $children = $stmt->fetchAll();

    foreach ($children as $child) {
        $sid = (int) $child['id'];

        $stmt = $pdo->prepare('SELECT a.*, sub.name AS subject_name FROM assessments a JOIN subjects sub ON sub.id = a.subject_id WHERE a.student_id = :id AND a.term_id = :term_id ORDER BY sub.name ASC');
        $stmt->execute(['id' => $sid, 'term_id' => $termId]);
        $assessmentsByStudent[$sid] = $stmt->fetchAll();

        $stmt = $pdo->prepare('SELECT * FROM fees WHERE student_id = :id ORDER BY due_date DESC');
        $stmt->execute(['id' => $sid]);
        $feesByStudent[$sid] = $stmt->fetchAll();

        $stmt = $pdo->prepare('SELECT * FROM attendance WHERE student_id = :id ORDER BY attendance_date DESC LIMIT 20');
        $stmt->execute(['id' => $sid]);
        $attendanceByStudent[$sid] = $stmt->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Term Results - Nkroful Agric SHS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white; }
        }
    </style>
</head>
<body class="bg-gray-50 font-sans antialiased">
    <div class="max-w-5xl mx-auto p-6">
        <div class="no-print flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Term Results</h1>
                <p class="text-sm text-gray-500">Secured result link</p>
            </div>
            <div class="flex items-center gap-3">
                <button onclick="window.print()" class="px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-lg hover:bg-blue-700 transition">
                    <i class="fa-solid fa-print mr-2"></i>Print
                </button>
                <a href="login.php" class="px-4 py-2 bg-gray-100 text-gray-700 text-sm font-semibold rounded-lg hover:bg-gray-200 transition">
                    Login
                </a>
            </div>
        </div>

        <?php if ($error !== ''): ?>
            <div class="bg-red-50 border border-red-200 rounded-xl p-6 text-center">
                <i class="fa-solid fa-circle-exclamation text-red-600 text-3xl mb-3"></i>
                <p class="text-red-700 font-semibold"><?= e($error) ?></p>
                <p class="text-red-600 text-sm mt-2">If you believe this is an error, please contact the school administration.</p>
            </div>
        <?php elseif ($payload && $children): ?>
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 mb-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Parent</p>
                        <p class="text-lg font-bold text-gray-900"><?= e($parentName) ?></p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Term</p>
                        <p class="text-lg font-bold text-gray-900"><?= e($termInfo['term_name'] ?? '-') ?></p>
                        <p class="text-xs text-gray-500"><?= e($termInfo['academic_year'] ?? '') ?></p>
                    </div>
                </div>
            </div>

            <?php foreach ($children as $child): ?>
                <?php
                    $sid = (int) $child['id'];
                    $assessments = $assessmentsByStudent[$sid] ?? [];
                    $fees = $feesByStudent[$sid] ?? [];
                    $attendance = $attendanceByStudent[$sid] ?? [];
                ?>
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden mb-6">
                    <div class="bg-gradient-to-r from-blue-600 to-indigo-700 px-6 py-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-white font-bold text-lg"><?= e($child['name']) ?></h2>
                                <p class="text-blue-100 text-sm">Admission: <?= e($child['admission_no']) ?> &middot; Class: <?= e($child['class_name'] ?? '-') ?></p>
                            </div>
                            <span class="px-3 py-1 bg-white/20 text-white text-xs font-bold rounded-full"><?= e($child['status'] ?? 'Active') ?></span>
                        </div>
                    </div>

                    <div class="p-6">
                        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider mb-4"><i class="fa-solid fa-file-pen mr-2 text-blue-600"></i>Assessments</h3>
                        <?php if ($assessments): ?>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs border-collapse">
                                    <thead>
                                        <tr class="text-gray-400 border-b border-gray-100">
                                            <th class="pb-3 font-medium">Subject</th>
                                            <th class="pb-3 font-medium">CA</th>
                                            <th class="pb-3 font-medium">Exam</th>
                                            <th class="pb-3 font-medium">Total</th>
                                            <th class="pb-3 font-medium">Grade</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-50 font-medium text-gray-600">
                                        <?php foreach ($assessments as $a): ?>
                                            <?php $total = ($a['ca_score'] ?? 0) + ($a['exam_score'] ?? 0); ?>
                                            <tr>
                                                <td class="py-3 font-bold text-gray-800"><?= e($a['subject_name']) ?></td>
                                                <td class="py-3"><?= e($a['ca_score'] ?? '-') ?></td>
                                                <td class="py-3"><?= e($a['exam_score'] ?? '-') ?></td>
                                                <td class="py-3 font-bold text-gray-800"><?= e($total) ?></td>
                                                <td class="py-3"><span class="inline-block px-2 py-1 rounded-full text-[10px] font-bold bg-blue-50 text-blue-600"><?= e($a['grade']) ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-xs text-gray-400">No assessment records found for this term.</p>
                        <?php endif; ?>
                    </div>

                    <div class="px-6 pb-6">
                        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider mb-4 mt-6"><i class="fa-solid fa-money-bill-wave mr-2 text-emerald-600"></i>Fee Status</h3>
                        <?php if ($fees): ?>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs border-collapse">
                                    <thead>
                                        <tr class="text-gray-400 border-b border-gray-100">
                                            <th class="pb-3 font-medium">Title</th>
                                            <th class="pb-3 font-medium">Amount</th>
                                            <th class="pb-3 font-medium">Paid</th>
                                            <th class="pb-3 font-medium">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-50 font-medium text-gray-600">
                                        <?php foreach ($fees as $fee): ?>
                                            <tr>
                                                <td class="py-3 font-bold text-gray-800"><?= e($fee['title']) ?></td>
                                                <td class="py-3">GHS <?= e(number_format($fee['amount'], 2)) ?></td>
                                                <td class="py-3">GHS <?= e(number_format($fee['paid_amount'], 2)) ?></td>
                                                <td class="py-3">
                                                    <span class="inline-block px-2 py-1 rounded-full text-[10px] font-bold <?= match($fee['status']) {
                                                        'paid' => 'bg-emerald-50 text-emerald-600',
                                                        'unpaid' => 'bg-rose-50 text-rose-600',
                                                        'partial' => 'bg-amber-50 text-amber-600',
                                                        'overdue' => 'bg-red-50 text-red-600',
                                                        default => 'bg-gray-100 text-gray-600'
                                                    }; ?>">
                                                        <?= e(ucfirst($fee['status'])) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-xs text-gray-400">No fee records found.</p>
                        <?php endif; ?>
                    </div>

                    <div class="px-6 pb-6">
                        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider mb-4 mt-6"><i class="fa-solid fa-calendar-check mr-2 text-violet-600"></i>Attendance</h3>
                        <?php if ($attendance): ?>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs border-collapse">
                                    <thead>
                                        <tr class="text-gray-400 border-b border-gray-100">
                                            <th class="pb-3 font-medium">Date</th>
                                            <th class="pb-3 font-medium">Status</th>
                                            <th class="pb-3 font-medium">Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-50 font-medium text-gray-600">
                                        <?php foreach ($attendance as $att): ?>
                                            <tr>
                                                <td class="py-3"><?= e(date('d/m/Y', strtotime($att['attendance_date']))) ?></td>
                                                <td class="py-3">
                                                    <span class="inline-block px-2 py-1 rounded-full text-[10px] font-bold <?= match($att['status']) {
                                                        'present' => 'bg-emerald-50 text-emerald-600',
                                                        'absent' => 'bg-rose-50 text-rose-600',
                                                        'late' => 'bg-amber-50 text-amber-600',
                                                        'excused' => 'bg-blue-50 text-blue-600',
                                                        default => 'bg-gray-100 text-gray-600'
                                                    }; ?>">
                                                        <?= e(ucfirst($att['status'])) ?>
                                                    </span>
                                                </td>
                                                <td class="py-3 text-gray-500"><?= e($att['remarks'] ?? '-') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-xs text-gray-400">No attendance records found.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php elseif (!$payload && $token === ''): ?>
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-12 text-center">
                <i class="fa-solid fa-link text-gray-300 text-5xl mb-4"></i>
                <p class="text-gray-500 font-semibold">No result link provided</p>
                <p class="text-gray-400 text-sm mt-2">Please use the link sent to your phone to view term results.</p>
            </div>
        <?php endif; ?>

        <div class="text-center mt-8 no-print">
            <p class="text-xs text-gray-400">&copy; <?= date('Y') ?> Nkroful Agriculture Senior High School. Developed by DE-GRAFT QUAYSON.</p>
        </div>
    </div>
</body>
</html>
