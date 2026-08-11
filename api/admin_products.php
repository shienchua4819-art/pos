<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminApi();
$admin = currentUser();
$pdo = getDB();

$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$uploadDir = __DIR__ . '/../assets/uploads/products/';
$uploadUrlBase = APP_URL . 'assets/uploads/products/';

function handleImageUpload(string $uploadDir, string $uploadUrlBase): ?string
{
    if (empty($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp'];
    $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    if (!array_key_exists($ext, $allowed)) {
        return null;
    }
    $filename = uniqid('prod_', true) . '.' . $ext;
    if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename)) {
        return $uploadUrlBase . $filename;
    }
    return null;
}

switch ($action) {

    case 'list': {
        $q = trim($_GET['q'] ?? '');
        if ($q !== '') {
            $like = '%' . $q . '%';
            $stmt = $pdo->prepare('SELECT * FROM products WHERE product_name LIKE ? OR barcode LIKE ? OR sku LIKE ? ORDER BY id DESC');
            $stmt->execute([$like, $like, $like]);
        } else {
            $stmt = $pdo->query('SELECT * FROM products ORDER BY id DESC');
        }
        jsonResponse(['success' => true, 'products' => $stmt->fetchAll()]);
    }

    case 'create': {
        $barcode = trim($_POST['barcode'] ?? '');
        $sku = trim($_POST['sku'] ?? '');
        $name = trim($_POST['product_name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $brand = trim($_POST['brand'] ?? '');
        $sellingPrice = (float)($_POST['selling_price'] ?? 0);
        $costPrice = (float)($_POST['cost_price'] ?? 0);
        $unit = trim($_POST['unit'] ?? 'pcs');
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($name === '') {
            jsonResponse(['success' => false, 'message' => 'Product name is required.']);
        }
        if ($sellingPrice < 0 || $costPrice < 0) {
            jsonResponse(['success' => false, 'message' => 'Prices cannot be negative.']);
        }

        if ($barcode === '') {
            $barcode = generateBarcode();
        } else {
            $chk = $pdo->prepare('SELECT COUNT(*) FROM products WHERE barcode = ?');
            $chk->execute([$barcode]);
            if ((int)$chk->fetchColumn() > 0) {
                jsonResponse(['success' => false, 'message' => 'Barcode already exists. Must be unique.']);
            }
        }

        $image = handleImageUpload($uploadDir, $uploadUrlBase);

        $stmt = $pdo->prepare('INSERT INTO products
            (barcode, sku, product_name, category, brand, selling_price, cost_price, unit, image, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$barcode, $sku, $name, $category, $brand, $sellingPrice, $costPrice, $unit, $image, $status]);

        logAudit($admin['id'], 'PRODUCT_CREATED', "Created product '{$name}' (barcode {$barcode})");
        jsonResponse(['success' => true, 'message' => 'Product created.', 'barcode' => $barcode]);
    }

    case 'update': {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $existing = $stmt->fetch();
        if (!$existing) {
            jsonResponse(['success' => false, 'message' => 'Product not found.']);
        }

        $barcode = trim($_POST['barcode'] ?? $existing['barcode']);
        $sku = trim($_POST['sku'] ?? '');
        $name = trim($_POST['product_name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $brand = trim($_POST['brand'] ?? '');
        $sellingPrice = (float)($_POST['selling_price'] ?? 0);
        $costPrice = (float)($_POST['cost_price'] ?? 0);
        $unit = trim($_POST['unit'] ?? 'pcs');
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($name === '') {
            jsonResponse(['success' => false, 'message' => 'Product name is required.']);
        }
        if ($barcode === '') {
            $barcode = generateBarcode();
        } elseif ($barcode !== $existing['barcode']) {
            $chk = $pdo->prepare('SELECT COUNT(*) FROM products WHERE barcode = ? AND id != ?');
            $chk->execute([$barcode, $id]);
            if ((int)$chk->fetchColumn() > 0) {
                jsonResponse(['success' => false, 'message' => 'Barcode already exists. Must be unique.']);
            }
        }

        $image = handleImageUpload($uploadDir, $uploadUrlBase) ?? $existing['image'];

        $upd = $pdo->prepare('UPDATE products SET barcode=?, sku=?, product_name=?, category=?, brand=?,
            selling_price=?, cost_price=?, unit=?, image=?, status=? WHERE id=?');
        $upd->execute([$barcode, $sku, $name, $category, $brand, $sellingPrice, $costPrice, $unit, $image, $status, $id]);

        logAudit($admin['id'], 'PRODUCT_UPDATED', "Updated product '{$name}' (#{$id})");
        jsonResponse(['success' => true, 'message' => 'Product updated.']);
    }

    case 'delete': {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $existing = $stmt->fetch();
        if (!$existing) {
            jsonResponse(['success' => false, 'message' => 'Product not found.']);
        }

        // Business rule: if used in any transaction, do NOT delete - just deactivate.
        if (productHasTransactions($id)) {
            $upd = $pdo->prepare('UPDATE products SET status = "inactive" WHERE id = ?');
            $upd->execute([$id]);
            logAudit($admin['id'], 'PRODUCT_DEACTIVATED', "Product '{$existing['product_name']}' has transaction history; set inactive instead of deleted");
            jsonResponse(['success' => true, 'message' => 'This product has transaction history, so it was set to Inactive instead of being deleted.']);
        }

        $del = $pdo->prepare('DELETE FROM products WHERE id = ?');
        $del->execute([$id]);
        logAudit($admin['id'], 'PRODUCT_DELETED', "Deleted product '{$existing['product_name']}'");
        jsonResponse(['success' => true, 'message' => 'Product deleted.']);
    }

    default:
        jsonResponse(['success' => false, 'message' => 'Unknown action.'], 400);
}
