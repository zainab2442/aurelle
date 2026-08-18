<?php
declare(strict_types=1);
$pageTitle = 'Products';
require __DIR__ . '/includes/layout-top.php';
require_once __DIR__ . '/../includes/uploads.php';

$db = get_db();
$notice = '';
$errors = [];

// ---- Delete ----
if (isset($_GET['delete']) && ctype_digit($_GET['delete'])) {
    $stmt = $db->prepare('DELETE FROM products WHERE id = ?');
    $stmt->execute([(int)$_GET['delete']]);
    header('Location: products.php?deleted=1');
    exit;
}
if (isset($_GET['deleted'])) {
    $notice = 'Product deleted.';
}

// ---- Delete a single image ----
if (isset($_GET['delete_image']) && ctype_digit($_GET['delete_image'])) {
    $imgStmt = $db->prepare('SELECT product_id, image_path FROM product_images WHERE id = ?');
    $imgStmt->execute([(int)$_GET['delete_image']]);
    $img = $imgStmt->fetch();
    if ($img) {
        $db->prepare('DELETE FROM product_images WHERE id = ?')->execute([(int)$_GET['delete_image']]);
        delete_product_image_file($img['image_path']);
        header('Location: products.php?edit=' . (int)$img['product_id'] . '&image_deleted=1');
        exit;
    }
}
if (isset($_GET['image_deleted'])) {
    $notice = 'Image removed.';
}

// ---- Create / Update ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session expired, please resubmit the form.';
    } else {
        $id               = isset($_POST['id']) && ctype_digit($_POST['id']) ? (int)$_POST['id'] : null;
        $name             = trim((string)($_POST['name'] ?? ''));
        $categoryId       = (int)($_POST['category_id'] ?? 0);
        $sku              = trim((string)($_POST['sku'] ?? ''));
        $price            = (float)($_POST['price'] ?? 0);
        $comparePrice     = $_POST['compare_price'] !== '' ? (float)$_POST['compare_price'] : null;
        $stock            = (int)($_POST['stock'] ?? 0);
        $metal            = trim((string)($_POST['metal'] ?? ''));
        $gemstone         = trim((string)($_POST['gemstone'] ?? ''));
        $modelType        = (string)($_POST['model_type'] ?? 'ring');
        $shortDescription = trim((string)($_POST['short_description'] ?? ''));
        $description      = trim((string)($_POST['description'] ?? ''));
        $isFeatured       = isset($_POST['is_featured']) ? 1 : 0;
        $isNew            = isset($_POST['is_new']) ? 1 : 0;
        $isBestseller     = isset($_POST['is_bestseller']) ? 1 : 0;
        $status           = (string)($_POST['status'] ?? 'active');
        $slug             = trim((string)($_POST['slug'] ?? '')) ?: strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));

        if ($name === '' || $sku === '' || $categoryId <= 0 || $price <= 0) {
            $errors[] = 'Name, SKU, category, and a positive price are required.';
        }

        if (!$errors) {
            if ($id) {
                $stmt = $db->prepare(
                    'UPDATE products SET category_id=?, sku=?, name=?, slug=?, short_description=?, description=?,
                     metal=?, gemstone=?, price=?, compare_price=?, stock=?, model_type=?, is_featured=?, is_new=?,
                     is_bestseller=?, status=? WHERE id=?'
                );
                $stmt->execute([$categoryId, $sku, $name, $slug, $shortDescription, $description, $metal, $gemstone,
                    $price, $comparePrice, $stock, $modelType, $isFeatured, $isNew, $isBestseller, $status, $id]);
                $notice = 'Product updated.';
            } else {
                $stmt = $db->prepare(
                    'INSERT INTO products (category_id, sku, name, slug, short_description, description, metal,
                     gemstone, price, compare_price, stock, model_type, is_featured, is_new, is_bestseller, status)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
                );
                $stmt->execute([$categoryId, $sku, $name, $slug, $shortDescription, $description, $metal, $gemstone,
                    $price, $comparePrice, $stock, $modelType, $isFeatured, $isNew, $isBestseller, $status]);
                $id = (int)$db->lastInsertId();
                $notice = 'Product created.';
            }

            // ---- Handle uploaded photos/videos (optional, multiple allowed) ----
            if (!empty($_FILES['images']) && is_array($_FILES['images']['tmp_name'])) {
                $maxOrderStmt = $db->prepare('SELECT COALESCE(MAX(sort_order), -1) FROM product_images WHERE product_id = ?');
                $maxOrderStmt->execute([$id]);
                $nextOrder = (int)$maxOrderStmt->fetchColumn() + 1;

                $insertImg = $db->prepare('INSERT INTO product_images (product_id, image_path, media_type, sort_order) VALUES (?,?,?,?)');
                foreach ($_FILES['images']['tmp_name'] as $i => $tmp) {
                    if ($tmp === '' || $_FILES['images']['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
                    $file = [
                        'tmp_name' => $tmp,
                        'error' => $_FILES['images']['error'][$i],
                        'size' => $_FILES['images']['size'][$i],
                        'name' => $_FILES['images']['name'][$i],
                    ];
                    try {
                        $saved = save_product_media($file);
                        if ($saved) {
                            $insertImg->execute([$id, $saved['filename'], $saved['media_type'], $nextOrder++]);
                        }
                    } catch (RuntimeException $e) {
                        $errors[] = $e->getMessage();
                    }
                }
            }
        }
    }
}

$categories = $db->query('SELECT id, name FROM categories ORDER BY sort_order')->fetchAll();
$products = $db->query(
    'SELECT p.*, c.name AS category_name,
            (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id AND pi.media_type = "image" ORDER BY pi.sort_order LIMIT 1) AS thumbnail
     FROM products p JOIN categories c ON c.id = p.category_id ORDER BY p.created_at DESC'
)->fetchAll();

$editProduct = null;
if (isset($_GET['edit']) && ctype_digit($_GET['edit'])) {
    $stmt = $db->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editProduct = $stmt->fetch() ?: null;
}
?>
<h1 class="admin-page-title">Products</h1>

<?php if ($notice): ?><div class="admin-notice success"><?= htmlspecialchars($notice) ?></div><?php endif; ?>
<?php foreach ($errors as $e): ?><div class="admin-notice error"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<div class="admin-columns">
  <form method="POST" enctype="multipart/form-data" class="admin-form">
    <h2><?= $editProduct ? 'Edit Product' : 'Add Product' ?></h2>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
    <?php if ($editProduct): ?><input type="hidden" name="id" value="<?= (int)$editProduct['id'] ?>"><?php endif; ?>

    <label>Name</label>
    <input name="name" required value="<?= htmlspecialchars($editProduct['name'] ?? '') ?>">

    <label>SKU</label>
    <input name="sku" required value="<?= htmlspecialchars($editProduct['sku'] ?? '') ?>">

    <label>Slug (optional — auto-generated from name)</label>
    <input name="slug" value="<?= htmlspecialchars($editProduct['slug'] ?? '') ?>">

    <label>Category</label>
    <select name="category_id" required>
      <option value="">Select...</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= $c['id'] ?>" <?= ($editProduct['category_id'] ?? null) == $c['id'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($c['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>

    <label>3D Model Type</label>
    <select name="model_type">
      <?php foreach (['ring','necklace','bracelet','watch','earrings','pendant'] as $mt): ?>
        <option value="<?= $mt ?>" <?= ($editProduct['model_type'] ?? 'ring') === $mt ? 'selected' : '' ?>><?= ucfirst($mt) ?></option>
      <?php endforeach; ?>
    </select>

    <div class="form-row">
      <div>
        <label>Price (USD)</label>
        <input type="number" step="0.01" name="price" required value="<?= htmlspecialchars((string)($editProduct['price'] ?? '')) ?>">
      </div>
      <div>
        <label>Compare-at Price</label>
        <input type="number" step="0.01" name="compare_price" value="<?= htmlspecialchars((string)($editProduct['compare_price'] ?? '')) ?>">
      </div>
      <div>
        <label>Stock</label>
        <input type="number" name="stock" value="<?= htmlspecialchars((string)($editProduct['stock'] ?? '0')) ?>">
      </div>
    </div>

    <div class="form-row">
      <div>
        <label>Metal</label>
        <input name="metal" value="<?= htmlspecialchars($editProduct['metal'] ?? '') ?>" placeholder="18k Gold">
      </div>
      <div>
        <label>Gemstone</label>
        <input name="gemstone" value="<?= htmlspecialchars($editProduct['gemstone'] ?? '') ?>" placeholder="VS1 Diamond">
      </div>
    </div>

    <label>Short Description</label>
    <input name="short_description" value="<?= htmlspecialchars($editProduct['short_description'] ?? '') ?>">

    <label>Full Description</label>
    <textarea name="description" rows="4"><?= htmlspecialchars($editProduct['description'] ?? '') ?></textarea>

    <div class="form-row checkboxes">
      <label><input type="checkbox" name="is_featured" <?= !empty($editProduct['is_featured']) ? 'checked' : '' ?>> Featured</label>
      <label><input type="checkbox" name="is_new" <?= !empty($editProduct['is_new']) ? 'checked' : '' ?>> New Arrival</label>
      <label><input type="checkbox" name="is_bestseller" <?= !empty($editProduct['is_bestseller']) ? 'checked' : '' ?>> Bestseller</label>
    </div>

    <label>Status</label>
    <select name="status">
      <?php foreach (['active','draft','archived'] as $s): ?>
        <option value="<?= $s ?>" <?= ($editProduct['status'] ?? 'active') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>

    <label>Product Photos &amp; Videos (JPG/PNG/WEBP up to 5MB, or MP4/WEBM/MOV up to 40MB)</label>
    <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime" multiple>

    <?php if ($editProduct):
        $imgStmt = $db->prepare('SELECT id, image_path, media_type FROM product_images WHERE product_id = ? ORDER BY sort_order');
        $imgStmt->execute([$editProduct['id']]);
        $existingImages = $imgStmt->fetchAll();
        if ($existingImages): ?>
      <div style="display:flex;flex-wrap:wrap;gap:10px;margin:14px 0;">
        <?php foreach ($existingImages as $img): ?>
          <div style="position:relative;width:72px;">
            <?php if ($img['media_type'] === 'video'): ?>
              <video src="../assets/uploads/products/<?= htmlspecialchars($img['image_path']) ?>" muted
                     style="width:72px;height:72px;object-fit:cover;border-radius:8px;border:1px solid rgba(212,175,55,.3);"></video>
              <span style="position:absolute;bottom:4px;left:4px;background:rgba(5,5,5,.75);color:var(--gold-soft);
                           font-size:9px;padding:2px 5px;border-radius:4px;text-transform:uppercase;">Video</span>
            <?php else: ?>
              <img src="../assets/uploads/products/<?= htmlspecialchars($img['image_path']) ?>" alt=""
                   style="width:72px;height:72px;object-fit:cover;border-radius:8px;border:1px solid rgba(212,175,55,.3);">
            <?php endif; ?>
            <a href="?edit=<?= $editProduct['id'] ?>&delete_image=<?= $img['id'] ?>" onclick="return confirm('Remove this file?');"
               style="position:absolute;top:-6px;right:-6px;background:#c65d5d;color:#fff;border-radius:50%;
                      width:20px;height:20px;display:flex;align-items:center;justify-content:center;font-size:12px;">×</a>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; endif; ?>

    <button type="submit"><?= $editProduct ? 'Save Changes' : 'Create Product' ?></button>
    <?php if ($editProduct): ?><a class="cancel-link" href="products.php">Cancel edit</a><?php endif; ?>
  </form>

  <div class="admin-list">
    <h2>All Products (<?= count($products) ?>)</h2>
    <table class="admin-table">
      <thead><tr><th></th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($products as $p): ?>
        <tr>
          <td>
            <?php if ($p['thumbnail']): ?>
              <img src="../assets/uploads/products/<?= htmlspecialchars($p['thumbnail']) ?>" alt=""
                   style="width:44px;height:44px;object-fit:cover;border-radius:6px;">
            <?php else: ?>
              <div style="width:44px;height:44px;border-radius:6px;background:#141210;display:flex;align-items:center;
                          justify-content:center;font-size:9px;color:var(--gold-soft);text-transform:uppercase;">3D</div>
            <?php endif; ?>
          </td>
          <td><?= htmlspecialchars($p['name']) ?><br><small><?= htmlspecialchars($p['sku']) ?></small></td>
          <td><?= htmlspecialchars($p['category_name']) ?></td>
          <td>$<?= number_format((float)$p['price'], 2) ?></td>
          <td><?= (int)$p['stock'] ?></td>
          <td><span class="badge badge-<?= htmlspecialchars($p['status']) ?>"><?= htmlspecialchars($p['status']) ?></span></td>
          <td class="row-actions">
            <a href="?edit=<?= $p['id'] ?>">Edit</a>
            <a href="?delete=<?= $p['id'] ?>" onclick="return confirm('Delete this product?');" class="danger">Delete</a>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$products): ?><tr><td colspan="7" class="empty-row">No products yet — add your first piece.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/includes/layout-bottom.php'; ?>
