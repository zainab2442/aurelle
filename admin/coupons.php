<?php
declare(strict_types=1);
$pageTitle = 'Coupons';
require __DIR__ . '/includes/layout-top.php';

$db = get_db();
$notice = '';
$errors = [];

if (isset($_GET['delete']) && ctype_digit($_GET['delete'])) {
    $db->prepare('DELETE FROM coupons WHERE id = ?')->execute([(int)$_GET['delete']]);
    header('Location: coupons.php?deleted=1');
    exit;
}
if (isset($_GET['deleted'])) $notice = 'Coupon deleted.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session expired, please resubmit.';
    } else {
        $code = strtoupper(trim((string)($_POST['code'] ?? '')));
        $type = (string)($_POST['discount_type'] ?? 'percent');
        $value = (float)($_POST['discount_value'] ?? 0);
        $minOrder = (float)($_POST['min_order_total'] ?? 0);
        $expires = $_POST['expires_at'] !== '' ? $_POST['expires_at'] : null;
        $limit = $_POST['usage_limit'] !== '' ? (int)$_POST['usage_limit'] : null;

        if ($code === '' || $value <= 0) {
            $errors[] = 'Code and a positive discount value are required.';
        } else {
            $stmt = $db->prepare(
                'INSERT INTO coupons (code, discount_type, discount_value, min_order_total, expires_at, usage_limit)
                 VALUES (?,?,?,?,?,?)'
            );
            $stmt->execute([$code, $type, $value, $minOrder, $expires, $limit]);
            $notice = 'Coupon created.';
        }
    }
}

$coupons = $db->query('SELECT * FROM coupons ORDER BY id DESC')->fetchAll();
?>
<h1 class="admin-page-title">Coupons</h1>
<?php if ($notice): ?><div class="admin-notice success"><?= htmlspecialchars($notice) ?></div><?php endif; ?>
<?php foreach ($errors as $e): ?><div class="admin-notice error"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<div class="admin-columns">
  <form method="POST" class="admin-form">
    <h2>New Coupon</h2>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
    <label>Code</label>
    <input name="code" required placeholder="AURELLE10">
    <label>Type</label>
    <select name="discount_type">
      <option value="percent">Percent off</option>
      <option value="fixed">Fixed amount off</option>
    </select>
    <label>Value</label>
    <input type="number" step="0.01" name="discount_value" required>
    <label>Minimum Order Total</label>
    <input type="number" step="0.01" name="min_order_total" value="0">
    <label>Expires</label>
    <input type="date" name="expires_at">
    <label>Usage Limit (blank = unlimited)</label>
    <input type="number" name="usage_limit">
    <button type="submit">Create Coupon</button>
  </form>

  <div class="admin-list">
    <h2>All Coupons</h2>
    <table class="admin-table">
      <thead><tr><th>Code</th><th>Discount</th><th>Used</th><th>Expires</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($coupons as $c): ?>
        <tr>
          <td><?= htmlspecialchars($c['code']) ?></td>
          <td><?= $c['discount_type'] === 'percent' ? (float)$c['discount_value'] . '%' : '$' . number_format((float)$c['discount_value'], 2) ?></td>
          <td><?= (int)$c['times_used'] ?><?= $c['usage_limit'] ? ' / ' . (int)$c['usage_limit'] : '' ?></td>
          <td><?= $c['expires_at'] ? htmlspecialchars($c['expires_at']) : '—' ?></td>
          <td class="row-actions"><a class="danger" href="?delete=<?= $c['id'] ?>" onclick="return confirm('Delete this coupon?');">Delete</a></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$coupons): ?><tr><td colspan="5" class="empty-row">No coupons yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/includes/layout-bottom.php'; ?>
