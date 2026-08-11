<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$pageTitle = 'Cash Drawer Control';

$pdo = getDB();
$logs = $pdo->query("SELECT d.*, u.username FROM cash_drawer_logs d JOIN users u ON u.id = d.user_id
                      ORDER BY d.id DESC LIMIT 100")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-3"><i class="bi bi-cash-coin"></i> Cash Drawer Control</h4>

<div class="card shadow-sm mb-3">
  <div class="card-body d-flex justify-content-between align-items-center">
    <div>
      <div class="fw-semibold">Manual Drawer Open</div>
      <small class="text-muted">Admin-only manual trigger. All opens are logged and subject to a cooldown.</small>
    </div>
    <button class="btn btn-warning" id="btnOpenDrawer"><i class="bi bi-unlock"></i> Open Drawer Now</button>
  </div>
</div>
<div id="drawerMsg" class="mb-3"></div>

<div class="card shadow-sm">
  <div class="card-header">Drawer Activity Log</div>
  <div class="card-body p-0">
    <table class="table mb-0">
      <thead class="table-light"><tr><th>Time</th><th>User</th><th>Action</th><th>Method</th><th>Transaction</th></tr></thead>
      <tbody>
        <?php if (!$logs): ?><tr><td colspan="5" class="text-muted text-center py-4">No drawer activity yet.</td></tr><?php endif; ?>
        <?php foreach ($logs as $l): ?>
          <tr>
            <td><?= e($l['created_at']) ?></td>
            <td><?= e($l['username']) ?></td>
            <td><?= e($l['action_type']) ?></td>
            <td><span class="badge bg-<?= $l['method'] === 'MANUAL' ? 'warning' : 'secondary' ?>"><?= e($l['method']) ?></span></td>
            <td><?= $l['transaction_id'] ? '#' . (int)$l['transaction_id'] : '-' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
document.getElementById('btnOpenDrawer').addEventListener('click', () => {
  fetch(<?= json_encode(APP_URL) ?> + 'api/drawer.php', {method:'POST'})
    .then(r=>r.json())
    .then(res => {
      const box = document.getElementById('drawerMsg');
      box.innerHTML = `<div class="alert alert-${res.success ? 'success' : 'danger'} py-2">${res.message}</div>`;
      if (res.success) setTimeout(() => location.reload(), 1000);
    });
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
