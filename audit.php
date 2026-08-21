<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'super_admin', 'school_admin']);

$stmt = $pdo->query('
    SELECT a.*, s.name AS student_name, st.name AS subject_name, t.name AS term_name, u.full_name AS user_name
    FROM audit_log a
    LEFT JOIN students s ON s.id = a.student_id
    LEFT JOIN subjects st ON st.id = a.subject_id
    LEFT JOIN assessment_terms t ON t.id = a.term_id
    LEFT JOIN users u ON u.id = a.user_id
    ORDER BY a.created_at DESC
    LIMIT 100
');
$logs = $stmt->fetchAll();
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-title">
    <h1><i class="fa-solid fa-clock-rotate-left"></i> Audit Trail</h1>
    <div class="actions">
        <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
    </div>
</div>

<div class="card">
    <h2>Recent Activity</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($logs): ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?= e($log['created_at']) ?></td>
                            <td><?= e($log['user_name'] ?? '-') ?></td>
                            <td><span class="badge"><?= e($log['action']) ?></span></td>
                            <td><?= e($log['details']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="muted">No audit records found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>