<?php
require_once __DIR__ . '/includes/auth.php';
logoutUser('User logged out');
header('Location: login.php');
exit;
