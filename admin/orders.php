<?php
declare(strict_types=1);
$pageTitle = 'Orders';
require __DIR__ . '/includes/layout-top.php';

$db = get_db();
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['status'])) {
    if (csrf_check($_POST['csrf_token'] ?? null)) {
        $allowed = ['pending','confirmed','processing','shipped','delivered','cancelled'];
        if (in_array($_POST['status'], $allowed, true)) {
            $stmt = $db->prepare('UPDATE orders SET status = ? WHERE id = ?');
            $stmt->execute([$_POST['status'], (int)$_POST['order_id']]);
            $notice = 'Order status updated.';
        }
    }
}

$orders = $db->query(
    'SELECT o.*, (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
     FROM orders o ORDER BY o.created_at DESC'
)->fetchAll();
?>
<h1 class="admin-page-title">Orders</h1>
<?php if ($notice): ?><div class="admin-notice success"><?= htmlspecialchars($notice) ?></div><?php endif; ?>

<table class="admin-table">
  <thead><tr><th>Order #</th><th>Customer</th><th>Items</th><th>Total</th><th>Status</th><th>Date</th><th></th></tr></thead>
  <tbody>
    <?php foreach ($orders as $o): ?>
    <tr>
      <td><?= htmlspecialchars($o['order_number']) ?></td>
      <td><?= htmlspecialchars($o['guest_name'] ?: 'Customer #' . $o['customer_id']) ?><br>
          <small><?= htmlspecialchars($o['guest_email'] ?? '') ?></small></td>
      <td><?= (int)$o['item_count'] ?></td>
      <td>$<?= number_format((float)$o['total'], 2) ?></td>
      <td>
        <form method="POST" class="inline-form">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
          <select name="status" onchange="this.form.submit()">
            <?php foreach (['pending','confirmed','processing','shipped','delivered','cancelled'] as $s): ?>
              <option value="<?= $s ?>" <?= $o['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
          </select>
        </form>
      </td>
      <td><?= htmlspecialchars(date('M j, Y g:ia', strtotime($o['created_at']))) ?></td>
      <td><a href="order-detail.php?id=<?= $o['id'] ?>">View</a></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$orders): ?><tr><td colspan="7" class="empty-row">No orders yet.</td></tr><?php endif; ?>
  </tbody>
</table>
<?php require __DIR__ . '/includes/layout-bottom.php'; ?>
