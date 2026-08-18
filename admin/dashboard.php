<?php
declare(strict_types=1);
$pageTitle = 'Overview';
require __DIR__ . '/includes/layout-top.php';

$db = get_db();
$totalProducts = (int)$db->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalOrders   = (int)$db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$pendingOrders = (int)$db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$revenue       = (float)$db->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status != 'cancelled'")->fetchColumn();

$recentOrders = $db->query(
    'SELECT id, order_number, guest_name, customer_id, total, status, created_at
     FROM orders ORDER BY created_at DESC LIMIT 8'
)->fetchAll();
?>
<h1 class="admin-page-title">Overview</h1>

<div class="stat-grid">
  <div class="stat-card">
    <span class="stat-label">Total Products</span>
    <span class="stat-value"><?= $totalProducts ?></span>
  </div>
  <div class="stat-card">
    <span class="stat-label">Total Orders</span>
    <span class="stat-value"><?= $totalOrders ?></span>
  </div>
  <div class="stat-card">
    <span class="stat-label">Pending Orders</span>
    <span class="stat-value"><?= $pendingOrders ?></span>
  </div>
  <div class="stat-card">
    <span class="stat-label">Revenue</span>
    <span class="stat-value">$<?= number_format($revenue, 2) ?></span>
  </div>
</div>

<h2 class="admin-section-title">Recent Orders</h2>
<table class="admin-table">
  <thead>
    <tr><th>Order #</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th></tr>
  </thead>
  <tbody>
    <?php foreach ($recentOrders as $o): ?>
    <tr>
      <td><?= htmlspecialchars($o['order_number']) ?></td>
      <td><?= htmlspecialchars($o['guest_name'] ?: ('Customer #' . $o['customer_id'])) ?></td>
      <td>$<?= number_format((float)$o['total'], 2) ?></td>
      <td><span class="badge badge-<?= htmlspecialchars($o['status']) ?>"><?= htmlspecialchars($o['status']) ?></span></td>
      <td><?= htmlspecialchars(date('M j, Y', strtotime($o['created_at']))) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$recentOrders): ?>
      <tr><td colspan="5" class="empty-row">No orders yet.</td></tr>
    <?php endif; ?>
  </tbody>
</table>

<?php require __DIR__ . '/includes/layout-bottom.php'; ?>
