<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminApi();
$admin = currentUser();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
}

$allowedKeys = [
    'store_name', 'tax_rate', 'receipt_footer',
    'cash_drawer_auto_open', 'cash_drawer_manual_allowed', 'drawer_cooldown_seconds',
    'cashier_discount_limit_percent', 'printer_name',
];

foreach ($allowedKeys as $key) {
    if (isset($_POST[$key])) {
        updateSetting($key, trim((string)$_POST[$key]));
    }
}
// Checkboxes: if not present in POST, treat as "0" (unchecked)
foreach (['cash_drawer_auto_open', 'cash_drawer_manual_allowed'] as $boolKey) {
    updateSetting($boolKey, isset($_POST[$boolKey]) ? '1' : '0');
}

logAudit($admin['id'], 'SETTINGS_UPDATED', 'System settings updated');
jsonResponse(['success' => true, 'message' => 'Settings saved.']);
