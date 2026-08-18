<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');
$db = get_db();

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$name = trim((string)($input['name'] ?? ''));
$email = trim((string)($input['email'] ?? ''));
$subject = trim((string)($input['subject'] ?? ''));
$message = trim((string)($input['message'] ?? ''));

if ($name === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['success' => false, 'message' => 'Please fill in your name, a valid email, and a message.'], 400);
}

$stmt = $db->prepare('INSERT INTO contact_messages (name, email, subject, message) VALUES (?,?,?,?)');
$stmt->execute([$name, $email, $subject, $message]);

// Optional: forward via PHPMailer if it's installed via Composer.
// composer require phpmailer/phpmailer
$autoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoload)) {
    require_once $autoload;
    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.yourprovider.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'no-reply@aurellehouse.com';
        $mail->Password = getenv('SMTP_PASSWORD') ?: '';
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->setFrom('no-reply@aurellehouse.com', 'Aurelle House');
        $mail->addAddress('concierge@aurellehouse.com');
        $mail->addReplyTo($email, $name);
        $mail->Subject = $subject !== '' ? $subject : 'New website enquiry';
        $mail->Body = $message;
        $mail->send();
    } catch (Throwable $e) {
        error_log('PHPMailer send failed: ' . $e->getMessage());
        // Message is already saved to contact_messages, so this is non-fatal.
    }
}

json_response(['success' => true, 'message' => 'Thank you — our concierge team will reply within 24 hours.']);
