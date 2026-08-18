<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');
$db = get_db();

if (empty($_SESSION['cart'])) {
    json_response(['success' => false, 'message' => 'Your cart is empty.'], 400);
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];

$name = trim((string)($input['name'] ?? ''));
$email = trim((string)($input['email'] ?? ''));
$phone = trim((string)($input['phone'] ?? ''));
$address = trim((string)($input['address'] ?? ''));
$paymentMethod = in_array($input['payment_method'] ?? '', ['cod', 'bank_transfer', 'whatsapp'], true)
    ? $input['payment_method'] : 'cod';

if ($name === '' || $email === '' || $phone === '' || $address === '') {
    json_response(['success' => false, 'message' => 'Please fill in all shipping details.'], 400);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['success' => false, 'message' => 'Enter a valid email address.'], 400);
}

// Rebuild cart server-side so prices can never be tampered with client-side.
$ids = array_map('intval', array_keys($_SESSION['cart']));
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $db->prepare("SELECT id, name, price, stock FROM products WHERE id IN ($placeholders) AND status = 'active'");
$stmt->execute($ids);
$products = $stmt->fetchAll();

if (!$products) {
    json_response(['success' => false, 'message' => 'Cart items are no longer available.'], 400);
}

$lineItems = [];
$subtotal = 0.0;
foreach ($products as $p) {
    $qty = max(1, (int)$_SESSION['cart'][(string)$p['id']]);
    if ($p['stock'] > 0) {
        $qty = min($qty, (int)$p['stock']);
    }
    $lineTotal = $qty * (float)$p['price'];
    $subtotal += $lineTotal;
    $lineItems[] = [
        'product_id' => (int)$p['id'],
        'name' => $p['name'],
        'unit_price' => (float)$p['price'],
        'quantity' => $qty,
        'line_total' => $lineTotal,
    ];
}

// Apply coupon if one was validated earlier in this session.
$discount = 0.0;
$couponId = null;
if (!empty($_SESSION['applied_coupon'])) {
    $couponStmt = $db->prepare('SELECT * FROM coupons WHERE id = ? AND is_active = 1 LIMIT 1');
    $couponStmt->execute([$_SESSION['applied_coupon']['id']]);
    $coupon = $couponStmt->fetch();
    if ($coupon && $subtotal >= (float)$coupon['min_order_total']) {
        $discount = $coupon['discount_type'] === 'percent'
            ? round($subtotal * ((float)$coupon['discount_value'] / 100), 2)
            : min($subtotal, (float)$coupon['discount_value']);
        $couponId = (int)$coupon['id'];
    }
}

$shippingFee = $subtotal >= 500 ? 0 : 25;
$tax = round(($subtotal - $discount) * 0.0, 2); // set your local tax rate here, kept 0 by default
$total = round($subtotal - $discount + $tax + $shippingFee, 2);
$orderNumber = 'AH-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

try {
    $db->beginTransaction();

    $orderStmt = $db->prepare(
        'INSERT INTO orders (order_number, guest_name, guest_email, guest_phone, shipping_address, coupon_id,
         subtotal, discount, tax, shipping_fee, total, payment_method, status)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,"pending")'
    );
    $orderStmt->execute([$orderNumber, $name, $email, $phone, $address, $couponId,
        $subtotal, $discount, $tax, $shippingFee, $total, $paymentMethod]);
    $orderId = (int)$db->lastInsertId();

    $itemStmt = $db->prepare(
        'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, line_total)
         VALUES (?,?,?,?,?,?)'
    );
    foreach ($lineItems as $li) {
        $itemStmt->execute([$orderId, $li['product_id'], $li['name'], $li['unit_price'], $li['quantity'], $li['line_total']]);
        $db->prepare('UPDATE products SET stock = GREATEST(stock - ?, 0) WHERE id = ?')
           ->execute([$li['quantity'], $li['product_id']]);
    }

    if ($couponId) {
        $db->prepare('UPDATE coupons SET times_used = times_used + 1 WHERE id = ?')->execute([$couponId]);
    }

    $db->commit();
} catch (Throwable $e) {
    $db->rollBack();
    error_log('Checkout failed: ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Something went wrong placing your order. Please try again.'], 500);
}

$_SESSION['cart'] = [];
unset($_SESSION['applied_coupon']);

// Build a pre-filled WhatsApp order message as an alternative confirmation channel.
$whatsappMessage = "New order $orderNumber from $name — Total: $" . number_format($total, 2);
$whatsappLink = 'https://wa.me/10000000000?text=' . rawurlencode($whatsappMessage);

json_response([
    'success' => true,
    'order_number' => $orderNumber,
    'total' => $total,
    'whatsapp_link' => $whatsappLink,
]);
