<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } else {
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $error = 'Enter your email and password.';
        } else {
            $stmt = get_db()->prepare('SELECT id, full_name, password_hash, role FROM admins WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $admin = $stmt->fetch();

            // Always run password_verify (even against a dummy hash) to avoid
            // leaking which emails exist via response-time differences.
            $hashToCheck = $admin['password_hash'] ?? '$2y$10$usomeInvalidHashusomeInvalidHashusomeInvalidHash1234';

            if ($admin && password_verify($password, $hashToCheck)) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['admin_role'] = $admin['role'];
                header('Location: dashboard.php');
                exit;
            }

            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Login — Aurelle House</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="../assets/css/style.css">
<style>
  body.admin-auth{display:flex;align-items:center;justify-content:center;min-height:100vh;background:#050505;}
  .admin-card{width:380px;padding:48px 36px;border-radius:16px;background:rgba(255,255,255,.03);
    border:1px solid rgba(212,175,55,.25);backdrop-filter:blur(20px);}
  .admin-card h1{font-family:'Cormorant Garamond',serif;color:#F0E4C8;font-size:28px;margin-bottom:6px;}
  .admin-card p.sub{color:#8a8a8a;font-size:13px;margin-bottom:28px;}
  .admin-card label{display:block;font-size:12px;letter-spacing:.08em;text-transform:uppercase;color:#c9c9c9;margin-bottom:6px;}
  .admin-card input{width:100%;padding:12px 14px;margin-bottom:18px;background:rgba(255,255,255,.04);
    border:1px solid rgba(255,255,255,.12);border-radius:8px;color:#fff;font-size:14px;}
  .admin-card input:focus{outline:none;border-color:#D4AF37;}
  .admin-card button{width:100%;padding:13px;background:linear-gradient(120deg,#D4AF37,#F0E4C8);
    border:none;border-radius:8px;color:#050505;font-weight:600;letter-spacing:.04em;cursor:pointer;}
  .admin-card .error{background:rgba(200,50,50,.15);border:1px solid rgba(200,50,50,.4);color:#ffb3b3;
    padding:10px 12px;border-radius:8px;font-size:13px;margin-bottom:18px;}
</style>
</head>
<body class="admin-auth">
  <form class="admin-card" method="POST" novalidate>
    <h1>Aurelle House</h1>
    <p class="sub">Administrator sign in</p>
    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
    <label for="email">Email</label>
    <input type="email" id="email" name="email" required autocomplete="username">
    <label for="password">Password</label>
    <input type="password" id="password" name="password" required autocomplete="current-password">
    <button type="submit">Sign In</button>
  </form>
</body>
</html>
