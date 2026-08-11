<?php
require_once __DIR__ . '/includes/auth.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}
header('Location: ' . (isAdmin() ? 'admin/dashboard.php' : 'cashier/pos.php'));
exit;
