<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'super_admin', 'school_admin']);

$message = '';
$error = '';
$classId = (int) ($_GET['class'] ?? 0);
$termId = (int) ($_GET['term'] ?? 0);
$academicYear = (string) ($_GET['academic_year'] ?? date('Y') . '-' . (date('Y') + 1));

$classes = [];
$terms = [];
$subjects = [];
$timetable = [];
$selectedClass = null;
$selectedTerm = null;

$stmt = $pdo->query('SELECT * FROM classes ORDER BY name ASC');
$classes = $stmt->fetchAll();

$stmt = $pdo->query('SELECT * FROM assessment_terms ORDER BY created_at DESC');
$terms = $stmt->fetchAll();

if ($classId > 0) {
    foreach ($classes as $c) {
        if ($c['id'] == $classId) {
            $selectedClass = $c;
            break;
        }
    }
}

if ($termId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM assessment_terms WHERE id = :id');
    $stmt->execute(['id' => $termId]);
    $selectedTerm = $stmt->fetch();
}

if ($classId > 0) {
    $stmt = $pdo->prepare('SELECT s.id, s.name, s.code, s.teacher_id, t.name as teacher_name FROM subjects s LEFT JOIN teachers t ON t.id = s.teacher_id WHERE s.class_id = :class_id ORDER BY s.name ASC');
    $stmt->execute(['class_id' => $classId]);
    $subjects = $stmt->fetchAll();
}

if (is_post() && isset($_POST['action']) && $_POST['action'] === 'generate_timetable') {
    if (!$classId || !$termId || !$selectedClass) {
        $error = 'Please select a class and term.';
    } elseif (!$subjects) {
        $error = 'No subjects found for this class. Please add subjects first.';
    } else {
        $stmt = $pdo->prepare('DELETE FROM timetable_entries WHERE class_id = :class_id AND academic_year = :academic_year AND (term_id = :term_id OR term_id = 0)');
        $stmt->execute([
            'class_id' => $classId,
            'academic_year' => $academicYear,
            'term_id' => $termId
        ]);

        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
        $periods = range(1, 8);
        $startHour = 8;

        $subjectPool = [];
        foreach ($subjects as $subject) {
            $periodsPerWeek = max(2, min(5, (int) ceil(40 / count($subjects))));
            for ($i = 0; $i < $periodsPerWeek; $i++) {
                $subjectPool[] = $subject;
            }
        }

        $teacherLoad = [];
        $allocated = [];

        foreach ($days as $dayIndex => $day) {
            $daySubjects = [];
            $available = $subjectPool;
            shuffle($available);

            foreach ($periods as $period) {
                foreach ($available as $key => $subject) {
                    $teacherId = $subject['teacher_id'] ?? null;
                    $loadKey = $teacherId ?: 'no_teacher';

                    if (isset($teacherLoad[$dayIndex][$loadKey])) {
                        continue;
                    }

                    $startTime = sprintf('%02d:00', $startHour + ($period - 1));
                    $endTime = sprintf('%02d:00', $startHour + $period);

                    $stmt = $pdo->prepare('INSERT INTO timetable_entries (class_id, school_id, subject_id, teacher_id, day_of_week, period_number, start_time, end_time, room, academic_year, term_id) VALUES (:class_id, :school_id, :subject_id, :teacher_id, :day_of_week, :period_number, :start_time, :end_time, :room, :academic_year, :term_id)');
                    $stmt->execute([
                        'class_id' => $classId,
                        'school_id' => $selectedClass['school_id'] ?? null,
                        'subject_id' => $subject['id'],
                        'teacher_id' => $teacherId,
                        'day_of_week' => $day,
                        'period_number' => $period,
                        'start_time' => $startTime,
                        'end_time' => $endTime,
                        'room' => '',
                        'academic_year' => $academicYear,
                        'term_id' => $termId
                    ]);

                    $teacherLoad[$dayIndex][$loadKey] = true;
                    $allocated[] = [
                        'id' => $pdo->lastInsertId(),
                        'day' => $day,
                        'period' => $period,
                        'subject' => $subject,
                    ];

                    unset($available[$key]);

                    $extra = max(0, count($periods) - count($allocated));
                    $remainingCore = array_values(array_filter($available, function($s) use ($subject) {
                        return $s['id'] === $subject['id'];
                    }));

                    break;
                }
            }
        }

        $message = 'Timetable generated successfully with ' . count($allocated) . ' entries for ' . count($days) . ' days and ' . count($periods) . ' periods per day.';
        
        $stmt = $pdo->prepare('SELECT te.*, s.name as subject_name, s.code as subject_code, t.name as teacher_name FROM timetable_entries te LEFT JOIN subjects s ON s.id = te.subject_id LEFT JOIN teachers t ON t.id = te.teacher_id WHERE te.class_id = :class_id AND te.academic_year = :academic_year AND te.term_id = :term_id ORDER BY FIELD(te.day_of_week, "Monday","Tuesday","Wednesday","Thursday","Friday"), te.period_number ASC');
        $stmt->execute([
            'class_id' => $classId,
            'academic_year' => $academicYear,
            'term_id' => $termId
        ]);
        $timetable = $stmt->fetchAll();
    }
} elseif ($classId > 0 && $termId > 0) {
    $stmt = $pdo->prepare('SELECT te.*, s.name as subject_name, s.code as subject_code, t.name as teacher_name FROM timetable_entries te LEFT JOIN subjects s ON s.id = te.subject_id LEFT JOIN teachers t ON t.id = te.teacher_id WHERE te.class_id = :class_id AND te.academic_year = :academic_year AND te.term_id = :term_id ORDER BY FIELD(te.day_of_week, "Monday","Tuesday","Wednesday","Thursday","Friday"), te.period_number ASC');
    $stmt->execute([
        'class_id' => $classId,
        'academic_year' => $academicYear,
        'term_id' => $termId
    ]);
    $timetable = $stmt->fetchAll();
}

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
$periods = range(1, 8);

$timetableGrid = [];
foreach ($days as $day) {
    $timetableGrid[$day] = [];
    foreach ($periods as $period) {
        $timetableGrid[$day][$period] = null;
    }
}

foreach ($timetable as $entry) {
    $timetableGrid[$entry['day_of_week']][$entry['period_number']] = $entry;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Timetable - Nkroful Agric SHS</title>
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
        .form-grid { display: flex; gap: 16px; flex-wrap: wrap; }
        .form-grid label { display: flex; flex-direction: column; gap: 6px; min-width: 200px; }
        .timetable-grid { overflow-x: auto; margin-top: 16px; }
        .timetable-table { width: 100%; border-collapse: collapse; min-width: 900px; }
        .timetable-table th, .timetable-table td { border: 1px solid #e2e8f0; padding: 12px; text-align: center; vertical-align: top; }
        .timetable-table th { background: #f8fafc; font-size: 13px; text-transform: uppercase; letter-spacing: .04em; }
        .timetable-table td { background: #fff; min-height: 80px; }
        .timetable-table .empty-cell { background: #f8fafc; }
        .subject-card { background: #eff6ff; border-radius: 8px; padding: 10px; text-align: left; border-left: 4px solid #2563eb; }
        .subject-card .subject-name { font-weight: 700; color: #172033; font-size: 14px; margin-bottom: 4px; }
        .subject-card .subject-code { font-size: 11px; color: #64748b; }
        .subject-card .teacher-name { font-size: 11px; color: #0891b2; margin-top: 4px; }
        .period-time { font-size: 11px; color: #94a3b8; margin-top: 4px; }
        .muted { color: #64748b; }
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 16px; }
        .alert-success { background: #dcfce7; color: #166534; }
        .alert-error { background: #fee2e2; color: #991b1b; }
        .button.success { background: #16a34a; }
        .button.danger { background: #dc2626; }
    </style>
</head>
<body>
<div class="app">
    <main class="content">
        <div class="page-title">
            <h1><i class="fa-solid fa-table-cells"></i> Timetable</h1>
        </div>

        <div class="card">
            <form method="get" class="form-grid">
                <label>
                    <i class="fa-solid fa-calendar-days"></i> Academic Year
                    <input type="text" name="academic_year" value="<?= e($academicYear) ?>" placeholder="e.g., 2026-2027">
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
                <label>
                    <i class="fa-solid fa-calendar-check"></i> Term
                    <select name="term" onchange="this.form.submit()">
                        <option value="">Select Term</option>
                        <?php foreach ($terms as $t): ?>
                            <option value="<?= e($t['id']) ?>" <?= $termId == $t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?> (<?= e($t['academic_year']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </form>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?= e($message) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($classId > 0 && $termId > 0 && $selectedClass && $selectedTerm): ?>
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                <div>
                    <h2 style="margin: 0;">Timetable - <?= e($selectedClass['name']) ?> <?= e($selectedClass['section'] ?? '') ?></h2>
                    <p class="muted" style="margin: 4px 0 0 0; font-size: 14px;">
                        <?= e($selectedTerm['name']) ?> | <?= e($academicYear) ?> | Generated automatically
                    </p>
                </div>
                <form method="post" style="margin: 0;">
                    <input type="hidden" name="action" value="generate_timetable">
                    <input type="hidden" name="class" value="<?= e($classId) ?>">
                    <input type="hidden" name="term" value="<?= e($termId) ?>">
                    <input type="hidden" name="academic_year" value="<?= e($academicYear) ?>">
                    <button type="submit" class="button success"><i class="fa-solid fa-rotate"></i> Regenerate Timetable</button>
                </form>
            </div>

            <?php if (!$timetableGrid['Monday']): ?>
                <p class="muted" style="margin-top: 16px;">No timetable entries found. Click "Regenerate Timetable" to auto-generate.</p>
            <?php else: ?>
            <div class="timetable-grid">
                <table class="timetable-table">
                    <thead>
                        <tr>
                            <th style="width: 80px;">Period</th>
                            <?php foreach ($days as $day): ?>
                                <th><?= e($day) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($periods as $period): ?>
                            <tr>
                                <td><strong>Period <?= e($period) ?></strong></td>
                                <?php foreach ($days as $day): ?>
                                    <td>
                                        <?php $entry = $timetableGrid[$day][$period]; ?>
                                        <?php if ($entry): ?>
                                            <div class="subject-card">
                                                <div class="subject-name"><?= e($entry['subject_name'] ?? '-') ?></div>
                                                <?php if ($entry['subject_code']): ?>
                                                    <div class="subject-code"><?= e($entry['subject_code']) ?></div>
                                                <?php endif; ?>
                                                <?php if ($entry['teacher_name']): ?>
                                                    <div class="teacher-name"><i class="fa-solid fa-user"></i> <?= e($entry['teacher_name']) ?></div>
                                                <?php endif; ?>
                                                <?php if ($entry['start_time'] && $entry['end_time']): ?>
                                                    <div class="period-time"><i class="fa-regular fa-clock"></i> <?= e($entry['start_time']) ?> - <?= e($entry['end_time']) ?></div>
                                                <?php endif; ?>
                                                <?php if ($entry['room']): ?>
                                                    <div class="period-time"><i class="fa-solid fa-door-open"></i> <?= e($entry['room']) ?></div>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="muted" style="font-size: 12px;">-</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="muted" style="margin-top: 16px; font-size: 14px;">
                <i class="fa-solid fa-circle-info"></i> Timetable is auto-generated based on class subjects and their assigned teachers. 
                Teachers are scheduled only once per day to avoid conflicts.
            </p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

    </main>
</div>
</body>
</html>
