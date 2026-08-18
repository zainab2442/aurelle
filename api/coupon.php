<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');
$db = get_db();

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$code = strtoupper(trim((string)($input['code'] ?? '')));
$subtotal = (float)($input['subtotal'] ?? 0);

if ($code === '') {
    json_response(['success' => false, 'message' => 'Enter a coupon code.'], 400);
}

$stmt = $db->prepare('SELECT * FROM coupons WHERE code = ? AND is_active = 1 LIMIT 1');
$stmt->execute([$code]);
$coupon = $stmt->fetch();

if (!$coupon) {
    json_response(['success' => false, 'message' => 'Coupon not found or inactive.'], 404);
}
if ($coupon['expires_at'] && strtotime($coupon['expires_at']) < time()) {
    json_response(['success' => false, 'message' => 'This coupon has expired.'], 400);
}
if ($coupon['usage_limit'] !== null && (int)$coupon['times_used'] >= (int)$coupon['usage_limit']) {
    json_response(['success' => false, 'message' => 'This coupon has reached its usage limit.'], 400);
}
if ($subtotal < (float)$coupon['min_order_total']) {
    json_response(['success' => false, 'message' => 'Order does not meet the minimum for this coupon.'], 400);
}

$discount = $coupon['discount_type'] === 'percent'
    ? round($subtotal * ((float)$coupon['discount_value'] / 100), 2)
    : min($subtotal, (float)$coupon['discount_value']);

$_SESSION['applied_coupon'] = ['id' => $coupon['id'], 'code' => $coupon['code']];

json_response(['success' => true, 'discount' => $discount, 'code' => $coupon['code']]);
