<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminApi();
$admin = currentUser();
$pdo = getDB();

$action = $_POST['action'] ?? $_GET['action'] ?? 'list';

switch ($action) {

    case 'list': {
        $stmt = $pdo->query('SELECT id, username, full_name, role, status, created_at FROM users ORDER BY id DESC');
        jsonResponse(['success' => true, 'users' => $stmt->fetchAll()]);
    }

    case 'create': {
        $username = trim($_POST['username'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        // Spec: Only ADMIN creates accounts, and new accounts are Cashier role only.
        $role = 'cashier';

        if ($username === '' || $password === '') {
            jsonResponse(['success' => false, 'message' => 'Username and password are required.']);
        }
        if (strlen($password) < 6) {
            jsonResponse(['success' => false, 'message' => 'Password must be at least 6 characters.']);
        }

        $check = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
        $check->execute([$username]);
        if ((int)$check->fetchColumn() > 0) {
            jsonResponse(['success' => false, 'message' => 'Username already exists.']);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (username, password, full_name, role, status) VALUES (?, ?, ?, ?, "active")');
        $stmt->execute([$username, $hash, $fullName, $role]);

        logAudit($admin['id'], 'USER_CREATED', "Created cashier account '{$username}'");
        jsonResponse(['success' => true, 'message' => 'User created.']);
    }

    case 'update': {
        $id = (int)($_POST['id'] ?? 0);
        $fullName = trim($_POST['full_name'] ?? '');
        $status = $_POST['status'] ?? 'active';
        if (!in_array($status, ['active', 'inactive'], true)) {
            $status = 'active';
        }

        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $target = $stmt->fetch();
        if (!$target) {
            jsonResponse(['success' => false, 'message' => 'User not found.']);
        }
        if ($target['role'] === 'admin' && $status === 'inactive' && $target['id'] == $admin['id']) {
            jsonResponse(['success' => false, 'message' => 'You cannot deactivate your own admin account.']);
        }

        $upd = $pdo->prepare('UPDATE users SET full_name = ?, status = ? WHERE id = ?');
        $upd->execute([$fullName, $status, $id]);

        logAudit($admin['id'], 'USER_UPDATED', "Updated user #{$id} ({$target['username']}) status={$status}");
        jsonResponse(['success' => true, 'message' => 'User updated.']);
    }

    case 'reset_password': {
        $id = (int)($_POST['id'] ?? 0);
        $newPassword = (string)($_POST['new_password'] ?? '');
        if (strlen($newPassword) < 6) {
            jsonResponse(['success' => false, 'message' => 'Password must be at least 6 characters.']);
        }
        $stmt = $pdo->prepare('SELECT username FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $target = $stmt->fetch();
        if (!$target) {
            jsonResponse(['success' => false, 'message' => 'User not found.']);
        }
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $upd = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
        $upd->execute([$hash, $id]);

        logAudit($admin['id'], 'PASSWORD_RESET', "Reset password for user '{$target['username']}'");
        jsonResponse(['success' => true, 'message' => 'Password reset.']);
    }

    case 'delete': {
        $id = (int)($_POST['id'] ?? 0);
        if ($id == $admin['id']) {
            jsonResponse(['success' => false, 'message' => 'You cannot delete your own account.']);
        }
        $stmt = $pdo->prepare('SELECT username, role FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $target = $stmt->fetch();
        if (!$target) {
            jsonResponse(['success' => false, 'message' => 'User not found.']);
        }

        // If this user has transactions on record, disable instead of hard delete to preserve history.
        $chk = $pdo->prepare('SELECT COUNT(*) FROM transactions WHERE user_id = ?');
        $chk->execute([$id]);
        if ((int)$chk->fetchColumn() > 0) {
            $upd = $pdo->prepare('UPDATE users SET status = "inactive" WHERE id = ?');
            $upd->execute([$id]);
            logAudit($admin['id'], 'USER_DISABLED', "User '{$target['username']}' has transaction history; disabled instead of deleted");
            jsonResponse(['success' => true, 'message' => 'User has transaction history, so the account was disabled instead of deleted.']);
        }

        $del = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $del->execute([$id]);
        logAudit($admin['id'], 'USER_DELETED', "Deleted user '{$target['username']}'");
        jsonResponse(['success' => true, 'message' => 'User deleted.']);
    }

    default:
        jsonResponse(['success' => false, 'message' => 'Unknown action.'], 400);
}
