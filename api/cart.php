<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart.php';

requireLoginApi();

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$user = currentUser();

switch ($action) {

    case 'scan': {
        $code = trim($_POST['code'] ?? '');
        if ($code === '') {
            jsonResponse(['success' => false, 'message' => 'Please scan or enter a barcode/SKU.']);
        }
        $result = addToCartByCode($code);
        jsonResponse($result + ['cart' => cartView()]);
    }

    case 'add_by_id': {
        $pid = (int)($_POST['product_id'] ?? 0);
        $result = addToCartById($pid);
        jsonResponse($result + ['cart' => cartView()]);
    }

    case 'inc': {
        $pid = (int)($_POST['product_id'] ?? 0);
        $result = changeQty($pid, 1);
        jsonResponse($result + ['cart' => cartView()]);
    }

    case 'dec': {
        $pid = (int)($_POST['product_id'] ?? 0);
        $result = changeQty($pid, -1);
        jsonResponse($result + ['cart' => cartView()]);
    }

    case 'remove_request': {
        $pid = (int)($_POST['product_id'] ?? 0);
        $result = requestRemoveItem($pid);
        jsonResponse($result + ['cart' => cartView()]);
    }

    case 'remove_confirm': {
        $pid = (int)($_POST['product_id'] ?? 0);
        $adminUser = trim($_POST['admin_username'] ?? '');
        $adminPass = (string)($_POST['admin_password'] ?? '');
        $result = confirmRemoveItem($pid, $adminUser, $adminPass);
        jsonResponse($result + ['cart' => cartView()]);
    }

    case 'clear': {
        clearCart();
        logAudit($user['id'], 'CART_CLEARED', 'Cart cleared by cashier');
        jsonResponse(['success' => true, 'message' => 'Cart cleared', 'cart' => cartView()]);
    }

    case 'item_discount': {
        $pid = (int)($_POST['product_id'] ?? 0);
        $type = $_POST['type'] ?? 'amount';
        $value = (float)($_POST['value'] ?? 0);
        $result = applyItemDiscount($pid, $type, $value);
        jsonResponse($result + ['cart' => cartView()]);
    }

    case 'overall_discount': {
        $type = $_POST['type'] ?? 'amount';
        $value = (float)($_POST['value'] ?? 0);
        $result = applyOverallDiscount($type, $value);
        jsonResponse($result + ['cart' => cartView()]);
    }

    case 'view': {
        jsonResponse(['success' => true, 'cart' => cartView()]);
    }

    case 'hold': {
        $name = trim($_POST['hold_name'] ?? '');
        $result = holdCurrentCart($user['id'], $name);
        jsonResponse($result + ['cart' => cartView()]);
    }

    case 'list_holds': {
        jsonResponse(['success' => true, 'holds' => listHolds($user['id'])]);
    }

    case 'resume_hold': {
        $holdId = (int)($_POST['hold_id'] ?? 0);
        $result = resumeHold($user['id'], $holdId);
        jsonResponse($result + ['cart' => cartView()]);
    }

    default:
        jsonResponse(['success' => false, 'message' => 'Unknown action.'], 400);
}
