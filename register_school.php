<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin']);

$error = '';
$success = '';

if (is_post()) {
    $schoolCode = strtoupper(trim((string) ($_POST['school_code'] ?? '')));
    $schoolName = trim((string) ($_POST['school_name'] ?? ''));
    $schoolAddress = trim((string) ($_POST['school_address'] ?? ''));
    $schoolPhone = trim((string) ($_POST['school_phone'] ?? ''));
    $schoolEmail = trim((string) ($_POST['school_email'] ?? ''));
    $schoolWebsite = trim((string) ($_POST['school_website'] ?? ''));
    $academicYear = trim((string) ($_POST['academic_year'] ?? date('Y') . '-' . (date('Y') + 1)));

    if ($schoolCode === '') {
        $schoolCode = 'SCH-' . strtoupper(substr(uniqid(), -8));
    }

    if ($schoolName === '') {
        $error = 'School name is required.';
    } elseif (!filter_var($schoolEmail, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        if ($schoolWebsite === '') {
            $schoolWebsite = 'https://www.' . strtolower(str_replace(' ', '', $schoolName)) . '.edu.gh';
        }

        $settings = json_encode([
            'website' => $schoolWebsite,
            'academic_year' => $academicYear,
        ]);

        try {
            $stmt = $pdo->prepare('INSERT INTO schools (school_code, code, name, address, phone, email, status, created_at, settings, subscription_status) VALUES (:school_code, :code, :name, :address, :phone, :email, :status, NOW(), :settings, "trial")');
            $stmt->execute([
                'school_code' => $schoolCode,
                'code' => $schoolCode,
                'name' => $schoolName,
                'address' => $schoolAddress !== '' ? $schoolAddress : null,
                'phone' => $schoolPhone !== '' ? $schoolPhone : null,
                'email' => $schoolEmail !== '' ? $schoolEmail : null,
                'status' => 'active',
                'settings' => $settings,
            ]);
            $schoolId = (int) $pdo->lastInsertId();

            $success = 'School registered successfully! Code: ' . $schoolCode;
        } catch (PDOException $e) {
            if (str_contains($e->getMessage(), 'Duplicate entry')) {
                $schoolCode = 'SCH-' . strtoupper(substr(uniqid(), -8));
                try {
                    $stmt->execute([
                        'school_code' => $schoolCode,
                        'code' => $schoolCode,
                        'name' => $schoolName,
                        'address' => $schoolAddress !== '' ? $schoolAddress : null,
                        'phone' => $schoolPhone !== '' ? $schoolPhone : null,
                        'email' => $schoolEmail !== '' ? $schoolEmail : null,
                        'status' => 'active',
                        'settings' => $settings,
                    ]);
                    $schoolId = (int) $pdo->lastInsertId();
                    $success = 'School registered successfully! Code: ' . $schoolCode;
                } catch (PDOException $e2) {
                    $error = 'Registration failed: ' . $e2->getMessage();
                }
            } else {
                $error = 'Registration failed: ' . $e->getMessage();
            }
        }

        if (!empty($schoolId)) {
            start_trial_for_school($schoolId, 7);
        }
    }
}

$user = current_user();
$fullName = $user['full_name'] ?? 'User';
$role = $user['role'] ?? 'admin';
$initials = strtoupper(substr($fullName, 0, 2));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register School - Nkroful Agric SHS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
                    <a href="users.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-users w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Users
                    </a>
                    <a href="terms.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-calendar-days w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Terms
                    </a>
                    <a href="assessment.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-file-pen w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Assessments
                    </a>
                    <a href="competency.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-star w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Competency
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
                    <a href="behavior.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-masks-theater w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Behaviour
                    </a>
                    <a href="audit.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-shield-halved w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Audit
                    </a>

                    <a href="register_school.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg bg-indigo-900/50 text-white transition group">
                        <i class="fa-solid fa-school w-5 mr-3 text-indigo-400 group-hover:text-indigo-300"></i> Register School
                    </a>

                    <a href="schools.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-building-columns w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Schools
                    </a>

                    <p class="px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider pt-4 mb-2">Portals & Data</p>
                    
                    <a href="teacher_portal.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-chalkboard-user w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Teacher Portal
                    </a>
                    <a href="parent_portal.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-children w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Parent Portal
                    </a>
                    <a href="reports.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-chart-line w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Reports
                    </a>
                    <a href="search.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-magnifying-glass w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Search
                    </a>
                    <a href="analytics.php" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg hover:bg-slate-800 hover:text-white transition group">
                        <i class="fa-solid fa-chart-bar w-5 mr-3 text-slate-400 group-hover:text-indigo-400"></i> Analytics
                    </a>
                </nav>
            </div>
        </aside>

        <div class="flex-1 flex flex-col overflow-hidden">
            
            <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-6 shadow-sm">
                <div class="w-96">
                    <form action="search.php" method="GET" class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                            <i class="fa-solid fa-magnifying-glass text-gray-400"></i>
                        </span>
                        <input type="text" name="q" placeholder="Search students, staff, or IDs..." class="w-full pl-10 pr-4 py-2 text-sm bg-gray-50 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                    </form>
                </div>

                <div class="flex items-center space-x-4">
                    <a href="logout.php" title="Logout" class="text-slate-400 hover:text-red-400 transition">
                        <i class="fa-solid fa-power-off text-lg"></i>
                    </a>
                    <div class="h-8 w-px bg-gray-200"></div>
                    <div class="flex items-center space-x-2">
                        <div class="w-8 h-8 rounded-full bg-amber-500 overflow-hidden shadow-inner flex items-center justify-center font-bold text-xs text-white"><?= e($initials) ?></div>
                        <div class="text-left">
                            <p class="text-xs font-bold text-slate-800 leading-none"><?= e($fullName) ?></p>
                            <span class="text-[10px] text-slate-400 font-medium"><?= e(ucfirst($role)) ?></span>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 overflow-x-hidden overflow-y-auto p-6 bg-gray-50">
                <div class="max-w-4xl mx-auto">
                    
                    <div class="mb-6">
                        <h1 class="text-2xl font-bold text-gray-900">Register School</h1>
                        <p class="text-sm text-gray-500">Enter school details to register a new school in the system.</p>
                    </div>

                    <?php if ($error !== ''): ?>
                        <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg mb-4 text-sm"><?= e($error) ?></div>
                    <?php endif; ?>
                    <?php if ($success !== ''): ?>
                        <div class="bg-emerald-50 border border-emerald-200 text-emerald-600 px-4 py-3 rounded-lg mb-4 text-sm"><?= e($success) ?></div>
                    <?php endif; ?>

                    <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
                        <form method="post" class="space-y-5">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-semibold text-gray-700 mb-1">School Code</label>
                                    <div class="flex items-center space-x-2">
                                        <input type="text" name="school_code" id="school_code" value="<?= e('SCH-' . strtoupper(substr(uniqid(), -8))) ?>" class="flex-1 px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                        <button type="button" onclick="generateSchoolCode()" class="px-3 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 border border-gray-300 rounded-lg hover:bg-gray-200 transition">Generate</button>
                                    </div>
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-sm font-semibold text-gray-700 mb-1">School Name <span class="text-red-500">*</span></label>
                                    <input type="text" name="school_name" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Enter school name">
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-sm font-semibold text-gray-700 mb-1">Address</label>
                                    <textarea name="school_address" rows="2" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Enter school address"></textarea>
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-1">Phone Number</label>
                                    <input type="text" name="school_phone" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="+233 000 000 000">
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-1">Email Address <span class="text-red-500">*</span></label>
                                    <input type="email" name="school_email" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="info@school.edu.gh">
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-1">Website</label>
                                    <div class="flex items-center space-x-2">
                                        <input type="url" name="school_website" id="school_website" class="flex-1 px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="https://www.school.edu.gh">
                                        <button type="button" onclick="generateWebsite()" class="px-3 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 border border-gray-300 rounded-lg hover:bg-gray-200 transition">Generate</button>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-1">Academic Year</label>
                                    <input type="text" name="academic_year" value="<?= e(date('Y') . '-' . (date('Y') + 1)) ?>" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="2026-2027">
                                </div>
                            </div>

                            <div class="flex items-center justify-end space-x-3 pt-2">
                                <a href="dashboard.php" class="px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition">Cancel</a>
                                <button type="submit" class="px-6 py-2.5 text-sm font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition">Register School</button>
                            </div>
                        </form>
                    </div>

                </div>
            </main>
        </div>

    </div>

    <script>
        function generateSchoolCode() {
            const code = 'SCH-' + Math.random().toString(36).substring(2, 10).toUpperCase();
            document.getElementById('school_code').value = code;
        }
        
        function generateWebsite() {
            const schoolName = document.querySelector('input[name="school_name"]').value.trim();
            if (schoolName) {
                const website = 'https://www.' + schoolName.toLowerCase().replace(/\s+/g, '') + '.edu.gh';
                document.querySelector('input[name="school_website"]').value = website;
            }
        }
    </script>
</body>
</html>
