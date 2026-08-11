<?php
require_once __DIR__ . '/functions.php';

/**
 * Cart is stored in $_SESSION['cart'] keyed by product_id:
 *   [ 'product_id'=>int, 'barcode'=>string, 'name'=>string,
 *     'price'=>float, 'qty'=>int, 'item_discount'=>float ]  (item_discount = amount off the *line total*)
 *
 * Overall discount stored separately in $_SESSION['cart_overall_discount']:
 *   ['type' => 'percent'|'amount', 'value' => float]
 *
 * Pending item-removal request (needs admin approval) in $_SESSION['pending_removal'].
 */

function &cart(): array
{
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    return $_SESSION['cart'];
}

function overallDiscount(): array
{
    return $_SESSION['cart_overall_discount'] ?? ['type' => 'amount', 'value' => 0.0];
}

function findProductByCode(string $code): ?array
{
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM products WHERE (barcode = ? OR sku = ?) AND status = 'active' LIMIT 1");
    $stmt->execute([$code, $code]);
    $p = $stmt->fetch();
    return $p ?: null;
}

function addToCartByCode(string $code): array
{
    $product = findProductByCode($code);
    if (!$product) {
        return ['success' => false, 'message' => 'Product not found or inactive.'];
    }
    return addToCartById((int)$product['id']);
}

function addToCartById(int $productId): array
{
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND status = 'active' LIMIT 1");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
    if (!$product) {
        return ['success' => false, 'message' => 'Product not found or inactive.'];
    }

    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    if (isset($_SESSION['cart'][$productId])) {
        $_SESSION['cart'][$productId]['qty'] += 1;
    } else {
        $_SESSION['cart'][$productId] = [
            'product_id'    => (int)$product['id'],
            'barcode'       => $product['barcode'],
            'name'          => $product['product_name'],
            'price'         => (float)$product['selling_price'],
            'qty'           => 1,
            'item_discount' => 0.0,
        ];
    }
    return ['success' => true, 'message' => 'Item added'];
}

function changeQty(int $productId, int $delta): array
{
    if (!isset($_SESSION['cart'][$productId])) {
        return ['success' => false, 'message' => 'Item not in cart.'];
    }
    $_SESSION['cart'][$productId]['qty'] += $delta;
    if ($_SESSION['cart'][$productId]['qty'] <= 0) {
        // Decreasing to zero/below is treated the same as a removal request.
        return requestRemoveItem($productId);
    }
    return ['success' => true, 'message' => 'Quantity updated'];
}

/**
 * Cashiers cannot directly delete an item (spec rule 3.4).
 * This flags the item as pending removal; UI must then prompt for admin approval
 * and call confirmRemoveItem().
 */
function requestRemoveItem(int $productId): array
{
    if (!isset($_SESSION['cart'][$productId])) {
        return ['success' => false, 'message' => 'Item not in cart.'];
    }
    if (isAdmin()) {
        // Admins can remove immediately without a second approval step.
        unset($_SESSION['cart'][$productId]);
        return ['success' => true, 'message' => 'Item removed', 'removed' => true];
    }
    $_SESSION['pending_removal'] = $productId;
    return ['success' => true, 'message' => 'Admin approval required', 'pending_approval' => true, 'product_id' => $productId];
}

function confirmRemoveItem(int $productId, string $adminUsername, string $adminPassword): array
{
    if (!isset($_SESSION['cart'][$productId])) {
        return ['success' => false, 'message' => 'Item not in cart.'];
    }
    if (!verifyAdminCredentials($adminUsername, $adminPassword)) {
        logAudit(currentUser()['id'] ?? null, 'VOID_ITEM_DENIED', 'Invalid admin credentials for item removal approval');
        return ['success' => false, 'message' => 'Invalid admin credentials.'];
    }
    $item = $_SESSION['cart'][$productId];
    unset($_SESSION['cart'][$productId]);
    unset($_SESSION['pending_removal']);
    logAudit(currentUser()['id'] ?? null, 'VOID_ITEM', "Removed '{$item['name']}' (qty {$item['qty']}) - approved by {$adminUsername}");
    return ['success' => true, 'message' => 'Item removed'];
}

function clearCart(): void
{
    $_SESSION['cart'] = [];
    $_SESSION['cart_overall_discount'] = ['type' => 'amount', 'value' => 0.0];
    unset($_SESSION['pending_removal']);
}

function applyItemDiscount(int $productId, string $type, float $value): array
{
    if (!isset($_SESSION['cart'][$productId])) {
        return ['success' => false, 'message' => 'Item not in cart.'];
    }
    $item = $_SESSION['cart'][$productId];
    $lineTotal = $item['price'] * $item['qty'];

    $discountLimitCheck = checkDiscountAllowed($type === 'percent' ? $value : ($lineTotal > 0 ? ($value / $lineTotal) * 100 : 0));
    if (!$discountLimitCheck['allowed']) {
        return ['success' => false, 'message' => $discountLimitCheck['message']];
    }

    $discountAmount = $type === 'percent' ? ($lineTotal * ($value / 100)) : $value;
    $discountAmount = max(0, min($discountAmount, $lineTotal));
    $_SESSION['cart'][$productId]['item_discount'] = $discountAmount;
    return ['success' => true, 'message' => 'Discount applied'];
}

function applyOverallDiscount(string $type, float $value): array
{
    $check = checkDiscountAllowed($type === 'percent' ? $value : 0);
    if ($type === 'percent' && !$check['allowed']) {
        return ['success' => false, 'message' => $check['message']];
    }
    $_SESSION['cart_overall_discount'] = ['type' => $type, 'value' => max(0, $value)];
    return ['success' => true, 'message' => 'Overall discount applied'];
}

/**
 * Cashiers have a configurable discount % limit (setting: cashier_discount_limit_percent).
 * Admins are unrestricted.
 */
function checkDiscountAllowed(float $percent): array
{
    if (isAdmin()) {
        return ['allowed' => true, 'message' => ''];
    }
    $limit = (float)getSetting('cashier_discount_limit_percent', 10);
    if ($percent > $limit) {
        return ['allowed' => false, 'message' => "Cashiers may only apply up to {$limit}% discount. Admin approval required for more."];
    }
    return ['allowed' => true, 'message' => ''];
}

/** Compute subtotal, discount, tax, grand total for the current cart. */
function calculateTotals(): array
{
    $cart = $_SESSION['cart'] ?? [];
    $subtotal = 0.0;
    $itemDiscountTotal = 0.0;

    foreach ($cart as $item) {
        $lineTotal = $item['price'] * $item['qty'];
        $subtotal += $lineTotal;
        $itemDiscountTotal += $item['item_discount'];
    }

    $overall = overallDiscount();
    $afterItemDiscount = $subtotal - $itemDiscountTotal;
    $overallDiscountAmount = $overall['type'] === 'percent'
        ? $afterItemDiscount * ((float)$overall['value'] / 100)
        : (float)$overall['value'];
    $overallDiscountAmount = max(0, min($overallDiscountAmount, $afterItemDiscount));

    $totalDiscount = $itemDiscountTotal + $overallDiscountAmount;
    $taxableAmount = max(0, $subtotal - $totalDiscount);

    $taxRate = (float)getSetting('tax_rate', 0);
    $tax = $taxableAmount * ($taxRate / 100);
    $grandTotal = $taxableAmount + $tax;

    return [
        'subtotal'          => round($subtotal, 2),
        'item_discount'     => round($itemDiscountTotal, 2),
        'overall_discount'  => round($overallDiscountAmount, 2),
        'discount'          => round($totalDiscount, 2),
        'tax_rate'          => $taxRate,
        'tax'               => round($tax, 2),
        'grand_total'       => round($grandTotal, 2),
    ];
}

function cartView(): array
{
    $cart = array_values($_SESSION['cart'] ?? []);
    foreach ($cart as &$item) {
        $item['line_total'] = round(($item['price'] * $item['qty']) - $item['item_discount'], 2);
    }
    return [
        'items'    => $cart,
        'totals'   => calculateTotals(),
        'overall_discount' => overallDiscount(),
        'pending_removal'  => $_SESSION['pending_removal'] ?? null,
    ];
}

/** Save the current cart as a hold order and clear the working cart. */
function holdCurrentCart(int $userId, string $holdName = ''): array
{
    if (empty($_SESSION['cart'])) {
        return ['success' => false, 'message' => 'Cart is empty, nothing to hold.'];
    }
    $pdo = getDB();
    $data = [
        'cart'             => $_SESSION['cart'],
        'overall_discount' => overallDiscount(),
    ];
    $stmt = $pdo->prepare('INSERT INTO hold_orders (user_id, hold_name, cart_data) VALUES (?, ?, ?)');
    $stmt->execute([$userId, $holdName ?: ('Hold ' . date('H:i:s')), json_encode($data)]);
    clearCart();
    return ['success' => true, 'message' => 'Order held', 'hold_id' => $pdo->lastInsertId()];
}

function listHolds(int $userId): array
{
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT id, hold_name, created_at, JSON_LENGTH(JSON_EXTRACT(cart_data, "$.cart")) AS item_count
                            FROM hold_orders WHERE user_id = ? ORDER BY id DESC');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function resumeHold(int $userId, int $holdId): array
{
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT * FROM hold_orders WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$holdId, $userId]);
    $hold = $stmt->fetch();
    if (!$hold) {
        return ['success' => false, 'message' => 'Hold order not found.'];
    }
    if (!empty($_SESSION['cart'])) {
        return ['success' => false, 'message' => 'Current cart is not empty. Complete or clear it first.'];
    }
    $data = json_decode($hold['cart_data'], true);
    $_SESSION['cart'] = $data['cart'] ?? [];
    $_SESSION['cart_overall_discount'] = $data['overall_discount'] ?? ['type' => 'amount', 'value' => 0.0];

    $del = $pdo->prepare('DELETE FROM hold_orders WHERE id = ?');
    $del->execute([$holdId]);

    return ['success' => true, 'message' => 'Order resumed'];
}
