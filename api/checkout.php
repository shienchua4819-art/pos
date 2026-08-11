<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart.php';

requireLoginApi();

$user = currentUser();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
}

$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
    jsonResponse(['success' => false, 'message' => 'Cart is empty.']);
}

$validMethods = ['CASH', 'CREDIT_CARD', 'DEBIT_CARD', 'DUITNOW_QR', 'TNG_EWALLET', 'GRABPAY', 'BOOST'];
$paymentMethod = strtoupper(trim($_POST['payment_method'] ?? ''));
if (!in_array($paymentMethod, $validMethods, true)) {
    jsonResponse(['success' => false, 'message' => 'Invalid payment method.']);
}

$totals = calculateTotals();
$grandTotal = $totals['grand_total'];

$cashReceived = null;
$changeAmount = null;

if ($paymentMethod === 'CASH') {
    $cashReceived = (float)($_POST['cash_received'] ?? 0);
    if ($cashReceived < $grandTotal) {
        jsonResponse(['success' => false, 'message' => 'Insufficient cash received. Payment blocked.']);
    }
    $changeAmount = round($cashReceived - $grandTotal, 2);
}

$pdo = getDB();

try {
    $pdo->beginTransaction();

    $transactionNo = generateTransactionNo();
    $stmt = $pdo->prepare('INSERT INTO transactions
        (transaction_no, user_id, subtotal, discount, tax, total, payment_method, cash_received, change_amount, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "completed")');
    $stmt->execute([
        $transactionNo,
        $user['id'],
        $totals['subtotal'],
        $totals['discount'],
        $totals['tax'],
        $totals['grand_total'],
        $paymentMethod,
        $cashReceived,
        $changeAmount,
    ]);
    $transactionId = (int)$pdo->lastInsertId();

    $itemStmt = $pdo->prepare('INSERT INTO transaction_items
        (transaction_id, product_id, product_name, qty, price, discount, total)
        VALUES (?, ?, ?, ?, ?, ?, ?)');

    foreach ($cart as $item) {
        $lineTotal = round(($item['price'] * $item['qty']) - $item['item_discount'], 2);
        $itemStmt->execute([
            $transactionId,
            $item['product_id'],
            $item['name'],
            $item['qty'],
            $item['price'],
            $item['item_discount'],
            $lineTotal,
        ]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    jsonResponse(['success' => false, 'message' => 'Transaction failed: ' . $e->getMessage()], 500);
}

logAudit($user['id'], 'SALE_COMPLETED', "Transaction {$transactionNo} totalling RM " . money($grandTotal) . " via {$paymentMethod}");

// Cash drawer auto-open logic (section 2.4 / 3.12)
$drawerResult = ['triggered' => false];
if ($paymentMethod === 'CASH' && getSetting('cash_drawer_auto_open', '1') === '1') {
    $drawerResult = openCashDrawer($user['id'], $transactionId, 'AUTO');
    $drawerResult['triggered'] = true;
}

clearCart();

jsonResponse([
    'success'         => true,
    'message'         => 'Payment completed successfully.',
    'transaction_id'  => $transactionId,
    'transaction_no'  => $transactionNo,
    'change_amount'   => $changeAmount,
    'drawer'          => $drawerResult,
    'cart'            => cartView(),
]);
