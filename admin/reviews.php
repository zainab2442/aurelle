<?php
declare(strict_types=1);
$pageTitle = 'Reviews';
require __DIR__ . '/includes/layout-top.php';

$db = get_db();
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_id'], $_POST['action'])) {
    if (csrf_check($_POST['csrf_token'] ?? null)) {
        $action = $_POST['action'] === 'approve' ? 'approved' : 'rejected';
        $stmt = $db->prepare('UPDATE reviews SET status = ? WHERE id = ?');
        $stmt->execute([$action, (int)$_POST['review_id']]);
        $notice = 'Review updated.';
    }
}

$reviews = $db->query(
    'SELECT r.*, p.name AS product_name FROM reviews r
     JOIN products p ON p.id = r.product_id ORDER BY r.created_at DESC'
)->fetchAll();
?>
<h1 class="admin-page-title">Reviews</h1>
<?php if ($notice): ?><div class="admin-notice success"><?= htmlspecialchars($notice) ?></div><?php endif; ?>

<table class="admin-table">
  <thead><tr><th>Product</th><th>Reviewer</th><th>Rating</th><th>Comment</th><th>Status</th><th></th></tr></thead>
  <tbody>
    <?php foreach ($reviews as $r): ?>
    <tr>
      <td><?= htmlspecialchars($r['product_name']) ?></td>
      <td><?= htmlspecialchars($r['reviewer_name']) ?></td>
      <td><?= str_repeat('★', (int)$r['rating']) . str_repeat('☆', 5 - (int)$r['rating']) ?></td>
      <td><?= htmlspecialchars(mb_strimwidth($r['comment'] ?? '', 0, 80, '…')) ?></td>
      <td><span class="badge badge-<?= htmlspecialchars($r['status']) ?>"><?= htmlspecialchars($r['status']) ?></span></td>
      <td class="row-actions">
        <form method="POST" class="inline-form">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="review_id" value="<?= $r['id'] ?>">
          <button name="action" value="approve" class="link-btn">Approve</button>
          <button name="action" value="reject" class="link-btn danger">Reject</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$reviews): ?><tr><td colspan="6" class="empty-row">No reviews yet.</td></tr><?php endif; ?>
  </tbody>
</table>
<?php require __DIR__ . '/includes/layout-bottom.php'; ?>
