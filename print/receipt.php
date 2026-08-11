<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin(); // any logged-in user (cashier/admin) may view/reprint a receipt

$id = (int)($_GET['id'] ?? 0);
$pdo = getDB();

$stmt = $pdo->prepare('SELECT t.*, u.full_name, u.username FROM transactions t JOIN users u ON u.id = t.user_id WHERE t.id = ?');
$stmt->execute([$id]);
$trx = $stmt->fetch();

if (!$trx) {
    http_response_code(404);
    die('Transaction not found.');
}

// Cashiers may only view their own receipts; admins may view all.
if (!isAdmin() && $trx['user_id'] != currentUser()['id']) {
    http_response_code(403);
    die('Access denied.');
}

$itemsStmt = $pdo->prepare('SELECT * FROM transaction_items WHERE transaction_id = ?');
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();

$storeName = getSetting('store_name', 'My Supermarket');
$footer = getSetting('receipt_footer', 'Thank you!');

$autoPrint = isset($_GET['print']);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Receipt <?= e($trx['transaction_no']) ?></title>
<style>
  body { font-family: 'Courier New', monospace; font-size: 13px; width: 300px; margin: 10px auto; color:#000; }
  .center { text-align: center; }
  .line { border-top: 1px dashed #000; margin: 6px 0; }
  table { width: 100%; border-collapse: collapse; }
  td { padding: 1px 0; vertical-align: top; }
  .right { text-align: right; }
  .totals td { font-weight: normal; }
  .grand { font-weight: bold; font-size: 15px; }
  @media print {
    .no-print { display: none; }
  }
</style>
</head>
<body>
  <div class="center">
    <strong><?= e($storeName) ?></strong><br>
    Transaction: <?= e($trx['transaction_no']) ?><br>
    <?= e(date('d/m/Y H:i:s', strtotime($trx['created_at']))) ?><br>
    Cashier: <?= e($trx['full_name'] ?: $trx['username']) ?>
  </div>
  <div class="line"></div>
  <table>
    <?php foreach ($items as $it): ?>
      <tr>
        <td colspan="2"><?= e($it['product_name']) ?></td>
      </tr>
      <tr>
        <td><?= (int)$it['qty'] ?> x <?= money($it['price']) ?><?= $it['discount'] > 0 ? ' (disc ' . money($it['discount']) . ')' : '' ?></td>
        <td class="right"><?= money($it['total']) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
  <div class="line"></div>
  <table class="totals">
    <tr><td>Subtotal</td><td class="right"><?= money($trx['subtotal']) ?></td></tr>
    <tr><td>Discount</td><td class="right"><?= money($trx['discount']) ?></td></tr>
    <tr><td>Tax</td><td class="right"><?= money($trx['tax']) ?></td></tr>
    <tr class="grand"><td>TOTAL</td><td class="right">RM <?= money($trx['total']) ?></td></tr>
  </table>
  <div class="line"></div>
  <table>
    <tr><td>Payment</td><td class="right"><?= e($trx['payment_method']) ?></td></tr>
    <?php if ($trx['payment_method'] === 'CASH'): ?>
      <tr><td>Cash Received</td><td class="right"><?= money($trx['cash_received']) ?></td></tr>
      <tr><td>Change</td><td class="right"><?= money($trx['change_amount']) ?></td></tr>
    <?php endif; ?>
  </table>
  <div class="line"></div>
  <div class="center"><?= e($footer) ?></div>

  <?php if (!$autoPrint): ?>
    <div class="no-print center" style="margin-top:10px;">
      <button onclick="window.print()">Print</button>
    </div>
  <?php endif; ?>

<?php if ($autoPrint): ?>
<script>window.onload = () => { window.print(); };</script>
<?php endif; ?>
</body>
</html>
