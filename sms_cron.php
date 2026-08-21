<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/sms.php';

header('Content-Type: text/plain');

$pdo->exec('CREATE TABLE IF NOT EXISTS sms_notifications (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    term_id INT UNSIGNED NOT NULL,
    parent_user_id INT UNSIGNED NOT NULL,
    student_id INT UNSIGNED NOT NULL,
    phone VARCHAR(30) NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    message TEXT NOT NULL,
    status ENUM("pending", "sent", "failed", "consumed") NOT NULL DEFAULT "pending",
    sent_at TIMESTAMP NULL DEFAULT NULL,
    consumed_at TIMESTAMP NULL DEFAULT NULL,
    failure_reason VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_sms_term (term_id),
    KEY idx_sms_parent (parent_user_id),
    KEY idx_sms_student (student_id),
    KEY idx_sms_token (token),
    KEY idx_sms_status (status),
    CONSTRAINT fk_sms_term FOREIGN KEY (term_id) REFERENCES assessment_terms(id) ON DELETE CASCADE,
    CONSTRAINT fk_sms_parent FOREIGN KEY (parent_user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_sms_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

$stmt = $pdo->query('SELECT id, name, academic_year, end_date FROM assessment_terms WHERE status = "published" AND end_date < CURDATE() ORDER BY created_at ASC');
$terms = $stmt->fetchAll();

if (!$terms) {
    echo "No published terms with past end dates found.\n";
    exit;
}

$totalSent = 0;
$totalFailed = 0;
$totalSkipped = 0;

foreach ($terms as $term) {
    echo "Processing term: " . $term['name'] . " (" . $term['academic_year'] . ")\n";

    $termId = (int) $term['id'];

    $stmt = $pdo->prepare('SELECT COUNT(*) as cnt FROM sms_notifications WHERE term_id = :term_id');
    $stmt->execute(['term_id' => $termId]);
    $alreadyNotified = $stmt->fetchColumn();

    if ((int) $alreadyNotified > 0) {
        echo "  -> Already notified for this term, skipping.\n";
        $totalSkipped++;
        continue;
    }

    $stmt = $pdo->prepare('
        SELECT DISTINCT s.id, s.name, s.admission_no, s.guardian_phone, u.id AS parent_user_id, u.full_name AS parent_name, u.username AS parent_username
        FROM assessments a
        JOIN students s ON s.id = a.student_id
        LEFT JOIN users u ON u.id = s.guardian_id AND u.role = "parent"
        WHERE a.term_id = :term_id
          AND (s.guardian_id IS NOT NULL OR s.id IN (SELECT student_id FROM student_guardians))
    ');
    $stmt->execute(['term_id' => $termId]);
    $students = $stmt->fetchAll();

    if (!$students) {
        echo "  -> No students with linked parents found for this term.\n";
        continue;
    }

    foreach ($students as $student) {
        $studentId = (int) $student['id'];
        $parentUserId = $student['parent_user_id'] ? (int) $student['parent_user_id'] : null;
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

        if (empty($phone) || strlen($phone) < 10) {
            echo "  -> Skipping student " . $student['name'] . ": no parent phone.\n";
            continue;
        }

        if ($parentUserId === null) {
            $stmt4 = $pdo->prepare('SELECT guardian_user_id FROM student_guardians WHERE student_id = :student_id LIMIT 1');
            $stmt4->execute(['student_id' => $studentId]);
            $pivot = $stmt4->fetch();
            $parentUserId = $pivot ? (int) $pivot['guardian_user_id'] : 0;
        }

        if ($parentUserId <= 0) {
            echo "  -> Skipping student " . $student['name'] . ": no parent account.\n";
            continue;
        }

        $token = generate_sms_token($parentUserId, $termId, [$studentId]);
        $link = build_result_link($token);

        $message = "Dear Parent, " . $term['name'] . " results for " . $student['name'] . " (" . $student['admission_no'] . ") are now available. Click to view: " . $link;

        $stmt5 = $pdo->prepare('INSERT INTO sms_notifications (term_id, parent_user_id, student_id, phone, token, message, status) VALUES (:term_id, :parent_user_id, :student_id, :phone, :token, :message, "pending")');
        $stmt5->execute([
            'term_id' => $termId,
            'parent_user_id' => $parentUserId,
            'student_id' => $studentId,
            'phone' => $phone,
            'token' => $token,
            'message' => $message,
        ]);

        $sent = send_sms($phone, $message, ['term_id' => $termId, 'student_id' => $studentId]);

        $status = $sent ? 'sent' : 'failed';
        $sentAt = $sent ? date('Y-m-d H:i:s') : null;

        $stmt6 = $pdo->prepare('UPDATE sms_notifications SET status = :status, sent_at = :sent_at WHERE token = :token');
        $stmt6->execute([
            'status' => $status,
            'sent_at' => $sentAt,
            'token' => $token,
        ]);

        if ($sent) {
            echo "  -> Sent to " . $phone . " for " . $student['name'] . "\n";
            $totalSent++;
        } else {
            echo "  -> Failed for " . $phone . " (" . $student['name'] . ")\n";
            $totalFailed++;
        }
    }

    $stmt7 = $pdo->prepare('UPDATE assessment_terms SET notified_at = NOW() WHERE id = :id');
    $stmt7->execute(['id' => $termId]);
}

echo "\nSummary: Sent={$totalSent}, Failed={$totalFailed}, Skipped={$totalSkipped}\n";
echo "SMS cron completed at " . date('Y-m-d H:i:s') . "\n";
