<?php
declare(strict_types=1);
$pageTitle = 'Categories';
require __DIR__ . '/includes/layout-top.php';

$db = get_db();
$notice = '';
$errors = [];

if (isset($_GET['delete']) && ctype_digit($_GET['delete'])) {
    $db->prepare('DELETE FROM categories WHERE id = ?')->execute([(int)$_GET['delete']]);
    header('Location: categories.php?deleted=1');
    exit;
}
if (isset($_GET['deleted'])) $notice = 'Category deleted.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session expired, please resubmit.';
    } else {
        $name = trim((string)($_POST['name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));

        if ($name === '') {
            $errors[] = 'Category name is required.';
        } else {
            $stmt = $db->prepare('INSERT INTO categories (name, slug, description, sort_order) VALUES (?,?,?,?)');
            $stmt->execute([$name, $slug, $description, $sortOrder]);
            $notice = 'Category added.';
        }
    }
}

$categories = $db->query(
    'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
     FROM categories c ORDER BY c.sort_order'
)->fetchAll();
?>
<h1 class="admin-page-title">Categories</h1>
<?php if ($notice): ?><div class="admin-notice success"><?= htmlspecialchars($notice) ?></div><?php endif; ?>
<?php foreach ($errors as $e): ?><div class="admin-notice error"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<div class="admin-columns">
  <form method="POST" class="admin-form">
    <h2>Add Category</h2>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
    <label>Name</label>
    <input name="name" required>
    <label>Description</label>
    <textarea name="description" rows="3"></textarea>
    <label>Sort Order</label>
    <input type="number" name="sort_order" value="0">
    <button type="submit">Add Category</button>
  </form>

  <div class="admin-list">
    <h2>All Categories</h2>
    <table class="admin-table">
      <thead><tr><th>Name</th><th>Slug</th><th>Products</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($categories as $c): ?>
        <tr>
          <td><?= htmlspecialchars($c['name']) ?></td>
          <td><?= htmlspecialchars($c['slug']) ?></td>
          <td><?= (int)$c['product_count'] ?></td>
          <td class="row-actions">
            <a href="?delete=<?= $c['id'] ?>" onclick="return confirm('Delete this category? Products inside it must be reassigned first.');" class="danger">Delete</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/includes/layout-bottom.php'; ?>
