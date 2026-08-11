<?php
require_once __DIR__ . '/../config/db.php';

/** Fetch a single setting value, with optional default. */
function getSetting(string $key, $default = null)
{
    static $cache = null;
    if ($cache === null) {
        $pdo = getDB();
        $cache = [];
        foreach ($pdo->query('SELECT setting_key, setting_value FROM settings') as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $cache[$key] ?? $default;
}

/** Fetch all settings as an associative array. */
function getAllSettings(): array
{
    $pdo = getDB();
    $out = [];
    foreach ($pdo->query('SELECT setting_key, setting_value FROM settings') as $row) {
        $out[$row['setting_key']] = $row['setting_value'];
    }
    return $out;
}

function updateSetting(string $key, string $value): void
{
    $pdo = getDB();
    $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
                            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    $stmt->execute([$key, $value]);
}

/** Generate a unique barcode (EAN-13-like numeric string) when none supplied. */
function generateBarcode(): string
{
    $pdo = getDB();
    do {
        $barcode = '2' . str_pad((string)random_int(0, 999999999999), 12, '0', STR_PAD_LEFT);
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE barcode = ?');
        $stmt->execute([$barcode]);
    } while ((int)$stmt->fetchColumn() > 0);
    return $barcode;
}

/** Generate a unique transaction number, e.g. TRX-20260706-000123 */
function generateTransactionNo(): string
{
    $pdo = getDB();
    $prefix = 'TRX-' . date('Ymd') . '-';
    do {
        $no = $prefix . str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM transactions WHERE transaction_no = ?');
        $stmt->execute([$no]);
    } while ((int)$stmt->fetchColumn() > 0);
    return $no;
}

function money(float $amount): string
{
    return number_format($amount, 2);
}

function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

/** Check if a product has ever been used in a completed transaction. */
function productHasTransactions(int $productId): bool
{
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM transaction_items WHERE product_id = ?');
    $stmt->execute([$productId]);
    return (int)$stmt->fetchColumn() > 0;
}

/** Basic cash-drawer cooldown check to prevent rapid repeated opens. */
function drawerCooldownOk(int $userId): bool
{
    $cooldown = (int)getSetting('drawer_cooldown_seconds', 5);
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT created_at FROM cash_drawer_logs WHERE user_id = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$userId]);
    $last = $stmt->fetchColumn();
    if (!$last) {
        return true;
    }
    return (time() - strtotime($last)) >= $cooldown;
}

function openCashDrawer(int $userId, ?int $transactionId, string $method = 'AUTO'): array
{
    if (!drawerCooldownOk($userId)) {
        return ['success' => false, 'message' => 'Please wait a moment before opening the drawer again.'];
    }
    $pdo = getDB();
    $stmt = $pdo->prepare('INSERT INTO cash_drawer_logs (user_id, transaction_id, action_type, method) VALUES (?, ?, "open", ?)');
    $stmt->execute([$userId, $transactionId, $method]);
    logAudit($userId, 'CASH_DRAWER_OPEN', "Drawer opened via {$method}" . ($transactionId ? " for transaction #{$transactionId}" : ''));
    return ['success' => true, 'message' => 'Drawer opened'];
}
