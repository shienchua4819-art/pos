<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLoginApi();

$q = trim($_GET['q'] ?? '');
$pdo = getDB();

if ($q === '') {
    $stmt = $pdo->query("SELECT id, barcode, sku, product_name, category, selling_price, image
                          FROM products WHERE status = 'active' ORDER BY product_name LIMIT 24");
    $products = $stmt->fetchAll();
} else {
    $like = '%' . $q . '%';
    $stmt = $pdo->prepare("SELECT id, barcode, sku, product_name, category, selling_price, image
                            FROM products
                            WHERE status = 'active'
                              AND (product_name LIKE ? OR barcode LIKE ? OR sku LIKE ?)
                            ORDER BY product_name LIMIT 24");
    $stmt->execute([$like, $like, $like]);
    $products = $stmt->fetchAll();
}

jsonResponse(['success' => true, 'products' => $products]);
