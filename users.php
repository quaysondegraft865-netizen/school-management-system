<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'super_admin']);
require_once __DIR__ . '/includes/header.php';

$message = '';
$error = '';
$editUser = null;
$roles = [
    'super_admin' => 'Super Admin',
    'admin' => 'Admin',
    'teacher' => 'Teacher',
    'accountant' => 'Accountant',
    'parent' => 'Parent',
];
$roleKeys = array_keys($roles);

function handle_user_passport_upload(array $file, ?int $userId): array
{
    $targetDir = __DIR__ . '/uploads/';
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    $tmp = $file['tmp_name'] ?? '';
    if (!is_uploaded_file($tmp)) {
        return ['error' => 'Upload failed.', 'filename' => null];
    }

    if (@getimagesize($tmp) === false) {
        return ['error' => 'The file is not a valid image.', 'filename' => null];
    }

    $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) {
        return ['error' => 'Allowed image types: jpg, jpeg, png, webp, gif.', 'filename' => null];
    }

    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        return ['error' => 'Image must be 2MB or smaller.', 'filename' => null];
    }

    $base = $userId > 0 ? $userId : time();
    $filename = 'user_' . $base . '_' . time() . '.' . $ext;

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    if (!move_uploaded_file($tmp, $targetDir . $filename)) {
        return ['error' => 'Could not save the image.', 'filename' => null];
    }

    return ['error' => null, 'filename' => $filename];
}

if (is_post()) {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id !== $_SESSION['user_id']) {
            $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $message = 'User deleted.';
        } else {
            $error = 'You cannot delete your own account.';
        }
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $username = trim((string) ($_POST['username'] ?? ''));
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $role = (string) ($_POST['role'] ?? 'admin');
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $fullName === '' || !in_array($role, $roleKeys, true)) {
            $error = 'Username, full name, and valid role are required.';
        } elseif ($id === 0 && strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif (!empty($password) && strlen($password) < 6) {
            $error = 'New password must be at least 6 characters.';
        } else {
            if ($id > 0) {
                $stmt = $pdo->prepare('SELECT id, passport_picture FROM users WHERE id = :id');
                $stmt->execute(['id' => $id]);
                $existing = $stmt->fetch();
                $oldPicture = $existing ? ($existing['passport_picture'] ?? null) : null;

                $stmt = $pdo->prepare('SELECT id FROM users WHERE username = :username AND id != :id');
                $stmt->execute(['username' => $username, 'id' => $id]);
                if ($stmt->fetch()) {
                    $error = 'Username already exists.';
                } elseif ($password === '') {
                    $passportPicture = $oldPicture;
                    if (!empty($_FILES['passport_picture']['tmp_name'])) {
                        $upload = handle_user_passport_upload($_FILES['passport_picture'], $id);
                        if ($upload['error']) {
                            $error = $upload['error'];
                        } else {
                            if (!empty($oldPicture)) {
                                @unlink(__DIR__ . '/uploads/' . $oldPicture);
                            }
                            $passportPicture = $upload['filename'];
                        }
                    }
                    if (!$error) {
                        $stmt = $pdo->prepare('UPDATE users SET username = :username, full_name = :full_name, role = :role, passport_picture = :passport_picture WHERE id = :id');
                        $stmt->execute([
                            'username' => $username,
                            'full_name' => $fullName,
                            'role' => $role,
                            'passport_picture' => $passportPicture,
                            'id' => $id,
                        ]);
                        $message = 'User updated.';
                    }
                } else {
                    $passportPicture = $oldPicture;
                    if (!empty($_FILES['passport_picture']['tmp_name'])) {
                        $upload = handle_user_passport_upload($_FILES['passport_picture'], $id);
                        if ($upload['error']) {
                            $error = $upload['error'];
                        } else {
                            if (!empty($oldPicture)) {
                                @unlink(__DIR__ . '/uploads/' . $oldPicture);
                            }
                            $passportPicture = $upload['filename'];
                        }
                    }
                    if (!$error) {
                        $stmt = $pdo->prepare('UPDATE users SET username = :username, full_name = :full_name, role = :role, password_hash = :password_hash, passport_picture = :passport_picture WHERE id = :id');
                        $stmt->execute([
                            'username' => $username,
                            'full_name' => $fullName,
                            'role' => $role,
                            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                            'passport_picture' => $passportPicture,
                            'id' => $id,
                        ]);
                        $message = 'User updated.';
                    }
                }
            } else {
                $stmt = $pdo->prepare('SELECT id FROM users WHERE username = :username');
                $stmt->execute(['username' => $username]);
                if ($stmt->fetch()) {
                    $error = 'Username already exists.';
                } else {
                    $passportPicture = null;
                    if (!empty($_FILES['passport_picture']['tmp_name'])) {
                        $upload = handle_user_passport_upload($_FILES['passport_picture'], null);
                        if ($upload['error']) {
                            $error = $upload['error'];
                        } else {
                            $passportPicture = $upload['filename'];
                        }
                    }
                    if (!$error) {
                        $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, full_name, role, passport_picture) VALUES (:username, :password_hash, :full_name, :role, :passport_picture)');
                        $stmt->execute([
                            'username' => $username,
                            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                            'full_name' => $fullName,
                            'role' => $role,
                            'passport_picture' => $passportPicture,
                        ]);
                        $message = 'User created.';
                    }
                }
            }
        }
    }

    if ($message !== '') {
        flash('success', $message);
        redirect('users.php');
    }
}

$id = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editUser = null;
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $editUser = $stmt->fetch() ?: null;
}

$stmt = $pdo->query('SELECT * FROM users ORDER BY created_at DESC');
$users = $stmt->fetchAll();

?>
<div class="page-title">
    <h1><i class="fa-solid fa-users"></i> Users</h1>
</div>

<div class="grid">
    <div class="card">
        <h2><?= $editUser ? 'Edit User' : 'Add User' ?></h2>
        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= e($editUser['id'] ?? 0) ?>">
            <div class="form-grid">
                <label>
                    Username
                    <input type="text" name="username" value="<?= e($editUser['username'] ?? '') ?>" required>
                </label>
                <label>
                    Full Name
                    <input type="text" name="full_name" value="<?= e($editUser['full_name'] ?? '') ?>" required>
                </label>
                <label>
                    Role
                    <select name="role" required>
                        <?php foreach ($roles as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= ($editUser['role'] ?? 'admin') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    New Password <?= $editUser ? '(leave blank to keep)' : '' ?>
                    <input type="password" name="password" <?= !$editUser ? 'required' : '' ?>>
                </label>
                <?php if ($editUser): ?>
                <label style="grid-column: 1 / -1;">
                    Profile Picture
                    <?php if (!empty($editUser['passport_picture'])): ?>
                        <img src="uploads/<?= e($editUser['passport_picture']) ?>" alt="Profile" style="display: block; width: 80px; height: 80px; object-fit: cover; border-radius: 50%; border: 2px solid #2563eb; margin-bottom: 8px;">
                    <?php endif; ?>
                    <input type="file" name="passport_picture" accept="image/*">
                    <small class="muted">JPG, PNG, WEBP or GIF, max 2MB. Leave empty to keep current picture.</small>
                </label>
                <?php endif; ?>
            </div>
            <button type="submit" style="margin-top: 16px;"><?= $editUser ? 'Update User' : 'Create User' ?></button>
            <?php if ($editUser): ?>
                <a class="button secondary" href="users.php" style="margin-top: 16px;">Cancel</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="card">
        <h2>User List</h2>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Photo</th>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Role</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td>
                            <?php if (!empty($user['passport_picture'])): ?>
                                <img src="uploads/<?= e($user['passport_picture']) ?>" alt="Profile" style="width: 36px; height: 36px; border-radius: 50%; object-fit: cover; border: 2px solid #2563eb;">
                            <?php else: ?>
                                <div style="width: 36px; height: 36px; border-radius: 50%; background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-size: 12px; color: #64748b; font-weight: 600;"><?= e(strtoupper(substr($user['full_name'], 0, 1))) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= e($user['username']) ?></strong></td>
                        <td><?= e($user['full_name']) ?></td>
                        <td><span class="badge"><?= e($user['role']) ?></span></td>
                        <td><?= e($user['created_at']) ?></td>
                        <td>
                            <div class="actions">
                                <a class="button secondary" href="users.php?edit=<?= e($user['id']) ?>">Edit</a>
                                <?php if ((int) $user['id'] !== $_SESSION['user_id']): ?>
                                    <form method="post" onsubmit="return confirm('Delete this user?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= e($user['id']) ?>">
                                        <button type="submit" class="danger">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
