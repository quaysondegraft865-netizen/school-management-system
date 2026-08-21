<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'super_admin', 'school_admin']);

$error = '';
$message = '';

if (is_post()) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create_grade') {
        $scheme = trim((string) ($_POST['scheme'] ?? 'GES'));
        $minScore = (int) ($_POST['min_score'] ?? 0);
        $maxScore = (int) ($_POST['max_score'] ?? 100);
        $grade = strtoupper(trim((string) ($_POST['grade'] ?? '')));
        $remark = trim((string) ($_POST['remark'] ?? ''));
        
        if ($scheme && $grade && $minScore <= $maxScore) {
            $stmt = $pdo->prepare('INSERT INTO grading_rules (scheme, min_score, max_score, grade, remark) VALUES (:scheme, :min_score, :max_score, :grade, :remark)');
            $stmt->execute([
                'scheme' => $scheme,
                'min_score' => $minScore,
                'max_score' => $maxScore,
                'grade' => $grade,
                'remark' => $remark
            ]);
            $message = 'Grading rule added.';
        } else {
            $error = 'All fields are required and min score must be <= max score.';
        }
    }
}

$stmt = $pdo->query('SELECT * FROM grading_rules ORDER BY scheme, min_score DESC');
$rules = $stmt->fetchAll();
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-title">
    <h1><i class="fa-solid fa-graduation-cap"></i> Grading Rules</h1>
    <div class="actions">
        <a href="dashboard.php" class="button secondary"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
    </div>
</div>

<div class="card">
    <h2>Add Grading Rule</h2>
    <?php if ($message): ?>
        <div class="alert alert-success"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post">
        <input type="hidden" name="action" value="create_grade">
        <div class="form-grid">
            <label>
                <i class="fa-solid fa-book"></i> Scheme
                <select name="scheme">
                    <option value="GES">GES Standard</option>
                    <option value="SHS">SHS Standard</option>
                    <option value="International">International</option>
                </select>
            </label>
            <label>
                <i class="fa-solid fa-1"></i> Min Score
                <input type="number" name="min_score" min="0" max="100" required>
            </label>
            <label>
                <i class="fa-solid fa-2"></i> Max Score
                <input type="number" name="max_score" min="0" max="100" required>
            </label>
            <label>
                <i class="fa-solid fa-a"></i> Grade
                <input type="text" name="grade" maxlength="5" required>
            </label>
            <label>
                <i class="fa-solid fa-comment"></i> Remark
                <input type="text" name="remark" required>
            </label>
        </div>
        <button type="submit" style="margin-top: 16px;"><i class="fa-solid fa-plus"></i> Add Rule</button>
    </form>
</div>

<div class="card" style="margin-top: 24px;">
    <h2>Grading Rules</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Scheme</th>
                    <th>Range</th>
                    <th>Grade</th>
                    <th>Remark</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rules as $rule): ?>
                    <tr>
                        <td><span class="badge"><?= e($rule['scheme']) ?></span></td>
                        <td><?= e($rule['min_score']) ?> - <?= e($rule['max_score']) ?></td>
                        <td><span class="badge"><?= e($rule['grade']) ?></span></td>
                        <td><?= e($rule['remark']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>