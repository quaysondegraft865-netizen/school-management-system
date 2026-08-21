<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'super_admin', 'school_admin']);
require_once __DIR__ . '/includes/header.php';

$classes = $pdo->query('SELECT id, name FROM classes ORDER BY name ASC')->fetchAll();
$terms = $pdo->query('SELECT * FROM assessment_terms ORDER BY created_at DESC')->fetchAll();
?>
<div class="page-title">
    <h1><i class="fa-solid fa-file-export"></i> Reports</h1>
    <div class="actions">
        <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
    </div>
</div>

<div class="grid">
<div class="card">
    <h2>Export Data</h2>
    <p>Download data as CSV files for external use.</p>
    <div class="actions">
        <a href="exports.php?export=csv&type=students" class="button"><i class="fa-solid fa-user-graduate"></i> Students</a>
        <a href="exports.php?export=csv&type=teachers" class="button"><i class="fa-solid fa-chalkboard-user"></i> Teachers</a>
        <a href="exports.php?export=csv&type=classes" class="button"><i class="fa-solid fa-school"></i> Classes</a>
        <a href="exports.php?export=csv&type=subjects" class="button"><i class="fa-solid fa-book"></i> Subjects</a>
        <a href="exports.php?export=csv&type=fees" class="button"><i class="fa-solid fa-money-bill"></i> Fees</a>
        <a href="exports.php?export=csv&type=attendance" class="button"><i class="fa-solid fa-calendar-check"></i> Attendance</a>
        <a href="exports.php?export=csv&type=assessments" class="button"><i class="fa-solid fa-file-pen"></i> Assessments</a>
    </div>
</div>
</div>

<div class="card" style="margin-top: 24px;">
    <h2>Filtered Export</h2>
    <form method="get" action="exports.php">
        <input type="hidden" name="export" value="csv">
        <div class="form-grid">
            <label>
                <i class="fa-solid fa-database"></i> Data Type
                <select name="type" required>
                    <option value="">Select type</option>
                    <option value="students">Students</option>
                    <option value="fees">Fees</option>
                    <option value="attendance">Attendance</option>
                    <option value="assessments">Assessments</option>
                </select>
            </label>
            <label>
                <i class="fa-solid fa-school"></i> Class
                <select name="class_id">
                    <option value="">All Classes</option>
                    <?php foreach ($classes as $class): ?>
                        <option value="<?= e($class['id']) ?>"><?= e($class['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <i class="fa-solid fa-calendar-days"></i> Term
                <select name="term_id">
                    <option value="">All Terms</option>
                    <?php foreach ($terms as $term): ?>
                        <option value="<?= e($term['id']) ?>"><?= e($term['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <i class="fa-solid fa-filter"></i> Status
                <select name="status">
                    <option value="">All Statuses</option>
                    <option value="active">Active Students</option>
                    <option value="inactive">Inactive Students</option>
                    <option value="graduated">Graduated Students</option>
                    <option value="paid">Paid Fees</option>
                    <option value="unpaid">Unpaid Fees</option>
                    <option value="present">Present Attendance</option>
                    <option value="absent">Absent Attendance</option>
                </select>
            </label>
            <label>
                <i class="fa-solid fa-calendar-day"></i> From Date
                <input type="date" name="date_from" value="<?= date('Y-01-01') ?>">
            </label>
            <label>
                <i class="fa-solid fa-calendar-day"></i> To Date
                <input type="date" name="date_to" value="<?= date('Y-12-31') ?>">
            </label>
        </div>
        <button type="submit" style="margin-top: 16px;"><i class="fa-solid fa-file-export"></i> Export Filtered Data</button>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>