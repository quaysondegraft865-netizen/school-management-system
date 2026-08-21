<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'super_admin', 'school_admin']);
require_once __DIR__ . '/includes/header.php';

$dateFrom = $_GET['date_from'] ?? date('Y-01-01');
$dateTo = $_GET['date_to'] ?? date('Y-12-31');

$stmt = $pdo->query('SELECT status, COUNT(*) as count FROM students GROUP BY status');
$studentStatus = [];
while ($row = $stmt->fetch()) {
    $studentStatus[$row['status']] = $row['count'];
}

$stmt = $pdo->query('SELECT status, SUM(amount) as total FROM fees GROUP BY status');
$feeStatus = [];
while ($row = $stmt->fetch()) {
    $feeStatus[$row['status']] = $row['total'] ?? 0;
}

$stmt = $pdo->prepare('SELECT DATE_FORMAT(created_at, "%Y-%m") as month, COUNT(*) as count FROM students WHERE created_at BETWEEN :from AND :to GROUP BY month ORDER BY month DESC LIMIT 12');
$stmt->execute(['from' => $dateFrom, 'to' => $dateTo . ' 23:59:59']);
$enrollmentTrend = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT DATE_FORMAT(due_date, "%Y-%m") as month, SUM(amount) as total, SUM(paid_amount) as collected FROM fees WHERE due_date BETWEEN :from AND :to GROUP BY month ORDER BY month DESC LIMIT 12');
$stmt->execute(['from' => $dateFrom, 'to' => $dateTo]);
$feeTrend = $stmt->fetchAll();

$stmt = $pdo->query('SELECT grade, COUNT(*) as count FROM assessments GROUP BY grade ORDER BY grade');
$gradeDist = [];
while ($row = $stmt->fetch()) {
    $gradeDist[$row['grade']] = $row['count'];
}

$stmt = $pdo->query('SELECT t.name AS term_name, COUNT(a.id) as assessment_count FROM assessment_terms t LEFT JOIN assessments a ON a.term_id = t.id GROUP BY t.id ORDER BY t.created_at DESC LIMIT 4');
$termStats = $stmt->fetchAll();
?>
<div class="page-title">
    <h1><i class="fa-solid fa-chart-line"></i> Analytics</h1>
    <div class="actions">
        <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
    </div>
</div>

<div class="card">
    <form method="get" style="display: flex; gap: 16px; flex-wrap: wrap;">
        <label>
            From
            <input type="date" name="date_from" value="<?= e($dateFrom) ?>">
        </label>
        <label>
            To
            <input type="date" name="date_to" value="<?= e($dateTo) ?>">
        </label>
        <button type="submit" style="align-self: flex-end;">Filter</button>
    </form>
</div>

<div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));">
    <div class="card">
        <h2>Student Distribution</h2>
        <div style="height: 200px;">
            <canvas id="studentChart"></canvas>
        </div>
    </div>
    <div class="card">
        <h2>Fee Collection Status</h2>
        <div style="height: 200px;">
            <canvas id="feeChart"></canvas>
        </div>
    </div>
</div>

<div class="grid" style="margin-top: 24px;">
    <div class="card">
        <h2>Monthly Enrollments</h2>
        <div style="height: 180px;">
            <canvas id="enrollmentChart"></canvas>
        </div>
    </div>
    <div class="card">
        <h2>Monthly Fee Collection</h2>
        <div style="height: 180px;">
            <canvas id="collectionChart"></canvas>
        </div>
    </div>
</div>

<div class="card" style="margin-top: 24px;">
    <h2>Grade Distribution</h2>
    <div style="height: 200px;">
        <canvas id="gradeChart"></canvas>
    </div>
</div>

<div class="card" style="margin-top: 24px;">
    <h2>Assessment Summary by Term</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Term</th>
                    <th>Assessments Recorded</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($termStats as $t): ?>
                    <tr>
                        <td><?= e($t['term_name']) ?></td>
                        <td><span class="badge"><?= e($t['assessment_count']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const studentCtx = document.getElementById('studentChart').getContext('2d');
new Chart(studentCtx, {
    type: 'doughnut',
    data: {
        labels: ['Active', 'Inactive', 'Graduated'],
        datasets: [{
            data: [<?= $studentStatus['active'] ?? 0 ?>, <?= $studentStatus['inactive'] ?? 0 ?>, <?= $studentStatus['graduated'] ?? 0 ?>],
            backgroundColor: ['#2563eb', '#64748b', '#16a34a']
        }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
});

const feeCtx = document.getElementById('feeChart').getContext('2d');
new Chart(feeCtx, {
    type: 'bar',
    data: {
        labels: ['Unpaid', 'Paid', 'Partial', 'Overdue'],
        datasets: [{
            data: [<?= $feeStatus['unpaid'] ?? 0 ?>, <?= $feeStatus['paid'] ?? 0 ?>, <?= $feeStatus['partial'] ?? 0 ?>, <?= $feeStatus['overdue'] ?? 0 ?>],
            backgroundColor: ['#dc2626', '#16a34a', '#f59e0b', '#ea580c']
        }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});

const enrollmentCtx = document.getElementById('enrollmentChart').getContext('2d');
new Chart(enrollmentCtx, {
    type: 'line',
    data: {
        labels: <?= json_encode(array_column($enrollmentTrend, 'month')) ?>,
        datasets: [{
            label: 'Students',
            data: <?= json_encode(array_column($enrollmentTrend, 'count')) ?>,
            borderColor: '#2563eb',
            tension: 0.3
        }]
    },
    options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
});

const collectionCtx = document.getElementById('collectionChart').getContext('2d');
new Chart(collectionCtx, {
    type: 'line',
    data: {
        labels: <?= json_encode(array_column($feeTrend, 'month')) ?>,
        datasets: [{
            label: 'Total Fees',
            data: <?= json_encode(array_column($feeTrend, 'total')) ?>,
            borderColor: '#dc2626',
            tension: 0.3
        }, {
            label: 'Collected',
            data: <?= json_encode(array_column($feeTrend, 'collected')) ?>,
            borderColor: '#16a34a',
            tension: 0.3
        }]
    },
    options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
});

const gradeCtx = document.getElementById('gradeChart').getContext('2d');
new Chart(gradeCtx, {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_keys($gradeDist)) ?>,
        datasets: [{
            label: 'Count',
            data: <?= json_encode(array_values($gradeDist)) ?>,
            backgroundColor: ['#2563eb', '#16a34a', '#f59e0b', '#f97316', '#dc2626', '#64748b']
        }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>