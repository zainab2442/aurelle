<?php
declare(strict_types=1);

// Buffer all output so that (a) header()/redirects still work even if
// whitespace was printed earlier, and (b) a stray PHP warning/notice can
// never corrupt a JSON API response — json_response() below clears it first.
if (ob_get_level() === 0) {
    ob_start();
}

/**
 * Session bootstrap with hardened cookie params.
 * Include this at the top of every page/endpoint that touches $_SESSION.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        // 'secure' => true, // enable once served over HTTPS
    ]);
    session_start();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_check(?string $token): bool
{
    return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_admin(): void
{
    if (!is_admin_logged_in()) {
        http_response_code(401);
        header('Location: login.php');
        exit;
    }
}

function json_response(array $data, int $status = 200): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
