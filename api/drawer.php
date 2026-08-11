<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLoginApi();
$user = currentUser();

// Manual open is Admin-only per spec (section 2.4 / 6 permission table).
// A cashier attempting this must supply admin credentials for approval.
$manualAllowed = getSetting('cash_drawer_manual_allowed', '1') === '1';
if (!$manualAllowed) {
    jsonResponse(['success' => false, 'message' => 'Manual cash drawer opening is disabled by system settings.']);
}

if (isAdmin()) {
    $result = openCashDrawer($user['id'], null, 'MANUAL');
    jsonResponse($result);
}

// Cashier path: require admin approval
$adminUser = trim($_POST['admin_username'] ?? '');
$adminPass = (string)($_POST['admin_password'] ?? '');
if ($adminUser === '' || $adminPass === '') {
    jsonResponse(['success' => false, 'message' => 'Manual drawer open requires admin approval.', 'pending_approval' => true]);
}
if (!verifyAdminCredentials($adminUser, $adminPass)) {
    logAudit($user['id'], 'DRAWER_MANUAL_DENIED', 'Invalid admin credentials for manual drawer open');
    jsonResponse(['success' => false, 'message' => 'Invalid admin credentials.']);
}

$result = openCashDrawer($user['id'], null, 'MANUAL');
jsonResponse($result);
