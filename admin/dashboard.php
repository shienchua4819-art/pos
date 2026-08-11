<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pageTitle = 'Dashboard';
$pdo = getDB();

$today = date('Y-m-d');
$monthStart = date('Y-m-01');

$todaySales = $pdo->prepare("SELECT COALESCE(SUM(total),0) AS total, COUNT(*) AS cnt FROM transactions WHERE DATE(created_at) = ? AND status='completed'");
$todaySales->execute([$today]);
$todayRow = $todaySales->fetch();

$monthSales = $pdo->prepare("SELECT COALESCE(SUM(total),0) AS total, COUNT(*) AS cnt FROM transactions WHERE created_at >= ? AND status='completed'");
$monthSales->execute([$monthStart]);
$monthRow = $monthSales->fetch();

$productCount = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='active'")->fetchColumn();
$userCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status='active'")->fetchColumn();

$topProducts = $pdo->query("SELECT ti.product_name, SUM(ti.qty) AS qty_sold, SUM(ti.total) AS revenue
                             FROM transaction_items ti JOIN transactions t ON t.id = ti.transaction_id
                             WHERE t.status='completed'
                             GROUP BY ti.product_id, ti.product_name ORDER BY qty_sold DESC LIMIT 5")->fetchAll();

$recentTrx = $pdo->query("SELECT t.*, u.username FROM transactions t JOIN users u ON u.id=t.user_id
                           ORDER BY t.id DESC LIMIT 8")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-3"><i class="bi bi-speedometer2"></i> Admin Dashboard</h4>

<div class="row g-3 mb-3">
  <div class="col-md-3">
    <div class="card shadow-sm border-0">
      <div class="card-body">
        <div class="text-muted small">Today's Sales</div>
        <div class="fs-4 fw-bold">RM <?= money($todayRow['total']) ?></div>
        <div class="small text-muted"><?= (int)$todayRow['cnt'] ?> transactions</div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card shadow-sm border-0">
      <div class="card-body">
        <div class="text-muted small">This Month</div>
        <div class="fs-4 fw-bold">RM <?= money($monthRow['total']) ?></div>
        <div class="small text-muted"><?= (int)$monthRow['cnt'] ?> transactions</div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card shadow-sm border-0">
      <div class="card-body">
        <div class="text-muted small">Active Products</div>
        <div class="fs-4 fw-bold"><?= $productCount ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card shadow-sm border-0">
      <div class="card-body">
        <div class="text-muted small">Active Users</div>
        <div class="fs-4 fw-bold"><?= $userCount ?></div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-md-6">
    <div class="card shadow-sm">
      <div class="card-header">Top Selling Products</div>
      <ul class="list-group list-group-flush">
        <?php if (!$topProducts): ?>
          <li class="list-group-item text-muted">No sales yet.</li>
        <?php endif; ?>
        <?php foreach ($topProducts as $p): ?>
          <li class="list-group-item d-flex justify-content-between">
            <span><?= e($p['product_name']) ?></span>
            <span><?= (int)$p['qty_sold'] ?> sold &middot; RM <?= money($p['revenue']) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card shadow-sm">
      <div class="card-header">Recent Transactions</div>
      <ul class="list-group list-group-flush">
        <?php if (!$recentTrx): ?>
          <li class="list-group-item text-muted">No transactions yet.</li>
        <?php endif; ?>
        <?php foreach ($recentTrx as $t): ?>
          <li class="list-group-item d-flex justify-content-between">
            <span><?= e($t['transaction_no']) ?> <span class="text-muted small">(<?= e($t['username']) ?>)</span></span>
            <span>RM <?= money($t['total']) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
