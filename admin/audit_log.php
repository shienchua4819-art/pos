<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$pageTitle = 'Audit Log';

$pdo = getDB();
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;
$offset = ($page - 1) * $perPage;

$total = (int)$pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
$stmt = $pdo->prepare("SELECT a.*, u.username FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id
                        ORDER BY a.id DESC LIMIT :lim OFFSET :off");
$stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll();
$totalPages = max(1, (int)ceil($total / $perPage));

include __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-3"><i class="bi bi-journal-text"></i> Audit Log</h4>

<div class="card shadow-sm">
  <div class="card-body p-0">
    <table class="table mb-0">
      <thead class="table-light">
        <tr><th>Time</th><th>User</th><th>Action</th><th>Description</th></tr>
      </thead>
      <tbody>
        <?php if (!$logs): ?><tr><td colspan="4" class="text-muted text-center py-4">No log entries.</td></tr><?php endif; ?>
        <?php foreach ($logs as $log): ?>
          <tr>
            <td class="text-nowrap"><?= e($log['created_at']) ?></td>
            <td><?= e($log['username'] ?? 'system') ?></td>
            <td><span class="badge bg-secondary"><?= e($log['action']) ?></span></td>
            <td><?= e($log['description'] ?? '') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($totalPages > 1): ?>
<nav class="mt-3">
  <ul class="pagination justify-content-center">
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
      <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a></li>
    <?php endfor; ?>
  </ul>
</nav>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
