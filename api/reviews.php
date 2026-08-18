<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');
$db = get_db();

$input = json_decode(file_get_contents('php://input'), true) ?? [];

$productId = (int)($input['product_id'] ?? 0);
$name = trim((string)($input['name'] ?? ''));
$rating = (int)($input['rating'] ?? 0);
$comment = trim((string)($input['comment'] ?? ''));

if ($productId <= 0 || $name === '' || $rating < 1 || $rating > 5) {
    json_response(['success' => false, 'message' => 'Please provide your name and a rating from 1–5.'], 400);
}

$stmt = $db->prepare('SELECT id FROM products WHERE id = ?');
$stmt->execute([$productId]);
if (!$stmt->fetch()) {
    json_response(['success' => false, 'message' => 'Product not found.'], 404);
}

$insert = $db->prepare(
    'INSERT INTO reviews (product_id, reviewer_name, rating, comment, status) VALUES (?,?,?,?,"pending")'
);
$insert->execute([$productId, $name, $rating, $comment]);

json_response(['success' => true, 'message' => 'Thank you — your review will appear once approved.']);
