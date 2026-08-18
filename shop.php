<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/db.php';

$db = get_db();

$category = trim((string)($_GET['category'] ?? ''));
$search   = trim((string)($_GET['q'] ?? ''));
$sort     = (string)($_GET['sort'] ?? 'newest');
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 12;

$where = ['p.status = "active"'];
$params = [];

if ($category !== '') {
    $where[] = 'c.slug = ?';
    $params[] = $category;
}
if ($search !== '') {
    $where[] = '(p.name LIKE ? OR p.gemstone LIKE ? OR p.metal LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}

$orderBy = match ($sort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'name'       => 'p.name ASC',
    default      => 'p.created_at DESC',
};

$whereSql = implode(' AND ', $where);

$countStmt = $db->prepare("SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id WHERE $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$offset = ($page - 1) * $perPage;

$sql = "SELECT p.id, p.name, p.slug, p.price, p.compare_price, p.model_type, p.is_new, p.is_bestseller,
               c.name AS category_name,
               (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id AND pi.media_type = 'image' ORDER BY pi.sort_order LIMIT 1) AS thumbnail
        FROM products p JOIN categories c ON c.id = p.category_id
        WHERE $whereSql ORDER BY $orderBy LIMIT $perPage OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $db->query('SELECT name, slug FROM categories ORDER BY sort_order')->fetchAll();

function qs(array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
    return htmlspecialchars('shop.php?' . http_build_query($params));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Shop the Collection — Aurelle House</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;1,500&family=Jost:wght@300;400;500&family=Inter:wght@500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
<script type="importmap">
{
  "imports": {
    "three": "https://unpkg.com/three@0.164.1/build/three.module.js",
    "three/addons/": "https://unpkg.com/three@0.164.1/examples/jsm/",
    "gsap": "https://esm.sh/gsap@3.12.5",
    "gsap/ScrollTrigger": "https://esm.sh/gsap@3.12.5/ScrollTrigger",
    "lenis": "https://esm.sh/lenis@1.1.13"
  }
}
</script>
</head>
<body>

<nav class="site-nav scrolled">
  <a href="index.php" class="logo">Aurelle <span>House</span></a>
  <ul class="nav-links">
    <li><a href="shop.php">Collections</a></li>
    <li><a href="shop.php?category=engagement-rings">Engagement</a></li>
    <li><a href="shop.php?category=luxury-watches">Watches</a></li>
    <li><a href="index.php#contact">Contact</a></li>
  </ul>
  <div class="nav-icons">
    <a class="nav-icon-btn" href="cart.html" title="Bag">🛍<span class="cart-count" style="display:none;">0</span></a>
    <button class="nav-mobile-toggle">☰</button>
  </div>
</nav>

<section class="page-hero">
  <div class="wrap">
    <span class="eyebrow">The Full Collection</span>
    <h1 style="margin-top:16px;">Every piece, one <em class="italic-accent">standard</em>.</h1>
  </div>
</section>

<section style="padding-top:0;">
  <div class="wrap">
    <div class="filter-bar">
      <div class="filter-chips">
        <a class="chip <?= $category === '' ? 'active' : '' ?>" href="<?= qs(['category' => '', 'page' => 1]) ?>">All</a>
        <?php foreach ($categories as $c): ?>
          <a class="chip <?= $category === $c['slug'] ? 'active' : '' ?>" href="<?= qs(['category' => $c['slug'], 'page' => 1]) ?>">
            <?= htmlspecialchars($c['name']) ?>
          </a>
        <?php endforeach; ?>
      </div>
      <div style="display:flex;gap:12px;flex-wrap:wrap;">
        <form method="GET" style="display:flex;gap:8px;">
          <input type="hidden" name="category" value="<?= htmlspecialchars($category) ?>">
          <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
          <input class="select-sort" style="min-width:200px;" type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search pieces…">
          <button class="btn btn-ghost btn-sm" type="submit">Search</button>
        </form>
        <form method="GET">
          <input type="hidden" name="category" value="<?= htmlspecialchars($category) ?>">
          <input type="hidden" name="q" value="<?= htmlspecialchars($search) ?>">
          <select class="select-sort" name="sort" onchange="this.form.submit()">
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
            <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name A–Z</option>
          </select>
        </form>
      </div>
    </div>

    <?php if (!$products): ?>
      <p style="color:var(--ink-dim);padding:40px 0;">No pieces match your search yet — try another filter.</p>
    <?php else: ?>
      <div class="product-grid">
        <?php foreach ($products as $p): ?>
          <a class="product-card" href="product.php?slug=<?= urlencode($p['slug']) ?>">
            <div class="product-card-media">
              <?php if ($p['is_new']): ?><span class="product-tag">New</span>
              <?php elseif ($p['is_bestseller']): ?><span class="product-tag">Bestseller</span><?php endif; ?>
              <?php if ($p['thumbnail']): ?>
                <img src="assets/uploads/products/<?= htmlspecialchars($p['thumbnail']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" loading="lazy">
              <?php else: ?>
                <div data-jewel="<?= htmlspecialchars($p['model_type']) ?>" data-autorotate="true" data-distance="3.6" style="width:100%;height:100%;"></div>
              <?php endif; ?>
            </div>
            <div class="product-card-info">
              <span class="cat"><?= htmlspecialchars($p['category_name']) ?></span>
              <h3><?= htmlspecialchars($p['name']) ?></h3>
              <div class="price-row">
                <span class="price">$<?= number_format((float)$p['price'], 0) ?></span>
                <?php if ($p['compare_price']): ?><span class="price-compare">$<?= number_format((float)$p['compare_price'], 0) ?></span><?php endif; ?>
              </div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>

      <?php if ($totalPages > 1): ?>
        <div style="display:flex;gap:10px;justify-content:center;margin-top:50px;">
          <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a class="chip <?= $i === $page ? 'active' : '' ?>" href="<?= qs(['page' => $i]) ?>"><?= $i ?></a>
          <?php endfor; ?>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<footer>
  <div class="wrap">
    <div class="footer-grid">
      <div><div class="logo" style="margin-bottom:16px;">Aurelle <span>House</span></div><p style="max-width:280px;">Fine jewelry designed in-studio and finished by hand.</p></div>
      <div><h4>Shop</h4><ul><li><a href="shop.php">All Collections</a></li></ul></div>
      <div><h4>Support</h4><ul><li><a href="cart.html">Your Bag</a></li></ul></div>
      <div><h4>Contact</h4><ul><li>concierge@aurellehouse.com</li></ul></div>
    </div>
    <div class="footer-bottom"><span>© 2026 Aurelle House.</span></div>
  </div>
</footer>

<a class="whatsapp-float" href="https://wa.me/10000000000" target="_blank" rel="noopener" title="Chat on WhatsApp">
  <svg width="28" height="28" viewBox="0 0 24 24" fill="white"><path d="M17.5 14.4c-.3-.1-1.7-.8-2-1-.3-.1-.5-.1-.7.1-.2.3-.7 1-.9 1.2-.2.2-.3.2-.6.1-.3-.1-1.3-.5-2.4-1.5-.9-.8-1.5-1.8-1.7-2.1-.2-.3 0-.5.1-.6.1-.1.3-.3.4-.5.1-.1.2-.3.3-.5.1-.2 0-.4 0-.5C10 9 9.3 7.6 9 7c-.1-.5-.4-.4-.6-.4h-.5c-.2 0-.5.1-.7.3-.2.3-1 1-1 2.4s1 2.8 1.1 3c.1.2 2 3.1 4.9 4.3.7.3 1.2.5 1.6.6.7.2 1.3.2 1.8.1.5-.1 1.7-.7 1.9-1.4.2-.7.2-1.2.2-1.4-.1-.1-.3-.2-.6-.3z"/><path d="M12 2C6.5 2 2 6.5 2 12c0 1.9.5 3.6 1.4 5.1L2 22l5.1-1.3c1.4.8 3.1 1.3 4.9 1.3 5.5 0 10-4.5 10-10S17.5 2 12 2zm0 18.2c-1.6 0-3.1-.4-4.4-1.2l-.3-.2-3.2.8.9-3.1-.2-.3C4 14.8 3.6 13.4 3.6 12 3.6 7.4 7.4 3.6 12 3.6S20.4 7.4 20.4 12 16.6 20.2 12 20.2z"/></svg>
</a>

<script type="module" src="assets/js/main.js"></script>
</body>
</html>
