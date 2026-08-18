<?php
declare(strict_types=1);
$pageTitle = 'Order Detail';
require __DIR__ . '/includes/layout-top.php';

$db = get_db();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    echo '<h1 class="admin-page-title">Order not found</h1>';
    require __DIR__ . '/includes/layout-bottom.php';
    exit;
}

$items = $db->prepare('SELECT * FROM order_items WHERE order_id = ?');
$items->execute([$id]);
$items = $items->fetchAll();
?>
<h1 class="admin-page-title">Order <?= htmlspecialchars($order['order_number']) ?></h1>

<div class="admin-columns">
  <div>
    <h2>Items</h2>
    <table class="admin-table">
      <thead><tr><th>Product</th><th>Qty</th><th>Unit Price</th><th>Total</th></tr></thead>
      <tbody>
        <?php foreach ($items as $it): ?>
        <tr>
          <td><?= htmlspecialchars($it['product_name']) ?></td>
          <td><?= (int)$it['quantity'] ?></td>
          <td>$<?= number_format((float)$it['unit_price'], 2) ?></td>
          <td>$<?= number_format((float)$it['line_total'], 2) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="admin-form">
    <h2>Summary</h2>
    <p><strong>Customer:</strong> <?= htmlspecialchars($order['guest_name'] ?? '') ?></p>
    <p><strong>Email:</strong> <?= htmlspecialchars($order['guest_email'] ?? '') ?></p>
    <p><strong>Phone:</strong> <?= htmlspecialchars($order['guest_phone'] ?? '') ?></p>
    <p><strong>Shipping Address:</strong><br><?= nl2br(htmlspecialchars($order['shipping_address'])) ?></p>
    <hr>
    <p><strong>Subtotal:</strong> $<?= number_format((float)$order['subtotal'], 2) ?></p>
    <p><strong>Discount:</strong> -$<?= number_format((float)$order['discount'], 2) ?></p>
    <p><strong>Tax:</strong> $<?= number_format((float)$order['tax'], 2) ?></p>
    <p><strong>Shipping:</strong> $<?= number_format((float)$order['shipping_fee'], 2) ?></p>
    <p><strong>Total:</strong> $<?= number_format((float)$order['total'], 2) ?></p>
    <p><strong>Payment Method:</strong> <?= htmlspecialchars($order['payment_method']) ?></p>
    <p><strong>Status:</strong> <span class="badge badge-<?= htmlspecialchars($order['status']) ?>"><?= htmlspecialchars($order['status']) ?></span></p>
  </div>
</div>
<?php require __DIR__ . '/includes/layout-bottom.php'; ?>
