<?php
declare(strict_types=1);
$pageTitle = 'Change Password';
require __DIR__ . '/includes/layout-top.php';

$db = get_db();
$notice = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session expired, please try again.';
    } else {
        $current = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        $stmt = $db->prepare('SELECT password_hash FROM admins WHERE id = ?');
        $stmt->execute([$_SESSION['admin_id']]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($current, $admin['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($new) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        } elseif ($new !== $confirm) {
            $errors[] = 'New password and confirmation do not match.';
        } else {
            $newHash = password_hash($new, PASSWORD_BCRYPT);
            $db->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')
               ->execute([$newHash, $_SESSION['admin_id']]);
            $notice = 'Password updated successfully.';
        }
    }
}
?>
<h1 class="admin-page-title">Change Password</h1>
<?php if ($notice): ?><div class="admin-notice success"><?= htmlspecialchars($notice) ?></div><?php endif; ?>
<?php foreach ($errors as $e): ?><div class="admin-notice error"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<form method="POST" class="admin-form" style="max-width:420px;">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
  <label>Current Password</label>
  <input type="password" name="current_password" required autocomplete="current-password">
  <label>New Password</label>
  <input type="password" name="new_password" required minlength="8" autocomplete="new-password">
  <label>Confirm New Password</label>
  <input type="password" name="confirm_password" required minlength="8" autocomplete="new-password">
  <button type="submit">Update Password</button>
</form>

<?php require __DIR__ . '/includes/layout-bottom.php'; ?>
