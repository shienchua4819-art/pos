<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$pageTitle = 'Reports';

$pdo = getDB();
$report = $_GET['report'] ?? 'daily';
$dateFrom = $_GET['from'] ?? date('Y-m-01');
$dateTo = $_GET['to'] ?? date('Y-m-d');

include __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-3"><i class="bi bi-graph-up"></i> Reports</h4>

<ul class="nav nav-tabs mb-3">
  <?php
  $tabs = [
      'daily' => 'Daily Sales',
      'monthly' => 'Monthly Sales',
      'profit' => 'Profit Report',
      'top_products' => 'Top Selling Products',
      'cashier_performance' => 'Cashier Performance',
  ];
  foreach ($tabs as $key => $label):
  ?>
    <li class="nav-item">
      <a class="nav-link <?= $report === $key ? 'active' : '' ?>"
         href="?report=<?= $key ?>&from=<?= e($dateFrom) ?>&to=<?= e($dateTo) ?>"><?= $label ?></a>
    </li>
  <?php endforeach; ?>
</ul>

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <form class="row g-2" method="get">
      <input type="hidden" name="report" value="<?= e($report) ?>">
      <div class="col-md-3">
        <label class="form-label small">From</label>
        <input type="date" class="form-control" name="from" value="<?= e($dateFrom) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label small">To</label>
        <input type="date" class="form-control" name="to" value="<?= e($dateTo) ?>">
      </div>
      <div class="col-md-3 d-flex align-items-end">
        <button class="btn btn-primary w-100"><i class="bi bi-filter"></i> Apply</button>
      </div>
    </form>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-body">
<?php

if ($report === 'daily'):
    $stmt = $pdo->prepare("SELECT DATE(created_at) AS d, COUNT(*) AS cnt, SUM(total) AS total
                            FROM transactions WHERE status='completed' AND DATE(created_at) BETWEEN ? AND ?
                            GROUP BY DATE(created_at) ORDER BY d DESC");
    $stmt->execute([$dateFrom, $dateTo]);
    $rows = $stmt->fetchAll();
    ?>
    <table class="table">
      <thead><tr><th>Date</th><th>Transactions</th><th class="text-end">Total Sales (RM)</th></tr></thead>
      <tbody>
        <?php if (!$rows): ?><tr><td colspan="3" class="text-muted text-center">No data</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): ?>
          <tr><td><?= e($r['d']) ?></td><td><?= (int)$r['cnt'] ?></td><td class="text-end"><?= money($r['total']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
<?php elseif ($report === 'monthly'):
    $stmt = $pdo->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') AS m, COUNT(*) AS cnt, SUM(total) AS total
                            FROM transactions WHERE status='completed' AND DATE(created_at) BETWEEN ? AND ?
                            GROUP BY m ORDER BY m DESC");
    $stmt->execute([$dateFrom, $dateTo]);
    $rows = $stmt->fetchAll();
    ?>
    <table class="table">
      <thead><tr><th>Month</th><th>Transactions</th><th class="text-end">Total Sales (RM)</th></tr></thead>
      <tbody>
        <?php if (!$rows): ?><tr><td colspan="3" class="text-muted text-center">No data</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): ?>
          <tr><td><?= e($r['m']) ?></td><td><?= (int)$r['cnt'] ?></td><td class="text-end"><?= money($r['total']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
<?php elseif ($report === 'profit'):
    $stmt = $pdo->prepare("SELECT ti.product_name, SUM(ti.qty) AS qty_sold,
                                   SUM(ti.total) AS revenue,
                                   SUM(ti.qty * p.cost_price) AS cost,
                                   SUM(ti.total) - SUM(ti.qty * p.cost_price) AS profit
                            FROM transaction_items ti
                            JOIN transactions t ON t.id = ti.transaction_id
                            JOIN products p ON p.id = ti.product_id
                            WHERE t.status='completed' AND DATE(t.created_at) BETWEEN ? AND ?
                            GROUP BY ti.product_id, ti.product_name ORDER BY profit DESC");
    $stmt->execute([$dateFrom, $dateTo]);
    $rows = $stmt->fetchAll();
    $totalProfit = array_sum(array_column($rows, 'profit'));
    ?>
    <table class="table">
      <thead><tr><th>Product</th><th>Qty Sold</th><th class="text-end">Revenue</th><th class="text-end">Cost</th><th class="text-end">Profit</th></tr></thead>
      <tbody>
        <?php if (!$rows): ?><tr><td colspan="5" class="text-muted text-center">No data</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= e($r['product_name']) ?></td>
            <td><?= (int)$r['qty_sold'] ?></td>
            <td class="text-end"><?= money($r['revenue']) ?></td>
            <td class="text-end"><?= money($r['cost']) ?></td>
            <td class="text-end fw-bold text-<?= $r['profit'] >= 0 ? 'success' : 'danger' ?>"><?= money($r['profit']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <?php if ($rows): ?>
      <tfoot><tr><th colspan="4" class="text-end">Total Profit</th><th class="text-end"><?= money($totalProfit) ?></th></tr></tfoot>
      <?php endif; ?>
    </table>
<?php elseif ($report === 'top_products'):
    $stmt = $pdo->prepare("SELECT ti.product_name, SUM(ti.qty) AS qty_sold, SUM(ti.total) AS revenue
                            FROM transaction_items ti JOIN transactions t ON t.id = ti.transaction_id
                            WHERE t.status='completed' AND DATE(t.created_at) BETWEEN ? AND ?
                            GROUP BY ti.product_id, ti.product_name ORDER BY qty_sold DESC LIMIT 20");
    $stmt->execute([$dateFrom, $dateTo]);
    $rows = $stmt->fetchAll();
    ?>
    <table class="table">
      <thead><tr><th>#</th><th>Product</th><th>Qty Sold</th><th class="text-end">Revenue (RM)</th></tr></thead>
      <tbody>
        <?php if (!$rows): ?><tr><td colspan="4" class="text-muted text-center">No data</td></tr><?php endif; ?>
        <?php foreach ($rows as $i => $r): ?>
          <tr><td><?= $i+1 ?></td><td><?= e($r['product_name']) ?></td><td><?= (int)$r['qty_sold'] ?></td><td class="text-end"><?= money($r['revenue']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
<?php elseif ($report === 'cashier_performance'):
    $stmt = $pdo->prepare("SELECT u.username, u.full_name, COUNT(t.id) AS trx_count, SUM(t.total) AS total_sales
                            FROM transactions t JOIN users u ON u.id = t.user_id
                            WHERE t.status='completed' AND DATE(t.created_at) BETWEEN ? AND ?
                            GROUP BY t.user_id, u.username, u.full_name ORDER BY total_sales DESC");
    $stmt->execute([$dateFrom, $dateTo]);
    $rows = $stmt->fetchAll();
    ?>
    <table class="table">
      <thead><tr><th>Cashier</th><th>Transactions</th><th class="text-end">Total Sales (RM)</th><th class="text-end">Avg. Sale</th></tr></thead>
      <tbody>
        <?php if (!$rows): ?><tr><td colspan="4" class="text-muted text-center">No data</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= e($r['full_name'] ?: $r['username']) ?></td>
            <td><?= (int)$r['trx_count'] ?></td>
            <td class="text-end"><?= money($r['total_sales']) ?></td>
            <td class="text-end"><?= money($r['trx_count'] ? $r['total_sales'] / $r['trx_count'] : 0) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
<?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
