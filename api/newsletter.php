<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');
$db = get_db();

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$email = trim((string)($input['email'] ?? ''));

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['success' => false, 'message' => 'Enter a valid email address.'], 400);
}

try {
    $stmt = $db->prepare('INSERT IGNORE INTO newsletter_subscribers (email) VALUES (?)');
    $stmt->execute([$email]);
    json_response(['success' => true, 'message' => 'You\'re on the list — welcome to Aurelle House.']);
} catch (Throwable $e) {
    error_log('Newsletter signup failed: ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Could not subscribe right now.'], 500);
}
