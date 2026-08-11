<?php
/** Expects $pageTitle to be set before include. */
$user = currentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? e($pageTitle) . ' - ' : '' ?><?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="<?= APP_URL ?>assets/css/style.css">
</head>
<body>
<?php if ($user): ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark px-3">
  <a class="navbar-brand fw-bold" href="<?= APP_URL ?><?= $user['role'] === 'admin' ? 'admin/dashboard.php' : 'cashier/pos.php' ?>">
    <i class="bi bi-shop"></i> <?= APP_NAME ?>
  </a>
  <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
    <span class="navbar-toggler-icon"></span>
  </button>
  <div class="collapse navbar-collapse" id="navMain">
    <ul class="navbar-nav me-auto">
      <?php if ($user['role'] === 'admin'): ?>
        <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>admin/dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>admin/users.php"><i class="bi bi-people"></i> Users</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>admin/products.php"><i class="bi bi-box-seam"></i> Products</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>admin/transactions.php"><i class="bi bi-receipt"></i> Transactions</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>admin/reports.php"><i class="bi bi-graph-up"></i> Reports</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>admin/cash_drawer.php"><i class="bi bi-cash-coin"></i> Cash Drawer</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>admin/audit_log.php"><i class="bi bi-journal-text"></i> Audit Log</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>admin/settings.php"><i class="bi bi-gear"></i> Settings</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>cashier/pos.php"><i class="bi bi-cart"></i> POS</a></li>
      <?php else: ?>
        <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>cashier/pos.php"><i class="bi bi-cart"></i> POS Dashboard</a></li>
      <?php endif; ?>
    </ul>
    <span class="navbar-text text-light me-3">
      <i class="bi bi-person-circle"></i> <?= e($user['full_name'] ?: $user['username']) ?>
      <span class="badge bg-secondary text-uppercase"><?= e($user['role']) ?></span>
    </span>
    <a href="<?= APP_URL ?>logout.php" class="btn btn-outline-light btn-sm"><i class="bi bi-box-arrow-right"></i> Logout</a>
  </div>
</nav>
<?php endif; ?>
<main class="container-fluid py-3">
