<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/sms.php';
require_role(['admin', 'super_admin', 'school_admin']);

$message = '';
$error = '';

function send_term_sms(int $termId, PDO $pdo): void
{
    $stmt = $pdo->prepare('SELECT id, name, academic_year FROM assessment_terms WHERE id = :id');
    $stmt->execute(['id' => $termId]);
    $term = $stmt->fetch();

    if (!$term) {
        return;
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM sms_notifications WHERE term_id = :term_id');
    $stmt->execute(['term_id' => $termId]);
    if ((int) $stmt->fetchColumn() > 0) {
        return;
    }

    $stmt = $pdo->prepare('
        SELECT DISTINCT s.id, s.name, s.admission_no, s.guardian_phone, u.id AS parent_user_id
        FROM assessments a
        JOIN students s ON s.id = a.student_id
        LEFT JOIN users u ON u.id = s.guardian_id AND u.role = "parent"
        WHERE a.term_id = :term_id
          AND (s.guardian_id IS NOT NULL OR s.id IN (SELECT student_id FROM student_guardians))
    ');
    $stmt->execute(['term_id' => $termId]);
    $students = $stmt->fetchAll();

    foreach ($students as $student) {
        $studentId = (int) $student['id'];
        $parentUserId = $student['parent_user_id'] ? (int) $student['parent_user_id'] : 0;
        $phone = preg_replace('/[^0-9+]/', '', $student['guardian_phone'] ?? '');

        if (empty($phone) || strlen($phone) < 10) {
            $stmt2 = $pdo->prepare('SELECT guardian_user_id FROM student_guardians WHERE student_id = :student_id LIMIT 1');
            $stmt2->execute(['student_id' => $studentId]);
            $pivot = $stmt2->fetch();

            if ($pivot) {
                $parentUserId = (int) $pivot['guardian_user_id'];
                $stmt3 = $pdo->prepare('SELECT phone FROM users WHERE id = :id AND role = "parent"');
                $stmt3->execute(['id' => $parentUserId]);
                $parent = $stmt3->fetch();
                $phone = preg_replace('/[^0-9+]/', '', $parent['phone'] ?? '');
            }
        }

        if (empty($phone) || strlen($phone) < 10 || $parentUserId <= 0) {
            continue;
        }

        $token = generate_sms_token($parentUserId, $termId, [$studentId]);
        $link = build_result_link($token);
        $messageText = "Dear Parent, " . $term['name'] . " results for " . $student['name'] . " (" . $student['admission_no'] . ") are now available. Click to view: " . $link;

        $stmt4 = $pdo->prepare('INSERT INTO sms_notifications (term_id, parent_user_id, student_id, phone, token, message, status) VALUES (:term_id, :parent_user_id, :student_id, :phone, :token, :message, "pending")');
        $stmt4->execute([
            'term_id' => $termId,
            'parent_user_id' => $parentUserId,
            'student_id' => $studentId,
            'phone' => $phone,
            'token' => $token,
            'message' => $messageText,
        ]);

        $sent = send_sms($phone, $messageText, ['term_id' => $termId, 'student_id' => $studentId]);
        $status = $sent ? 'sent' : 'failed';
        $sentAt = $sent ? date('Y-m-d H:i:s') : null;

        $stmt5 = $pdo->prepare('UPDATE sms_notifications SET status = :status, sent_at = :sent_at WHERE token = :token');
        $stmt5->execute([
            'status' => $status,
            'sent_at' => $sentAt,
            'token' => $token,
        ]);
    }

    $pdo->prepare('UPDATE assessment_terms SET notified_at = NOW() WHERE id = :id')->execute(['id' => $termId]);
}

if (is_post()) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'approve_term') {
        $termId = (int) ($_POST['term_id'] ?? 0);
        $stmt = $pdo->prepare('UPDATE assessment_terms SET status = "published", published_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $termId]);
        send_term_sms($termId, $pdo);
        $message = 'Term results published successfully. SMS notifications sent to parents.';
    }
    
    if ($action === 'lock_term') {
        $termId = (int) ($_POST['term_id'] ?? 0);
        $stmt = $pdo->prepare('UPDATE assessment_terms SET status = "locked" WHERE id = :id');
        $stmt->execute(['id' => $termId]);
        $message = 'Term assessments locked.';
    }
}

$stmt = $pdo->query('
    SELECT t.*, COUNT(a.id) as assessment_count, 
           COUNT(CASE WHEN a.grade IS NOT NULL THEN 1 END) as completed_count
    FROM assessment_terms t 
    LEFT JOIN assessments a ON a.term_id = t.id 
    GROUP BY t.id 
    ORDER BY t.created_at DESC
');
$terms = $stmt->fetchAll();
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-title">
    <h1><i class="fa-solid fa-clipboard-check"></i> Assessment Approval</h1>
    <div class="actions">
        <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
    </div>
</div>

<div class="card">
    <h2>Term Approval Status</h2>
    <?php if ($message): ?>
        <div class="alert alert-success"><?= e($message) ?></div>
    <?php endif; ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Term</th>
                    <th>Academic Year</th>
                    <th>Status</th>
                    <th>Assessments</th>
                    <th>Completed</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($terms as $term): ?>
                    <tr>
                        <td><?= e($term['name']) ?></td>
                        <td><?= e($term['academic_year']) ?></td>
                        <td><span class="badge" style="background: <?= $term['status'] === 'active' ? '#2563eb' : ($term['status'] === 'locked' ? '#f59e0b' : '#16a34a') ?>;"><?= e($term['status'] === 'active' ? 'Active' : ($term['status'] === 'locked' ? 'Locked' : 'Published')) ?></span></td>
                        <td><?= e($term['assessment_count']) ?></td>
                        <td>
                            <?php if ($term['assessment_count'] > 0): ?>
                                <?= e($term['completed_count']) ?>/<?= e($term['assessment_count']) ?> 
                                (<?= e(round($term['completed_count'] / $term['assessment_count'] * 100)) ?>%)
                            <?php else: ?> - <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($term['status'] === 'active'): ?>
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="action" value="lock_term">
                                    <input type="hidden" name="term_id" value="<?= e($term['id']) ?>">
                                    <button type="submit" class="button secondary" onclick="return confirm('Lock all assessments for this term?');"><i class="fa-solid fa-lock"></i> Lock</button>
                                </form>
                            <?php elseif ($term['status'] === 'locked'): ?>
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="action" value="approve_term">
                                    <input type="hidden" name="term_id" value="<?= e($term['id']) ?>">
                                    <button type="submit" class="button" onclick="return confirm('Publish term results?');"><i class="fa-solid fa-upload"></i> Publish</button>
                                </form>
                            <?php else: ?>
                                <span class="muted">Published</span>
                            <?php endif; ?>
                            <a href="assessment.php?term=<?= e($term['id']) ?>" class="button secondary"><i class="fa-solid fa-eye"></i> View</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>