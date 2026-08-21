<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
if (!in_array(current_user()['role'] ?? '', ['admin', 'accountant', 'school_admin'], true)) {
    flash('error', 'Access denied.');
    redirect('dashboard.php');
}
require_once __DIR__ . '/includes/header.php';

if (is_post()) {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM fees WHERE id = :id');
        $stmt->execute(['id' => $id]);
        flash('success', 'Fee record deleted.');
        redirect('fees.php');
    }

    if ($action === 'bulk_generate') {
        $classId = (int) ($_POST['class_id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $amount = max(0, (float) ($_POST['amount'] ?? 0));
        $dueDate = (string) ($_POST['due_date'] ?? '');

        if ($classId <= 0 || $title === '' || $amount <= 0 || $dueDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
            flash('error', 'Class, title, amount, and valid due date are required.');
        } else {
            $feeStatus = $dueDate < date('Y-m-d') ? 'overdue' : 'unpaid';
            $stmt = $pdo->prepare('
                INSERT INTO fees (student_id, title, amount, due_date, paid_amount, payment_method, status)
                SELECT s.id, :title, :amount, :due_date, 0, NULL, :fee_status
                FROM students s
                LEFT JOIN fees f ON f.student_id = s.id AND f.title = :title2 AND f.due_date = :due_date2
                WHERE s.class_id = :class_id AND s.status = "active" AND f.id IS NULL
            ');
            $stmt->execute([
                'title' => $title,
                'title2' => $title,
                'amount' => $amount,
                'due_date' => $dueDate,
                'due_date2' => $dueDate,
                'fee_status' => $feeStatus,
                'class_id' => $classId,
            ]);
            flash('success', 'Generated ' . $stmt->rowCount() . ' fee record(s) for the class.');
        }
        redirect('fees.php');
    }

    $id = (int) ($_POST['id'] ?? 0);
    $studentId = (int) ($_POST['student_id'] ?? 0);
    $title = trim((string) ($_POST['title'] ?? ''));
    $amount = max(0, (float) ($_POST['amount'] ?? 0));
    $dueDate = (string) ($_POST['due_date'] ?? '');
    $paidAmount = min(max(0, (float) ($_POST['paid_amount'] ?? 0)), $amount);
    $paymentDate = $_POST['payment_date'] === '' ? null : (string) $_POST['payment_date'];
    $paymentMethod = $_POST['payment_method'] === '' ? null : (string) $_POST['payment_method'];

    if ($studentId <= 0 || $title === '' || $amount <= 0 || $dueDate === '') {
        flash('error', 'Student, title, amount, and due date are required.');
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
        flash('error', 'Invalid due date format.');
    } elseif (!empty($paymentDate) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $paymentDate)) {
        flash('error', 'Invalid payment date format.');
    } else {
        if ($paidAmount >= $amount) {
            $status = 'paid';
        } elseif ($paidAmount > 0) {
            $status = 'partial';
        } elseif ($dueDate < date('Y-m-d')) {
            $status = 'overdue';
        } else {
            $status = 'unpaid';
        }

        try {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE fees SET student_id = :student_id, title = :title, amount = :amount, due_date = :due_date, paid_amount = :paid_amount, payment_date = :payment_date, payment_method = :payment_method, status = :status WHERE id = :id');
                $stmt->execute([
                    'student_id' => $studentId,
                    'title' => $title,
                    'amount' => $amount,
                    'due_date' => $dueDate,
                    'paid_amount' => $paidAmount,
                    'payment_date' => $paymentDate,
                    'payment_method' => $paymentMethod,
                    'status' => $status,
                    'id' => $id,
                ]);
                flash('success', 'Fee record updated.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO fees (student_id, title, amount, due_date, paid_amount, payment_date, payment_method, status) VALUES (:student_id, :title, :amount, :due_date, :paid_amount, :payment_date, :payment_method, :status)');
                $stmt->execute([
                    'student_id' => $studentId,
                    'title' => $title,
                    'amount' => $amount,
                    'due_date' => $dueDate,
                    'paid_amount' => $paidAmount,
                    'payment_date' => $paymentDate,
                    'payment_method' => $paymentMethod,
                    'status' => $status,
                ]);
                flash('success', 'Fee record created.');
            }
        } catch (PDOException $exception) {
            flash('error', 'Unable to save fee record.');
        }

        redirect('fees.php');
    }
}

$id = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editFee = null;
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM fees WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $editFee = $stmt->fetch() ?: null;
}

$statusFilter = $_GET['status'] ?? '';
$params = [];
$sql = '
    SELECT f.*, s.admission_no, s.name AS student_name, c.name AS class_name, c.section AS class_section
    FROM fees f
    JOIN students s ON s.id = f.student_id
    LEFT JOIN classes c ON c.id = s.class_id
';

if ($statusFilter !== '' && in_array($statusFilter, ['unpaid', 'paid', 'partial', 'overdue'], true)) {
    $sql .= ' WHERE f.status = :status';
    $params['status'] = $statusFilter;
}

$sql .= ' ORDER BY f.due_date ASC, s.name ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$fees = $stmt->fetchAll();

$stmt = $pdo->query('SELECT id, admission_no, name FROM students WHERE status = "active" ORDER BY name ASC');
$students = $stmt->fetchAll();

$stmt = $pdo->query('SELECT id, name, section FROM classes ORDER BY name ASC, section ASC');
$classes = $stmt->fetchAll();

?>
<div class="page-title">
    <h1><i class="fa-solid fa-money-bill"></i> Fees</h1>
</div>

<div class="grid">
    <div class="card">
        <h2><?= $editFee ? 'Edit Fee' : 'Add Fee' ?></h2>
        <form method="post">
            <input type="hidden" name="id" value="<?= e($editFee['id'] ?? 0) ?>">
            <div class="form-grid">
                <label>
                    Student
                    <select name="student_id" required>
                        <option value="">Select student</option>
                        <?php foreach ($students as $student): ?>
                            <option value="<?= e($student['id']) ?>" <?= (isset($editFee['student_id']) && (int) $editFee['student_id'] === (int) $student['id']) ? 'selected' : '' ?>><?= e($student['admission_no']) ?> - <?= e($student['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Fee Title
                    <input type="text" name="title" value="<?= e($editFee['title'] ?? '') ?>" required>
                </label>
                <label>
                    Amount
                    <input type="number" step="0.01" min="0" name="amount" value="<?= e($editFee['amount'] ?? '') ?>" required>
                </label>
                <label>
                    Due Date
                    <input type="date" name="due_date" value="<?= e($editFee['due_date'] ?? date('Y-m-d')) ?>" required>
                </label>
                <label>
                    Paid Amount
                    <input type="number" step="0.01" min="0" name="paid_amount" value="<?= e($editFee['paid_amount'] ?? 0) ?>">
                </label>
                <label>
                    Payment Date
                    <input type="date" name="payment_date" value="<?= e($editFee['payment_date'] ?? '') ?>">
                </label>
                <label>
                    Payment Method
                    <select name="payment_method">
                        <option value="">Not paid</option>
                        <option value="cash" <?= ($editFee['payment_method'] ?? '') === 'cash' ? 'selected' : '' ?>>Cash</option>
                        <option value="card" <?= ($editFee['payment_method'] ?? '') === 'card' ? 'selected' : '' ?>>Card</option>
                        <option value="bank" <?= ($editFee['payment_method'] ?? '') === 'bank' ? 'selected' : '' ?>>Bank</option>
                        <option value="online" <?= ($editFee['payment_method'] ?? '') === 'online' ? 'selected' : '' ?>>Online</option>
                        <option value="other" <?= ($editFee['payment_method'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                    </select>
                </label>
            </div>
            <button type="submit" style="margin-top: 16px;"><?= $editFee ? 'Update Fee' : 'Create Fee' ?></button>
            <?php if ($editFee): ?>
                <a class="button secondary" href="fees.php" style="margin-top: 16px;">Cancel</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="card">
        <h2><i class="fa-solid fa-layer-group"></i> Generate Fees for Class</h2>
        <p class="muted">Create one fee record for every active student in a class at once. Existing records with the same title and due date are skipped.</p>
        <form method="post">
            <input type="hidden" name="action" value="bulk_generate">
            <div class="form-grid">
                <label>
                    Class
                    <select name="class_id" required>
                        <option value="">Select class</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?= e($class['id']) ?>"><?= e($class['name']) ?> <?= e($class['section'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Fee Title
                    <input type="text" name="title" placeholder="e.g. Term 1 Fees" required>
                </label>
                <label>
                    Amount
                    <input type="number" step="0.01" min="0" name="amount" required>
                </label>
                <label>
                    Due Date
                    <input type="date" name="due_date" value="<?= e(date('Y-m-d')) ?>" required>
                </label>
            </div>
            <button type="submit" style="margin-top: 16px;">Generate Fees</button>
        </form>
    </div>

    <div class="card">
        <h2>Fee Records</h2>
        <form method="get" style="margin-bottom: 16px;">
            <label>
                Status
                <select name="status" onchange="this.form.submit()">
                    <option value="">All statuses</option>
                    <option value="unpaid" <?= $statusFilter === 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
                    <option value="paid" <?= $statusFilter === 'paid' ? 'selected' : '' ?>>Paid</option>
                    <option value="partial" <?= $statusFilter === 'partial' ? 'selected' : '' ?>>Partial</option>
                    <option value="overdue" <?= $statusFilter === 'overdue' ? 'selected' : '' ?>>Overdue</option>
                </select>
            </label>
        </form>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Student</th>
                    <th>Title</th>
                    <th>Amount</th>
                    <th>Paid</th>
                    <th>Due Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($fees): ?>
                    <?php foreach ($fees as $fee): ?>
                        <tr>
                            <td><?= e($fee['admission_no']) ?><br><span class="muted"><?= e($fee['student_name']) ?></span></td>
                            <td><?= e($fee['title']) ?></td>
                            <td><?= e(number_format($fee['amount'], 2)) ?></td>
                            <td><?= e(number_format($fee['paid_amount'], 2)) ?></td>
                            <td><?= e($fee['due_date']) ?></td>
                            <td><span class="badge"><?= e($fee['status']) ?></span></td>
                            <td>
                                <div class="actions">
                                    <a class="button secondary" href="fees.php?edit=<?= e($fee['id']) ?>">Edit</a>
                                    <form method="post" onsubmit="return confirm('Delete this fee record?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= e($fee['id']) ?>">
                                        <button type="submit" class="danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="muted">No fee records found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
