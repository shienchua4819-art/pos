<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$pageTitle = 'Transaction History';

$pdo = getDB();
$dateFrom = $_GET['from'] ?? date('Y-m-01');
$dateTo = $_GET['to'] ?? date('Y-m-d');
$cashierFilter = $_GET['cashier_id'] ?? '';

$sql = "SELECT t.*, u.username, u.full_name FROM transactions t JOIN users u ON u.id = t.user_id
        WHERE DATE(t.created_at) BETWEEN ? AND ?";
$params = [$dateFrom, $dateTo];
if ($cashierFilter !== '') {
    $sql .= ' AND t.user_id = ?';
    $params[] = $cashierFilter;
}
$sql .= ' ORDER BY t.id DESC LIMIT 300';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

$cashiers = $pdo->query("SELECT id, username, full_name FROM users ORDER BY username")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-3"><i class="bi bi-receipt"></i> Transaction History</h4>

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <form class="row g-2" method="get">
      <div class="col-md-3">
        <label class="form-label small">From</label>
        <input type="date" class="form-control" name="from" value="<?= e($dateFrom) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label small">To</label>
        <input type="date" class="form-control" name="to" value="<?= e($dateTo) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label small">Cashier</label>
        <select class="form-select" name="cashier_id">
          <option value="">All</option>
          <?php foreach ($cashiers as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $cashierFilter == $c['id'] ? 'selected' : '' ?>><?= e($c['full_name'] ?: $c['username']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3 d-flex align-items-end">
        <button class="btn btn-primary w-100"><i class="bi bi-filter"></i> Filter</button>
      </div>
    </form>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-body p-0">
    <table class="table mb-0 align-middle">
      <thead class="table-light">
        <tr><th>Transaction #</th><th>Date/Time</th><th>Cashier</th><th>Payment</th><th class="text-end">Total</th><th>Status</th><th class="text-end">Actions</th></tr>
      </thead>
      <tbody>
        <?php if (!$transactions): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">No transactions found for this range.</td></tr>
        <?php endif; ?>
        <?php foreach ($transactions as $t): ?>
          <tr>
            <td><?= e($t['transaction_no']) ?></td>
            <td><?= e($t['created_at']) ?></td>
            <td><?= e($t['full_name'] ?: $t['username']) ?></td>
            <td><span class="badge bg-secondary"><?= e($t['payment_method']) ?></span></td>
            <td class="text-end">RM <?= money($t['total']) ?></td>
            <td><span class="badge bg-<?= $t['status'] === 'completed' ? 'success' : 'danger' ?>"><?= e($t['status']) ?></span></td>
            <td class="text-end">
              <a href="<?= APP_URL ?>print/receipt.php?id=<?= $t['id'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-receipt"></i> Receipt
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
