<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_login();

$user = current_user();
if (isset($user['role']) && $user['role'] === 'super_admin') {
    redirect('super_admin.php');
}

require_active_subscription();

$user = current_user();
$fullName = $user['full_name'] ?? 'User';
$role = $user['role'] ?? 'admin';
$initials = strtoupper(substr($fullName, 0, 2));
$isStudent = $role === 'student';
$isParent = $role === 'parent';
$isTeacher = $role === 'teacher';
$isSchoolAdmin = $role === 'school_admin';
$isAdmin = in_array($role, ['admin', 'super_admin'], true);
$isSchoolAdmin = $isAdmin || $role === 'school_admin';

$stats = [];
$queries = [];

if ($isAdmin) {
    $queries = [
        'Students' => 'SELECT COUNT(*) AS total FROM students',
        'Teachers' => 'SELECT COUNT(*) AS total FROM teachers',
        'Classes' => 'SELECT COUNT(*) AS total FROM classes',
        'Subjects' => 'SELECT COUNT(*) AS total FROM subjects',
        'Schools' => 'SELECT COUNT(*) AS total FROM schools',
        'Pending Fees' => 'SELECT COUNT(*) AS total FROM fees WHERE status = "unpaid"',
    ];
} elseif ($isSchoolAdmin) {
    $queries = [
        'Students' => 'SELECT COUNT(*) AS total FROM students',
        'Teachers' => 'SELECT COUNT(*) AS total FROM teachers',
        'Classes' => 'SELECT COUNT(*) AS total FROM classes',
        'Subjects' => 'SELECT COUNT(*) AS total FROM subjects',
        'Assessments' => 'SELECT COUNT(*) AS total FROM assessments',
        'Pending Fees' => 'SELECT COUNT(*) AS total FROM fees WHERE status = "unpaid"',
    ];
} elseif ($isTeacher) {
    $queries = [
        'My Classes' => 'SELECT COUNT(DISTINCT c.id) FROM classes c WHERE c.class_teacher_id = :teacher_id',
        'My Students' => 'SELECT COUNT(DISTINCT s.id) FROM students s JOIN classes c ON c.id = s.class_id WHERE c.class_teacher_id = :teacher_id',
        'Assessments' => 'SELECT COUNT(*) AS total FROM assessments',
        'Pending Fees' => 'SELECT COUNT(*) AS total FROM fees WHERE status = "unpaid"',
    ];
} elseif ($isParent) {
    $queries = [
        'My Children' => 'SELECT COUNT(*) FROM students WHERE guardian_id = :parent_id OR id IN (SELECT student_id FROM student_guardians WHERE guardian_user_id = :parent_id)',
        'Upcoming Fees' => 'SELECT COUNT(*) FROM fees WHERE student_id IN (SELECT id FROM students WHERE guardian_id = :parent_id OR id IN (SELECT student_id FROM student_guardians WHERE guardian_user_id = :parent_id)) AND status != "paid"',
        'Assessments' => 'SELECT COUNT(*) FROM assessments WHERE student_id IN (SELECT id FROM students WHERE guardian_id = :parent_id OR id IN (SELECT student_id FROM student_guardians WHERE guardian_user_id = :parent_id))',
    ];
} elseif ($isStudent) {
    $queries = [
        'My Attendance' => 'SELECT COUNT(*) FROM attendance WHERE student_id = :student_id',
        'My Fees' => 'SELECT COUNT(*) FROM fees WHERE student_id = :student_id',
        'My Assessments' => 'SELECT COUNT(*) FROM assessments WHERE student_id = :student_id',
    ];
}

foreach ($queries as $label => $sql) {
    if ($isTeacher && str_contains($sql, ':teacher_id')) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['teacher_id' => (int) ($_SESSION['user_id'] ?? 0)]);
    } elseif ($isParent && (str_contains($sql, ':parent_id') || str_contains($sql, ':guardian_id'))) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['parent_id' => (int) ($_SESSION['user_id'] ?? 0), 'guardian_id' => (int) ($_SESSION['user_id'] ?? 0), 'guardian_user_id' => (int) ($_SESSION['user_id'] ?? 0)]);
    } elseif ($isStudent && str_contains($sql, ':student_id')) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['student_id' => (int) ($_SESSION['student_id'] ?? 0)]);
    } else {
        $stmt = $pdo->query($sql);
    }
    $stats[] = ['label' => $label, 'value' => $stmt->fetchColumn()];
}

if ($isStudent) {
    $studentId = (int) ($_SESSION['student_id'] ?? 0);
    $stmt = $pdo->prepare('SELECT s.id, s.admission_no, s.name, s.phone, c.name AS class_name FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = :id');
    $stmt->execute(['id' => $studentId]);
    $recentStudents = [$stmt->fetch()];
    $recentFees = [];
    $latestTerm = [];
    $topSubjects = [];
} elseif ($isParent) {
    $parentId = (int) ($_SESSION['user_id'] ?? 0);
    $stmt = $pdo->prepare('SELECT s.id, s.admission_no, s.name, s.phone, c.name AS class_name FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.guardian_id = :guardian_id OR s.id IN (SELECT student_id FROM student_guardians WHERE guardian_user_id = :guardian_user_id) ORDER BY s.created_at DESC LIMIT 5');
    $stmt->execute(['guardian_id' => $parentId, 'guardian_user_id' => $parentId]);
    $recentStudents = $stmt->fetchAll();
    $stmt = $pdo->prepare('SELECT f.id, f.title, f.amount, f.paid_amount, f.due_date, s.name AS student_name, f.status FROM fees f JOIN students s ON s.id = f.student_id WHERE s.guardian_id = :guardian_id OR s.id IN (SELECT student_id FROM student_guardians WHERE guardian_user_id = :guardian_user_id) ORDER BY f.due_date ASC LIMIT 5');
    $stmt->execute(['guardian_id' => $parentId, 'guardian_user_id' => $parentId]);
    $recentFees = $stmt->fetchAll();
    $latestTerm = $pdo->query('SELECT at.name AS term_name, at.academic_year, at.status, COUNT(a.id) AS count FROM assessment_terms at LEFT JOIN assessments a ON a.term_id = at.id GROUP BY at.id ORDER BY at.created_at DESC LIMIT 1')->fetch();
    $topSubjectsStmt = $pdo->prepare('SELECT s.name AS subject_name, COUNT(a.id) AS count FROM subjects s JOIN assessments a ON a.subject_id = s.id WHERE a.student_id IN (SELECT id FROM students WHERE guardian_id = :guardian_id OR id IN (SELECT student_id FROM student_guardians WHERE guardian_user_id = :guardian_user_id)) GROUP BY s.id ORDER BY count DESC LIMIT 5');
    $topSubjectsStmt->execute(['guardian_id' => $parentId, 'guardian_user_id' => $parentId]);
    $topSubjects = $topSubjectsStmt->fetchAll();
} elseif ($isTeacher) {
    $teacherId = (int) ($_SESSION['user_id'] ?? 0);
    $stmt = $pdo->prepare('SELECT s.id, s.admission_no, s.name, s.phone, c.name AS class_name FROM students s JOIN classes c ON c.id = s.class_id WHERE c.class_teacher_id = :teacher_id ORDER BY s.created_at DESC LIMIT 5');
    $stmt->execute(['teacher_id' => $teacherId]);
    $recentStudents = $stmt->fetchAll();
    $stmt = $pdo->prepare('SELECT f.id, f.title, f.amount, f.paid_amount, f.due_date, s.name AS student_name, f.status FROM fees f JOIN students s ON s.id = f.student_id JOIN classes c ON c.id = s.class_id WHERE c.class_teacher_id = :teacher_id ORDER BY f.due_date ASC LIMIT 5');
    $stmt->execute(['teacher_id' => $teacherId]);
    $recentFees = $stmt->fetchAll();
    $latestTerm = $pdo->query('SELECT at.name AS term_name, at.academic_year, at.status, COUNT(a.id) AS count FROM assessment_terms at LEFT JOIN assessments a ON a.term_id = at.id GROUP BY at.id ORDER BY at.created_at DESC LIMIT 1')->fetch();
    $topSubjectsStmt = $pdo->prepare('SELECT s.name AS subject_name, COUNT(a.id) AS count FROM subjects s JOIN assessments a ON a.subject_id = s.id JOIN classes c ON c.id = s.class_id WHERE c.class_teacher_id = :teacher_id GROUP BY s.id ORDER BY count DESC LIMIT 5');
    $topSubjectsStmt->execute(['teacher_id' => $teacherId]);
    $topSubjects = $topSubjectsStmt->fetchAll();
} else {
    $stmt = $pdo->query('SELECT s.id, s.admission_no, s.name, s.phone, c.name AS class_name FROM students s LEFT JOIN classes c ON c.id = s.class_id ORDER BY s.created_at DESC LIMIT 5');
    $recentStudents = $stmt->fetchAll();
    $stmt = $pdo->query('SELECT f.id, f.title, f.amount, f.paid_amount, f.due_date, s.name AS student_name, f.status FROM fees f JOIN students s ON s.id = f.student_id ORDER BY f.due_date ASC LIMIT 5');
    $recentFees = $stmt->fetchAll();
    $stmt = $pdo->query('SELECT at.name AS term_name, at.academic_year, at.status, COUNT(a.id) AS count FROM assessment_terms at LEFT JOIN assessments a ON a.term_id = at.id GROUP BY at.id ORDER BY at.created_at DESC LIMIT 1');
    $latestTerm = $stmt->fetch();
    $stmt = $pdo->query('SELECT s.name AS subject_name, COUNT(a.id) AS count FROM subjects s JOIN assessments a ON a.subject_id = s.id GROUP BY s.id ORDER BY count DESC LIMIT 5');
    $topSubjects = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nkroful Agric SHS - Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: #1e293b; }
        ::-webkit-scrollbar-thumb { background: #475569; border-radius: 4px; }
    </style>
</head>
<body class="bg-gray-100 font-sans antialiased">

    <div class="flex h-screen overflow-hidden">
        
        <aside class="w-64 bg-slate-900 text-slate-300 flex flex-col justify-between hidden md:flex shadow-xl z-10">
            <div>
                <div class="h-16 flex items-center px-6 bg-slate-950 border-b border-slate-800">
                    <i class="fa-solid fa-graduation-cap text-indigo-400 text-2xl mr-3"></i>
                     <span class="text-white font-bold text-lg tracking-wide">Nkroful Agric SHS</span>
                </div>

                <nav class="p-4 space-y-1 overflow-y-auto max-h-[calc(100vh-140px)]">
                    <p class="px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Main Menu</p>
                    
                    <a href="dashboard.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-chart-pie w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Dashboard
                    </a>

                    <?php if ($isAdmin): ?>
                    <a href="users.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-users w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Users
                    </a>
                    <a href="schools.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-building-columns w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Schools
                    </a>
                    <a href="terms.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-calendar-days w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Terms
                    </a>
                    <a href="imports.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-file-import w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Import
                    </a>
                    <a href="grading.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-check-to-slot w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Grading
                    </a>
                    <a href="report_card.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-id-card w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Report Cards
                    </a>
                    <a href="approval.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-clipboard-check w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Approvals
                    </a>
                    <a href="sms.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-message w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> SMS
                    </a>
                    <a href="audit.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-shield-halved w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Audit
                    </a>
                    <a href="analytics.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-chart-bar w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Analytics
                    </a>
                    <a href="reports.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-chart-line w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Reports
                    </a>
                    <a href="timetable.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-table-cells w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Timetable
                    </a>
                    <?php endif; ?>

                    <?php if ($isSchoolAdmin): ?>
                    <a href="students.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-user-graduate w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Students
                    </a>
                    <a href="teachers.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-chalkboard-user w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Teachers
                    </a>
                    <a href="classes.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-school w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Classes
                    </a>
                    <a href="subjects.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-book w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Subjects
                    </a>
                    <a href="assessment.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-file-pen w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Assessments
                    </a>
                    <a href="behavior.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-masks-theater w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Behaviour
                    </a>
                    <a href="competency.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-star w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Competency
                    </a>
                    <a href="search.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-magnifying-glass w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Search
                    </a>
                    <a href="exports.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-file-export w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Exports
                    </a>
                    <?php endif; ?>

                    <?php if ($isTeacher || $isSchoolAdmin): ?>
                    <a href="teacher_portal.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-chalkboard-user w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Teacher Portal
                    </a>
                    <?php endif; ?>

                    <?php if ($isParent || $isSchoolAdmin || $isAdmin): ?>
                    <a href="parent_portal.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-children w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Parent Portal
                    </a>
                    <?php endif; ?>

                    <?php if ($isStudent): ?>
                    <a href="student_portal.php?student_id=<?= (int) ($_SESSION['student_id'] ?? 0) ?>" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-user-graduate w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> My Portal
                    </a>
                    <?php endif; ?>

                    <p class="px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider pt-4 mb-2">Login Portals</p>

                    <?php if (!$isStudent && !$isParent && !$isTeacher): ?>
                    <a href="student_login.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-user-graduate w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Student Login
                    </a>
                    <?php endif; ?>
                    <?php if (!$isParent && !$isStudent && !$isTeacher): ?>
                    <a href="parent_login.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-user-group w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Parent Login
                    </a>
                    <?php endif; ?>
                    <?php if (!$isStudent && !$isParent && !$isTeacher && !$isSchoolAdmin): ?>
                    <a href="admin_login.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-user-shield w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Admin Login
                    </a>
                    <?php endif; ?>
                    <?php if (!$isStudent && !$isParent && !$isTeacher && !$isSchoolAdmin): ?>
                    <a href="superadmin_login.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-user-lock w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Super Admin Login
                    </a>
                    <?php endif; ?>
                    <?php if (!$isStudent && !$isTeacher && !$isParent && !$isSchoolAdmin): ?>
                    <a href="school_login.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-school w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> School Portal
                    </a>
                    <?php endif; ?>
                    <?php if (!$isStudent && !$isParent && !$isTeacher && !$isSchoolAdmin): ?>
                    <a href="teacher_login.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-chalkboard-user w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Teacher Login
                    </a>
                    <?php endif; ?>
                </nav>
            </div>
        </aside>

        <div class="flex-1 flex flex-col overflow-hidden">
            
            <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-6 shadow-sm">
                <div class="w-96">
                    <?php if (!$isStudent): ?>
                    <form action="search.php" method="GET" class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                            <i class="fa-solid fa-magnifying-glass text-gray-400"></i>
                        </span>
                        <input type="text" name="q" placeholder="Search students, staff, or IDs..." class="w-full pl-10 pr-4 py-2 text-sm bg-gray-50 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                    </form>
                    <?php endif; ?>
                </div>

                <div class="flex items-center space-x-4">
                    <a href="logout.php" title="Logout" class="text-slate-400 hover:text-red-400 transition">
                        <i class="fa-solid fa-power-off text-lg"></i>
                    </a>
                    <div class="h-8 w-px bg-gray-200"></div>
                    <div class="flex items-center space-x-2">
                        <?php if (!empty($user['passport_picture'])): ?>
                            <img src="uploads/<?= e($user['passport_picture']) ?>" alt="Profile" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover; border: 2px solid #2563eb;">
                        <?php else: ?>
                            <div class="w-8 h-8 rounded-full bg-amber-500 overflow-hidden shadow-inner flex items-center justify-center font-bold text-xs text-white"><?= e($initials) ?></div>
                        <?php endif; ?>
                        <div class="text-left">
                            <p class="text-xs font-bold text-slate-800 leading-none"><?= e($fullName) ?></p>
                            <span class="text-[10px] text-slate-400 font-medium"><?= e(ucfirst($role)) ?></span>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 overflow-x-hidden overflow-y-auto p-6 bg-gray-50">
                <div class="max-w-7xl mx-auto">
                    
                    <div class="mb-6">
                        <h1 class="text-2xl font-bold text-gray-900">Dashboard</h1>
                        <p class="text-sm text-gray-500">Welcome back, <?= e(explode(' ', $fullName)[0]) ?>. Here's what's happening today.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                        <?php foreach ($stats as $stat): ?>
                            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex items-center justify-between">
                                <div>
                                    <span class="text-[11px] font-semibold text-slate-400 block mb-1"><?= e($stat['label']) ?></span>
                                    <span class="text-2xl font-black text-slate-800"><?= e($stat['value']) ?></span>
                                </div>
                                <div class="w-11 h-11 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center text-lg">
                                    <?php
                                    $icon = match ($stat['label']) {
                                        'Students' => 'fa-user-graduate',
                                        'Teachers' => 'fa-chalkboard-user',
                                        'Classes' => 'fa-school',
                                        'Subjects' => 'fa-book',
                                        'Assessments' => 'fa-file-pen',
                                        'Pending Fees' => 'fa-wallet',
                                        default => 'fa-circle'
                                    };
                                    ?>
                                    <i class="fa-solid <?= $icon ?>"></i>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
                        
                        <div class="xl:col-span-8 space-y-6">
                            
                            <?php if (!$isStudent): ?>
                            <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                                    <h3 class="font-bold text-sm text-slate-800">Quick Navigation</h3>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                                    <a href="students.php" class="border border-slate-100 bg-slate-50/50 p-4 rounded-xl flex flex-col items-center justify-between hover:bg-blue-50 transition text-center">
                                        <div class="flex items-start justify-between w-full">
                                            <span class="p-2 bg-blue-50 text-blue-500 rounded-lg text-sm"><i class="fa-solid fa-user-graduate"></i></span>
                                        </div>
                                        <div class="mt-4 mb-1 w-full">
                                            <h4 class="text-xs font-bold text-slate-800">Students</h4>
                                        </div>
                                    </a>
                                    <a href="teachers.php" class="border border-slate-100 bg-slate-50/50 p-4 rounded-xl flex flex-col items-center justify-between hover:bg-emerald-50 transition text-center">
                                        <div class="flex items-start justify-between w-full">
                                            <span class="p-2 bg-emerald-50 text-emerald-500 rounded-lg text-sm"><i class="fa-solid fa-chalkboard-user"></i></span>
                                        </div>
                                        <div class="mt-4 mb-1 w-full">
                                            <h4 class="text-xs font-bold text-slate-800">Teachers</h4>
                                        </div>
                                    </a>
                                    <a href="classes.php" class="border border-slate-100 bg-slate-50/50 p-4 rounded-xl flex flex-col items-center justify-between hover:bg-amber-50 transition text-center">
                                        <div class="flex items-start justify-between w-full">
                                            <span class="p-2 bg-amber-50 text-amber-500 rounded-lg text-sm"><i class="fa-solid fa-school"></i></span>
                                        </div>
                                        <div class="mt-4 mb-1 w-full">
                                            <h4 class="text-xs font-bold text-slate-800">Classes</h4>
                                        </div>
                                    </a>
                                    <a href="subjects.php" class="border border-slate-100 bg-slate-50/50 p-4 rounded-xl flex flex-col items-center justify-between hover:bg-rose-50 transition text-center">
                                        <div class="flex items-start justify-between w-full">
                                            <span class="p-2 bg-rose-50 text-rose-500 rounded-lg text-sm"><i class="fa-solid fa-book"></i></span>
                                        </div>
                                        <div class="mt-4 mb-1 w-full">
                                            <h4 class="text-xs font-bold text-slate-800">Subjects</h4>
                                        </div>
                                    </a>
                                    <a href="assessment.php" class="border border-slate-100 bg-slate-50/50 p-4 rounded-xl flex flex-col items-center justify-between hover:bg-purple-50 transition text-center">
                                        <div class="flex items-start justify-between w-full">
                                            <span class="p-2 bg-purple-50 text-purple-500 rounded-lg text-sm"><i class="fa-solid fa-file-pen"></i></span>
                                        </div>
                                        <div class="mt-4 mb-1 w-full">
                                            <h4 class="text-xs font-bold text-slate-800">Assessments</h4>
                                        </div>
                                    </a>
                                    <a href="terms.php" class="border border-slate-100 bg-slate-50/50 p-4 rounded-xl flex flex-col items-center justify-between hover:bg-cyan-50 transition text-center">
                                        <div class="flex items-start justify-between w-full">
                                            <span class="p-2 bg-cyan-50 text-cyan-500 rounded-lg text-sm"><i class="fa-solid fa-calendar-days"></i></span>
                                        </div>
                                        <div class="mt-4 mb-1 w-full">
                                            <h4 class="text-xs font-bold text-slate-800">Terms</h4>
                                        </div>
                                    </a>
                                    <a href="report_card.php" class="border border-slate-100 bg-slate-50/50 p-4 rounded-xl flex flex-col items-center justify-between hover:bg-orange-50 transition text-center">
                                        <div class="flex items-start justify-between w-full">
                                            <span class="p-2 bg-orange-50 text-orange-500 rounded-lg text-sm"><i class="fa-solid fa-file-invoice"></i></span>
                                        </div>
                                        <div class="mt-4 mb-1 w-full">
                                            <h4 class="text-xs font-bold text-slate-800">Report Cards</h4>
                                        </div>
                                    </a>
                                    <a href="users.php" class="border border-slate-100 bg-slate-50/50 p-4 rounded-xl flex flex-col items-center justify-between hover:bg-violet-50 transition text-center">
                                        <div class="flex items-start justify-between w-full">
                                            <span class="p-2 bg-violet-50 text-violet-500 rounded-lg text-sm"><i class="fa-solid fa-users"></i></span>
                                        </div>
                                        <div class="mt-4 mb-1 w-full">
                                            <h4 class="text-xs font-bold text-slate-800">Users</h4>
                                        </div>
                                    </a>
                                    <a href="imports.php" class="border border-slate-100 bg-slate-50/50 p-4 rounded-xl flex flex-col items-center justify-between hover:bg-teal-50 transition text-center">
                                        <div class="flex items-start justify-between w-full">
                                            <span class="p-2 bg-teal-50 text-teal-500 rounded-lg text-sm"><i class="fa-solid fa-file-import"></i></span>
                                        </div>
                                        <div class="mt-4 mb-1 w-full">
                                            <h4 class="text-xs font-bold text-slate-800">Import</h4>
                                        </div>
                                    </a>
                                    <a href="grading.php" class="border border-slate-100 bg-slate-50/50 p-4 rounded-xl flex flex-col items-center justify-between hover:bg-lime-50 transition text-center">
                                        <div class="flex items-start justify-between w-full">
                                            <span class="p-2 bg-lime-50 text-lime-500 rounded-lg text-sm"><i class="fa-solid fa-check-to-slot"></i></span>
                                        </div>
                                        <div class="mt-4 mb-1 w-full">
                                            <h4 class="text-xs font-bold text-slate-800">Grading</h4>
                                        </div>
                                    </a>
                                    <a href="approval.php" class="border border-slate-100 bg-slate-50/50 p-4 rounded-xl flex flex-col items-center justify-between hover:bg-pink-50 transition text-center">
                                        <div class="flex items-start justify-between w-full">
                                            <span class="p-2 bg-pink-50 text-pink-500 rounded-lg text-sm"><i class="fa-solid fa-clipboard-check"></i></span>
                                        </div>
                                        <div class="mt-4 mb-1 w-full">
                                            <h4 class="text-xs font-bold text-slate-800">Approvals</h4>
                                        </div>
                                    </a>
                                    <a href="behavior.php" class="border border-slate-100 bg-slate-50/50 p-4 rounded-xl flex flex-col items-center justify-between hover:bg-fuchsia-50 transition text-center">
                                        <div class="flex items-start justify-between w-full">
                                            <span class="p-2 bg-fuchsia-50 text-fuchsia-500 rounded-lg text-sm"><i class="fa-solid fa-masks-theater"></i></span>
                                        </div>
                                        <div class="mt-4 mb-1 w-full">
                                            <h4 class="text-xs font-bold text-slate-800">Behaviour</h4>
                                        </div>
                                    </a>
                                    <a href="competency.php" class="border border-slate-100 bg-slate-50/50 p-4 rounded-xl flex flex-col items-center justify-between hover:bg-sky-50 transition text-center">
                                        <div class="flex items-start justify-between w-full">
                                            <span class="p-2 bg-sky-50 text-sky-500 rounded-lg text-sm"><i class="fa-solid fa-star"></i></span>
                                        </div>
                                        <div class="mt-4 mb-1 w-full">
                                            <h4 class="text-xs font-bold text-slate-800">Competency</h4>
                                        </div>
                                    </a>
                                    <a href="audit.php" class="border border-slate-100 bg-slate-50/50 p-4 rounded-xl flex flex-col items-center justify-between hover:bg-red-50 transition text-center">
                                        <div class="flex items-start justify-between w-full">
                                            <span class="p-2 bg-red-50 text-red-500 rounded-lg text-sm"><i class="fa-solid fa-shield-halved"></i></span>
                                        </div>
                                        <div class="mt-4 mb-1 w-full">
                                            <h4 class="text-xs font-bold text-slate-800">Audit</h4>
                                        </div>
                                    </a>
                                    <a href="reports.php" class="border border-slate-100 bg-slate-50/50 p-4 rounded-xl flex flex-col items-center justify-between hover:bg-indigo-50 transition text-center">
                                        <div class="flex items-start justify-between w-full">
                                            <span class="p-2 bg-indigo-50 text-indigo-500 rounded-lg text-sm"><i class="fa-solid fa-chart-line"></i></span>
                                        </div>
                                        <div class="mt-4 mb-1 w-full">
                                            <h4 class="text-xs font-bold text-slate-800">Reports</h4>
                                        </div>
                                    </a>
                                    <a href="analytics.php" class="border border-slate-100 bg-slate-50/50 p-4 rounded-xl flex flex-col items-center justify-between hover:bg-cyan-50 transition text-center">
                                        <div class="flex items-start justify-between w-full">
                                            <span class="p-2 bg-cyan-50 text-cyan-500 rounded-lg text-sm"><i class="fa-solid fa-chart-bar"></i></span>
                                        </div>
                                        <div class="mt-4 mb-1 w-full">
                                            <h4 class="text-xs font-bold text-slate-800">Analytics</h4>
                                        </div>
                                    </a>
                                    <a href="search.php" class="border border-slate-100 bg-slate-50/50 p-4 rounded-xl flex flex-col items-center justify-between hover:bg-emerald-50 transition text-center">
                                        <div class="flex items-start justify-between w-full">
                                            <span class="p-2 bg-emerald-50 text-emerald-500 rounded-lg text-sm"><i class="fa-solid fa-magnifying-glass"></i></span>
                                        </div>
                                        <div class="mt-4 mb-1 w-full">
                                            <h4 class="text-xs font-bold text-slate-800">Search</h4>
                                        </div>
                                    </a>
                                    <a href="register_school.php" class="border border-slate-100 bg-slate-50/50 p-4 rounded-xl flex flex-col items-center justify-between hover:bg-orange-50 transition text-center">
                                        <div class="flex items-start justify-between w-full">
                                            <span class="p-2 bg-orange-50 text-orange-500 rounded-lg text-sm"><i class="fa-solid fa-school"></i></span>
                                        </div>
                                        <div class="mt-4 mb-1 w-full">
                                            <h4 class="text-xs font-bold text-slate-800">Register School</h4>
                                        </div>
                                    </a>
                                    <a href="teachers.php" class="border border-slate-100 bg-slate-50/50 p-4 rounded-xl flex flex-col items-center justify-between hover:bg-emerald-50 transition text-center">
                                        <div class="flex items-start justify-between w-full">
                                            <span class="p-2 bg-emerald-50 text-emerald-500 rounded-lg text-sm"><i class="fa-solid fa-chalkboard-user"></i></span>
                                        </div>
                                        <div class="mt-4 mb-1 w-full">
                                            <h4 class="text-xs font-bold text-slate-800">Teachers</h4>
                                        </div>
                                    </a>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if (!$isStudent): ?>
                            <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
                                <div class="flex items-center justify-between mb-4">
                                    <h3 class="font-bold text-sm text-slate-800">Fee Overview</h3>
                                </div>
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left text-xs border-collapse">
                                        <thead>
                                            <tr class="text-slate-400 border-b border-slate-100">
                                                <th class="pb-3 font-medium">Student</th>
                                                <th class="pb-3 font-medium">Title</th>
                                                <th class="pb-3 font-medium">Amount</th>
                                                <th class="pb-3 font-medium">Paid</th>
                                                <th class="pb-3 font-medium">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-50 font-medium text-slate-600">
                                            <?php if ($recentFees): ?>
                                                <?php foreach ($recentFees as $fee): ?>
                                                    <tr>
                                                        <td class="py-3 font-bold text-slate-800"><?= e($fee['student_name']) ?></td>
                                                        <td class="py-3 text-slate-400"><?= e($fee['title']) ?></td>
                                                        <td class="py-3 text-slate-700">GHS <?= e(number_format($fee['amount'], 2)) ?></td>
                                                        <td class="py-3 text-slate-700">GHS <?= e(number_format($fee['paid_amount'], 2)) ?></td>
                                                        <td class="py-3">
                                                            <span class="inline-block px-2 py-1 rounded-full text-[10px] font-bold <?= match($fee['status']) {
                                                                'paid' => 'bg-emerald-50 text-emerald-600',
                                                                'unpaid' => 'bg-rose-50 text-rose-600',
                                                                'partial' => 'bg-amber-50 text-amber-600',
                                                                'overdue' => 'bg-red-50 text-red-600',
                                                                default => 'bg-slate-100 text-slate-600'
                                                            }; ?>">
                                                                <?= e(ucfirst($fee['status'])) ?>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr><td colspan="5" class="py-3 text-slate-400">No fee records added yet.</td></tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>

                        <?php if (!$isStudent): ?>
                        <div class="xl:col-span-4 space-y-6">
                            
                            <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
                                <div class="flex items-center justify-between mb-4">
                                    <h3 class="font-bold text-sm text-slate-800">Assessment Summary</h3>
                                    <span class="text-[10px] font-bold text-blue-600 bg-blue-50 px-2 py-1 rounded-full"><?= e($latestTerm['term_name'] ?? 'No Term') ?></span>
                                </div>
                                <div class="space-y-3.5">
                                    <?php if ($topSubjects): ?>
                                        <?php foreach ($topSubjects as $s): ?>
                                            <div class="flex items-center justify-between">
                                                <div class="flex items-center space-x-3">
                                                    <div class="w-9 h-9 rounded-xl flex items-center justify-center text-sm text-blue-600 bg-blue-50">
                                                        <i class="fa-solid fa-book"></i>
                                                    </div>
                                                    <div>
                                                        <p class="text-xs font-bold text-slate-800"><?= e($s['subject_name']) ?></p>
                                                        <span class="text-[10px] text-slate-400 font-medium"><?= e($s['count']) ?> assessments</span>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <p class="text-xs text-slate-400">No assessments recorded yet.</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm flex items-center justify-between">
                                <div>
                                    <h3 class="font-bold text-sm text-slate-800">Latest Term</h3>
                                    <p class="text-2xl font-black text-slate-800 my-1"><?= e($latestTerm['term_name'] ?? '-') ?></p>
                                    <span class="text-[10px] text-slate-400 font-medium block"><?= e($latestTerm['academic_year'] ?? '') ?> • <?= e($latestTerm['count'] ?? 0) ?> assessments</span>
                                </div>
                                <div class="bg-gradient-to-br from-blue-700 to-indigo-800 text-white p-3 rounded-xl shadow-md text-center max-w-[100px] relative overflow-hidden">
                                    <span class="text-[10px] bg-white/20 px-1 py-0.5 rounded block font-mono font-bold tracking-tight mb-1">TERM</span>
                                    <span class="text-[9px] font-bold leading-tight block opacity-90">Active</span>
                                </div>
                            </div>

                            <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
                                <div class="flex items-center justify-between mb-2">
                                    <h3 class="font-bold text-sm text-slate-800">Platform Activity</h3>
                                </div>
                                <div style="height: 200px;">
                                    <canvas id="activityChart"></canvas>
                                </div>
                            </div>

                        </div>
                        <?php endif; ?>

                    </div>

                </div>
            </main>
        </div>

    </div>

    <script>
        const ctx = document.getElementById('activityChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'Activity',
                    data: [12, 19, 8, 15, 22, 10, 5],
                    backgroundColor: '#2563eb',
                    borderRadius: 8,
                    barThickness: 12
                }]
            },
            options: {
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { font: { size: 10 } } },
                    x: { grid: { display: false }, ticks: { font: { size: 10 } } }
                },
                responsive: true,
                maintainAspectRatio: false
            }
        });
    </script>
</body>
</html>
