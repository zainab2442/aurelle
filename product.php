<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/db.php';

$db = get_db();
$slug = trim((string)($_GET['slug'] ?? ''));

$stmt = $db->prepare(
    'SELECT p.*, c.name AS category_name FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.slug = ? AND p.status = "active" LIMIT 1'
);
$stmt->execute([$slug]);
$p = $stmt->fetch();

if (!$p) {
    http_response_code(404);
}

if ($p) {
    $mediaStmt = $db->prepare('SELECT id, image_path, media_type FROM product_images WHERE product_id = ? ORDER BY sort_order');
    $mediaStmt->execute([$p['id']]);
    $media = $mediaStmt->fetchAll();

    $reviewStmt = $db->prepare('SELECT reviewer_name, rating, comment FROM reviews WHERE product_id = ? AND status = "approved" ORDER BY created_at DESC LIMIT 20');
    $reviewStmt->execute([$p['id']]);
    $reviews = $reviewStmt->fetchAll();

    $ratingStmt = $db->prepare('SELECT AVG(rating) avg_rating, COUNT(*) total FROM reviews WHERE product_id = ? AND status = "approved"');
    $ratingStmt->execute([$p['id']]);
    $ratingData = $ratingStmt->fetch();
    $avgRating = $ratingData['total'] > 0 ? round((float)$ratingData['avg_rating'], 1) : 0;
    $reviewCount = (int)$ratingData['total'];

    $relatedStmt = $db->prepare(
        "SELECT id, name, slug, price, model_type,
                (SELECT image_path FROM product_images pi WHERE pi.product_id = products.id AND pi.media_type = 'image' ORDER BY pi.sort_order LIMIT 1) AS thumbnail
         FROM products WHERE category_id = ? AND id != ? AND status = 'active' LIMIT 4"
    );
    $relatedStmt->execute([$p['category_id'], $p['id']]);
    $related = $relatedStmt->fetchAll();
}

function stars(float $rating): string
{
    $full = (int)round($rating);
    return str_repeat('★', $full) . str_repeat('☆', 5 - $full);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= $p ? htmlspecialchars($p['name']) . ' — Aurelle House' : 'Product Not Found — Aurelle House' ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;1,500&family=Jost:wght@300;400;500&family=Inter:wght@500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/admin.css">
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
    <li><a href="index.php#contact">Contact</a></li>
  </ul>
  <div class="nav-icons">
    <a class="nav-icon-btn" href="cart.html" title="Bag">🛍<span class="cart-count" style="display:none;">0</span></a>
    <button class="nav-mobile-toggle">☰</button>
  </div>
</nav>

<section class="page-hero" style="padding-bottom:0;">
<div class="wrap">

<?php if (!$p): ?>
  <p style="padding:60px 0;">This piece could not be found. <a href="shop.php" style="color:var(--gold-soft);">Browse the collection →</a></p>
<?php else: ?>

  <div class="spotlight" style="align-items:flex-start;">
    <?php if ($media): ?>
      <div class="glass" style="height:560px;padding:16px;display:flex;flex-direction:column;gap:12px;">
        <div id="main-media" style="flex:1;border-radius:14px;overflow:hidden;background:#0a0a0a;">
          <?php $first = $media[0]; ?>
          <?php if ($first['media_type'] === 'video'): ?>
            <video src="assets/uploads/products/<?= htmlspecialchars($first['image_path']) ?>" controls playsinline style="width:100%;height:100%;object-fit:cover;"></video>
          <?php else: ?>
            <img src="assets/uploads/products/<?= htmlspecialchars($first['image_path']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" style="width:100%;height:100%;object-fit:cover;">
          <?php endif; ?>
        </div>
        <?php if (count($media) > 1): ?>
          <div style="display:flex;gap:8px;align-items:center;overflow-x:auto;">
            <?php foreach ($media as $i => $item): ?>
              <button class="thumb-btn" data-index="<?= $i ?>" data-type="<?= $item['media_type'] ?>" data-src="assets/uploads/products/<?= htmlspecialchars($item['image_path']) ?>"
                      style="position:relative;width:56px;height:56px;border-radius:8px;overflow:hidden;
                             border:1px solid <?= $i === 0 ? 'var(--gold)' : 'rgba(255,255,255,.15)' ?>;padding:0;cursor:pointer;flex-shrink:0;background:#0a0a0a;">
                <?php if ($item['media_type'] === 'video'): ?>
                  <video src="assets/uploads/products/<?= htmlspecialchars($item['image_path']) ?>" muted style="width:100%;height:100%;object-fit:cover;"></video>
                  <span style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#fff;font-size:16px;">▶</span>
                <?php else: ?>
                  <img src="assets/uploads/products/<?= htmlspecialchars($item['image_path']) ?>" style="width:100%;height:100%;object-fit:cover;">
                <?php endif; ?>
              </button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="spotlight-viewer glass" id="product-viewer" data-jewel="<?= htmlspecialchars($p['model_type']) ?>" style="height:560px;"></div>
    <?php endif; ?>

    <div class="spotlight-copy">
      <span class="eyebrow"><?= htmlspecialchars($p['category_name']) ?></span>
      <h1 style="font-size:clamp(30px,4vw,46px);margin:16px 0 10px;"><?= htmlspecialchars($p['name']) ?></h1>
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:16px;">
        <span style="color:var(--gold);"><?= stars($avgRating) ?></span>
        <span style="color:var(--ink-dim);font-size:13px;"><?= $reviewCount ?> review<?= $reviewCount === 1 ? '' : 's' ?></span>
      </div>
      <p class="price-tag">
        $<?= number_format((float)$p['price'], 0) ?>
        <?php if ($p['compare_price']): ?><span class="price-compare" style="font-size:20px;">$<?= number_format((float)$p['compare_price'], 0) ?></span><?php endif; ?>
      </p>
      <p><?= htmlspecialchars($p['short_description'] ?? '') ?></p>
      <ul class="spotlight-feature-list">
        <?php if ($p['metal']): ?><li><?= htmlspecialchars($p['metal']) ?></li><?php endif; ?>
        <?php if ($p['gemstone']): ?><li><?= htmlspecialchars($p['gemstone']) ?></li><?php endif; ?>
        <li><?= $p['stock'] > 0 ? (int)$p['stock'] . ' in stock — ships in 3–5 days' : 'Made to order — ships in 2–3 weeks' ?></li>
      </ul>
      <div style="display:flex;align-items:center;gap:16px;margin-bottom:26px;">
        <div class="qty-stepper">
          <button id="qty-minus" type="button">−</button>
          <span id="quantity" data-value="1">1</span>
          <button id="qty-plus" type="button">+</button>
        </div>
        <button class="btn btn-gold" data-add-to-cart="<?= (int)$p['id'] ?>">Add to Bag</button>
      </div>
      <div style="display:flex;gap:12px;flex-wrap:wrap;">
        <a class="btn btn-ghost btn-sm" href="https://wa.me/10000000000?text=<?= urlencode("I'm interested in " . $p['name']) ?>" target="_blank" rel="noopener">Order via WhatsApp</a>
      </div>
    </div>
  </div>

  <div style="margin-top:90px;">
    <h2 style="margin-bottom:24px;">The Details</h2>
    <p style="max-width:720px;"><?= nl2br(htmlspecialchars($p['description'] ?: 'A house-original design, cast and finished by hand.')) ?></p>
  </div>

  <div style="margin-top:80px;">
    <h2 style="margin-bottom:30px;">Reviews</h2>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:20px;margin-bottom:50px;">
      <?php if ($reviews): foreach ($reviews as $r): ?>
        <div class="testimonial-card glass">
          <div>
            <div class="stars"><?= stars((float)$r['rating']) ?></div>
            <p class="testimonial-quote" style="font-size:15px;"><?= htmlspecialchars($r['comment'] ?? '') ?></p>
          </div>
          <div class="testimonial-name"><?= htmlspecialchars($r['reviewer_name']) ?></div>
        </div>
      <?php endforeach; else: ?>
        <p style="color:var(--ink-dim);">Be the first to review this piece.</p>
      <?php endif; ?>
    </div>

    <form id="review-form" class="admin-form" style="max-width:480px;">
      <h2>Write a Review</h2>
      <div class="star-input" id="star-input">
        <?php for ($n = 1; $n <= 5; $n++): ?><span data-star="<?= $n ?>">★</span><?php endfor; ?>
      </div>
      <input type="hidden" id="rating-value" value="0">
      <label>Your Name</label>
      <input id="review-name" required>
      <label>Comment</label>
      <textarea id="review-comment" rows="3"></textarea>
      <button type="submit">Submit Review</button>
    </form>
  </div>

  <?php if ($related): ?>
    <div style="margin-top:100px;">
      <h2 style="margin-bottom:30px;">You May Also Love</h2>
      <div class="product-grid">
        <?php foreach ($related as $r): ?>
          <a class="product-card" href="product.php?slug=<?= urlencode($r['slug']) ?>">
            <div class="product-card-media">
              <?php if ($r['thumbnail']): ?>
                <img src="assets/uploads/products/<?= htmlspecialchars($r['thumbnail']) ?>" alt="<?= htmlspecialchars($r['name']) ?>" loading="lazy" style="width:100%;height:100%;object-fit:cover;">
              <?php else: ?>
                <div data-jewel="<?= htmlspecialchars($r['model_type']) ?>" style="width:100%;height:100%;"></div>
              <?php endif; ?>
            </div>
            <div class="product-card-info"><h3><?= htmlspecialchars($r['name']) ?></h3><span class="price">$<?= number_format((float)$r['price'], 0) ?></span></div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

<?php endif; ?>
</div>
</section>

<div style="height:100px;"></div>

<footer>
  <div class="wrap">
    <div class="footer-grid">
      <div><div class="logo" style="margin-bottom:16px;">Aurelle <span>House</span></div></div>
      <div><h4>Shop</h4><ul><li><a href="shop.php">All Collections</a></li></ul></div>
      <div><h4>Support</h4><ul><li><a href="cart.html">Your Bag</a></li></ul></div>
      <div><h4>Contact</h4><ul><li>concierge@aurellehouse.com</li></ul></div>
    </div>
    <div class="footer-bottom"><span>© 2026 Aurelle House.</span></div>
  </div>
</footer>

<script type="module" src="assets/js/main.js"></script>
<?php if ($p): ?>
<script type="module">
  import { createJewelryScene } from './assets/js/three-scene.js';

  // Thumbnail clicks swap the main media panel — plain JS enhancement, page already works without it.
  document.querySelectorAll('.thumb-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const main = document.querySelector('#main-media');
      const src = btn.dataset.src;
      main.innerHTML = btn.dataset.type === 'video'
        ? `<video src="${src}" controls playsinline style="width:100%;height:100%;object-fit:cover;"></video>`
        : `<img src="${src}" alt="" style="width:100%;height:100%;object-fit:cover;">`;
      document.querySelectorAll('.thumb-btn').forEach((b) => (b.style.borderColor = 'rgba(255,255,255,.15)'));
      btn.style.borderColor = 'var(--gold)';
    });
  });

  // Quantity stepper
  const qtyEl = document.querySelector('#quantity');
  document.querySelector('#qty-plus')?.addEventListener('click', () => { qtyEl.textContent = parseInt(qtyEl.textContent, 10) + 1; });
  document.querySelector('#qty-minus')?.addEventListener('click', () => { qtyEl.textContent = Math.max(1, parseInt(qtyEl.textContent, 10) - 1); });

  // Star rating input
  const starInput = document.querySelector('#star-input');
  starInput?.querySelectorAll('span').forEach((star) => {
    star.addEventListener('click', () => {
      const val = parseInt(star.dataset.star, 10);
      document.querySelector('#rating-value').value = val;
      starInput.querySelectorAll('span').forEach((s) => s.classList.toggle('active', parseInt(s.dataset.star, 10) <= val));
    });
  });

  // Review submission
  document.querySelector('#review-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const rating = parseInt(document.querySelector('#rating-value').value, 10);
    const name = document.querySelector('#review-name').value.trim();
    const comment = document.querySelector('#review-comment').value.trim();
    if (!rating || !name) { window.showToast('Add your name and a star rating.'); return; }
    const res = await fetch('api/reviews.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ product_id: <?= (int)$p['id'] ?>, name, rating, comment }),
    });
    const result = await res.json();
    window.showToast(result.message);
    if (result.success) e.target.reset();
  });

  // 3D viewer only when there are no uploaded photos/videos.
  const viewer = document.querySelector('#product-viewer');
  if (viewer) createJewelryScene(viewer, { type: viewer.dataset.jewel, autoRotate: true, interactive: true, cameraDistance: 3.2 });
  document.querySelectorAll('[data-jewel]:not(#product-viewer)').forEach((el) => {
    createJewelryScene(el, { type: el.dataset.jewel, autoRotate: true, interactive: false, cameraDistance: 3.6, bloom: false });
  });
</script>
<?php endif; ?>
</body>
</html>
