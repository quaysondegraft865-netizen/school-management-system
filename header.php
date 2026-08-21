<?php

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_login();

$user = current_user();
$role = $user['role'] ?? '';
$isStudent = $role === 'student';
$isParent = $role === 'parent';
$isTeacher = $role === 'teacher';
$isSchoolAdmin = $role === 'school_admin';
$isAdmin = in_array($role, ['admin', 'super_admin'], true);
$isSchoolAdmin = $isAdmin || $role === 'school_admin';

$userId = (int) ($user['id'] ?? 0);
$passportPicture = null;
if ($userId > 0) {
    try {
        $stmt = $pdo->prepare('SELECT passport_picture FROM users WHERE id = :id');
        $stmt->execute(['id' => $userId]);
        $row = $stmt->fetch();
        $passportPicture = $row ? ($row['passport_picture'] ?? null) : null;
    } catch (Throwable $e) {
        $passportPicture = null;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#172033">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" href="assets/icon.svg">
    <title>School Management</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('sw.js').catch(function () {});
            });
        }
    </script>
</head>
<body>
<div class="app">
    <header class="menubar">
        <div class="brand">
            <img src="assets/logo.jpg" alt="Nkroful Agric SHS" style="height: 36px; width: auto; border-radius: 6px; margin-right: 10px; vertical-align: middle;">
            Nkroful Agric SHS
        </div>
        <div class="menubar-right">
            <?php if (!empty($passportPicture)): ?>
                <img src="uploads/<?= e($passportPicture) ?>" alt="Profile" style="height: 32px; width: 32px; border-radius: 50%; object-fit: cover; border: 2px solid #2563eb; margin-right: 8px; vertical-align: middle;">
            <?php endif; ?>
            <span class="menubar-user"><?= e($user['full_name'] ?? 'User') ?></span>
            <select class="menu-select" id="roleMenuSelect" aria-label="Menu" onchange="if(this.value)location.href=this.value">
                <option value="" disabled selected>Menu</option>
                <?php if (!$isStudent && !$isParent): ?>
                <option value="dashboard.php">Dashboard</option>
                <?php endif; ?>

                <?php if ($isAdmin): ?>
                <option value="users.php">Users</option>
                <option value="schools.php">Schools</option>
                <option value="terms.php">Terms</option>
                <option value="imports.php">Import</option>
                <option value="grading.php">Grading</option>
                <option value="report_card.php">Report Cards</option>
                <option value="approval.php">Approvals</option>
                <option value="audit.php">Audit</option>
                <option value="analytics.php">Analytics</option>
                <option value="reports.php">Reports</option>
                <option value="timetable.php">Timetable</option>
                <option value="school_settings.php">School Settings</option>
                <option value="subscription.php">Subscription</option>
                <?php endif; ?>

                <?php if ($isSchoolAdmin): ?>
                <option value="students.php">Students</option>
                <option value="teachers.php">Teachers</option>
                <option value="classes.php">Classes</option>
                <option value="subjects.php">Subjects</option>
                <option value="assessment.php">Assessments</option>
                <option value="sba_scores.php">SBA Scores</option>
                <option value="beca_analysis.php">BECE Analysis</option>
                <option value="exams.php">Online Exams</option>
                <option value="lesson_plans.php">Lesson Plans</option>
                <option value="exercises.php">Exercises</option>
                <option value="behavior.php">Behaviour</option>
                <option value="competency.php">Competency</option>
                <option value="search.php">Search</option>
                <option value="exports.php">Exports</option>
                <option value="alumni.php">Alumni & Records</option>
                <option value="transport.php">Fees & Transport</option>
                <?php endif; ?>

                <?php if ($isTeacher || $isSchoolAdmin): ?>
                <option value="teacher_portal.php">Teacher Portal</option>
                <?php endif; ?>

                <?php if ($isParent || $isSchoolAdmin || $isAdmin): ?>
                <option value="parent_portal.php">Parent Portal</option>
                <?php endif; ?>

                <?php if ($isStudent): ?>
                <option value="student_portal.php?student_id=<?= (int) ($_SESSION['student_id'] ?? 0) ?>">My Portal</option>
                <?php endif; ?>

                <option value="logout.php">Logout</option>
            </select>
        </div>
    </header>
    <main class="content">
        <?php render_flashes(); ?>
