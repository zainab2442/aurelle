<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');
$db = get_db();

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = []; // [product_id => quantity]
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? ($_GET['action'] ?? 'get');

function build_cart_response(PDO $db): array
{
    $cart = $_SESSION['cart'] ?? [];
    if (!$cart) {
        return ['items' => [], 'subtotal' => 0, 'count' => 0];
    }

    $ids = array_map('intval', array_keys($cart));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare("SELECT id, name, slug, price, stock, model_type FROM products WHERE id IN ($placeholders) AND status = 'active'");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();

    $items = [];
    $subtotal = 0;
    $count = 0;

    foreach ($products as $p) {
        $qty = max(1, min((int)$cart[(string)$p['id']], $p['stock'] > 0 ? $p['stock'] : 99));
        $lineTotal = $qty * (float)$p['price'];
        $subtotal += $lineTotal;
        $count += $qty;
        $items[] = [
            'product_id' => (int)$p['id'],
            'name' => $p['name'],
            'slug' => $p['slug'],
            'price' => (float)$p['price'],
            'quantity' => $qty,
            'line_total' => $lineTotal,
            'model_type' => $p['model_type'],
        ];
    }

    return ['items' => $items, 'subtotal' => round($subtotal, 2), 'count' => $count];
}

switch ($action) {
    case 'add':
        $productId = (int)($input['product_id'] ?? 0);
        $qty = max(1, (int)($input['quantity'] ?? 1));
        if ($productId <= 0) {
            json_response(['success' => false, 'message' => 'Invalid product.'], 400);
        }
        $stmt = $db->prepare('SELECT id FROM products WHERE id = ? AND status = "active"');
        $stmt->execute([$productId]);
        if (!$stmt->fetch()) {
            json_response(['success' => false, 'message' => 'Product not available.'], 404);
        }
        $_SESSION['cart'][(string)$productId] = ($_SESSION['cart'][(string)$productId] ?? 0) + $qty;
        json_response(['success' => true, 'cart' => build_cart_response($db)]);
        break;

    case 'update':
        $productId = (int)($input['product_id'] ?? 0);
        $qty = (int)($input['quantity'] ?? 1);
        if ($qty <= 0) {
            unset($_SESSION['cart'][(string)$productId]);
        } else {
            $_SESSION['cart'][(string)$productId] = $qty;
        }
        json_response(['success' => true, 'cart' => build_cart_response($db)]);
        break;

    case 'remove':
        $productId = (int)($input['product_id'] ?? 0);
        unset($_SESSION['cart'][(string)$productId]);
        json_response(['success' => true, 'cart' => build_cart_response($db)]);
        break;

    case 'clear':
        $_SESSION['cart'] = [];
        json_response(['success' => true, 'cart' => build_cart_response($db)]);
        break;

    case 'get':
    default:
        json_response(['success' => true, 'cart' => build_cart_response($db)]);
}
