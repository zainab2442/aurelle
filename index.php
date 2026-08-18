<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/db.php';

$db = get_db();
$featuredProducts = $db->query(
    "SELECT p.id, p.name, p.slug, p.price, p.model_type, p.is_new, c.name AS category_name,
            (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id AND pi.media_type = 'image' ORDER BY pi.sort_order LIMIT 1) AS thumbnail
     FROM products p JOIN categories c ON c.id = p.category_id
     WHERE p.is_featured = 1 AND p.status = 'active'
     ORDER BY p.created_at DESC LIMIT 8"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Aurelle House — Fine Jewelry, Reimagined</title>
<meta name="description" content="Aurelle House: cinematic, hand-finished fine jewelry — engagement rings, necklaces, bracelets, and timepieces.">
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
<script src="https://cdnjs.cloudflare.com/ajax/libs/Swiper/11.1.4/swiper-bundle.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/Swiper/11.1.4/swiper-bundle.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/vanilla-tilt/1.8.1/vanilla-tilt.min.js"></script>
</head>
<body>

<div class="loader">
  <div class="loader-mark">Aurelle <span style="color:var(--gold);">House</span></div>
  <div class="loader-bar"></div>
</div>

<nav class="site-nav">
  <a href="index.php" class="logo">Aurelle <span>House</span></a>
  <ul class="nav-links">
    <li><a href="shop.php">Collections</a></li>
    <li><a href="shop.php?category=engagement-rings">Engagement</a></li>
    <li><a href="shop.php?category=luxury-watches">Watches</a></li>
    <li><a href="index.php#story">The House</a></li>
    <li><a href="index.php#contact">Contact</a></li>
  </ul>
  <div class="nav-icons">
    <button class="nav-icon-btn" title="Wishlist">♡</button>
    <a class="nav-icon-btn" href="cart.html" title="Bag">
      🛍<span class="cart-count" style="display:none;">0</span>
    </a>
    <button class="nav-mobile-toggle">☰</button>
  </div>
</nav>

<!-- ================= HERO ================= -->
<header class="hero">
  <div id="hero-canvas"></div>
  <div class="hero-vignette"></div>
  <div class="hero-content">
    <div class="hero-copy">
      <span class="eyebrow">The 2026 Collection</span>
      <h1>Light, <em class="italic-accent">cast</em> in gold.</h1>
      <p>Each piece at Aurelle House is designed in-studio and finished by hand — a quiet kind of luxury, built to outlast trend.</p>
      <div style="display:flex;gap:16px;flex-wrap:wrap;">
        <a href="shop.php" class="btn btn-gold">Explore the Collection</a>
        <a href="index.php#story" class="btn btn-ghost">Our Story</a>
      </div>
    </div>
    <div class="hero-scroll-hint">Scroll</div>
  </div>
</header>

<!-- ================= COLLECTIONS RAIL ================= -->
<section class="rail-outer">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Shop by Category</span>
      <h2>Five houses of craft, one standard.</h2>
    </div>
  </div>
  <div class="wrap">
    <div class="rail">
      <a class="rail-card reveal" href="shop.php?category=engagement-rings">
        <img src="https://images.unsplash.com/photo-1605100804763-247f67b3557e?q=80&w=800&auto=format&fit=crop" alt="Engagement rings">
        <div class="rail-card-overlay"><span class="cat-count">Bridal</span><h3>Engagement Rings</h3></div>
      </a>
      <a class="rail-card reveal" href="shop.php?category=necklaces">
        <img src="https://images.unsplash.com/photo-1599643478518-a784e5dc4c8f?q=80&w=800&auto=format&fit=crop" alt="Necklaces">
        <div class="rail-card-overlay"><span class="cat-count">Signature</span><h3>Necklaces</h3></div>
      </a>
      <a class="rail-card reveal" href="shop.php?category=bracelets">
        <img src="https://images.unsplash.com/photo-1611591437281-460bfbe1220a?q=80&w=800&auto=format&fit=crop" alt="Bracelets">
        <div class="rail-card-overlay"><span class="cat-count">Everyday</span><h3>Bracelets</h3></div>
      </a>
      <a class="rail-card reveal" href="shop.php?category=luxury-watches">
        <img src="https://images.unsplash.com/photo-1524805444758-089113d48a6d?q=80&w=800&auto=format&fit=crop" alt="Luxury watches">
        <div class="rail-card-overlay"><span class="cat-count">Timepieces</span><h3>Luxury Watches</h3></div>
      </a>
      <a class="rail-card reveal" href="shop.php?category=earrings">
        <img src="https://images.unsplash.com/photo-1535632066927-ab7c9ab60908?q=80&w=800&auto=format&fit=crop" alt="Earrings">
        <div class="rail-card-overlay"><span class="cat-count">Statement</span><h3>Earrings</h3></div>
      </a>
    </div>
  </div>
</section>

<!-- ================= SPOTLIGHT ================= -->
<section>
  <div class="wrap spotlight">
    <div class="spotlight-viewer glass reveal" data-jewel="ring" data-distance="3.2"></div>
    <div class="spotlight-copy reveal">
      <span class="eyebrow">The Signature Piece</span>
      <h2 style="margin:16px 0;">The Solitaire, remade.</h2>
      <p class="price-tag">From $4,200</p>
      <ul class="spotlight-feature-list">
        <li>Recycled 18k gold band</li>
        <li>Lab-grown VS1 center stone</li>
        <li>Hand-set micro pavé</li>
        <li>Lifetime resizing included</li>
      </ul>
      <a href="shop.php?category=engagement-rings" class="btn btn-gold">View the Ring</a>
    </div>
  </div>
</section>

<!-- ================= FEATURED PRODUCTS ================= -->
<section>
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Featured</span>
      <h2>New arrivals this season.</h2>
    </div>
    <?php if (!$featuredProducts): ?>
      <p style="color:var(--ink-dim);">Add products marked "Featured" in the admin panel to showcase them here.</p>
    <?php else: ?>
      <div class="product-grid" id="featured-grid">
        <?php foreach ($featuredProducts as $p): ?>
          <a class="product-card reveal" href="product.php?slug=<?= urlencode($p['slug']) ?>">
            <div class="product-card-media">
              <?php if ($p['is_new']): ?><span class="product-tag">New</span><?php endif; ?>
              <?php if ($p['thumbnail']): ?>
                <img src="assets/uploads/products/<?= htmlspecialchars($p['thumbnail']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" loading="lazy" style="width:100%;height:100%;object-fit:cover;">
              <?php else: ?>
                <div data-jewel="<?= htmlspecialchars($p['model_type']) ?>" style="width:100%;height:100%;"></div>
              <?php endif; ?>
            </div>
            <div class="product-card-info">
              <span class="cat"><?= htmlspecialchars($p['category_name']) ?></span>
              <h3><?= htmlspecialchars($p['name']) ?></h3>
              <span class="price">$<?= number_format((float)$p['price'], 0) ?></span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- ================= VIRTUAL TRY-ON TEASER ================= -->
<section>
  <div class="wrap">
    <div class="glass-strong reveal" style="border-radius:var(--radius-lg);padding:70px;display:grid;grid-template-columns:1fr 1fr;gap:50px;align-items:center;">
      <div>
        <span class="eyebrow">Virtual Try-On</span>
        <h2 style="margin:16px 0 20px;">See it on, before it arrives.</h2>
        <p style="margin-bottom:28px;">Preview rings, necklaces, and watches on a hand or neck model before you buy — visit any product page to try it.</p>
        <a href="shop.php" class="btn btn-ghost">Browse Try-On Ready Pieces</a>
      </div>
      <div class="spotlight-viewer" data-jewel="necklace" data-distance="4" style="height:340px;border-radius:var(--radius-md);"></div>
    </div>
  </div>
</section>

<!-- ================= TESTIMONIALS ================= -->
<section id="story">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">In Their Words</span>
      <h2>Worn for the moments that matter.</h2>
    </div>
    <div class="swiper testimonial-swiper reveal">
      <div class="swiper-wrapper">
        <div class="swiper-slide">
          <div class="testimonial-card glass">
            <div><div class="stars">★★★★★</div><p class="testimonial-quote">The ring arrived exactly as rendered — better, even, in person. The proposal went perfectly.</p></div>
            <div class="testimonial-name">— Priya, Lahore</div>
          </div>
        </div>
        <div class="swiper-slide">
          <div class="testimonial-card glass">
            <div><div class="stars">★★★★★</div><p class="testimonial-quote">Packaging alone felt like a gift. The necklace has become an everyday piece I never take off.</p></div>
            <div class="testimonial-name">— Sana, Karachi</div>
          </div>
        </div>
        <div class="swiper-slide">
          <div class="testimonial-card glass">
            <div><div class="stars">★★★★★</div><p class="testimonial-quote">Ordered a watch as an anniversary gift. Customer care over WhatsApp made the whole thing effortless.</p></div>
            <div class="testimonial-name">— Bilal, Islamabad</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ================= INSTAGRAM GALLERY ================= -->
<section style="padding-top:0;">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">@AurelleHouse</span>
      <h2>Follow the atelier.</h2>
    </div>
  </div>
  <div class="insta-grid">
    <div class="insta-tile"><img src="https://images.unsplash.com/photo-1515562141207-7a88fb7ce338?q=80&w=400&auto=format&fit=crop" alt=""></div>
    <div class="insta-tile"><img src="https://images.unsplash.com/photo-1601121141461-9d6647bca1ed?q=80&w=400&auto=format&fit=crop" alt=""></div>
    <div class="insta-tile"><img src="https://images.unsplash.com/photo-1611591437281-460bfbe1220a?q=80&w=400&auto=format&fit=crop" alt=""></div>
    <div class="insta-tile"><img src="https://images.unsplash.com/photo-1599643478518-a784e5dc4c8f?q=80&w=400&auto=format&fit=crop" alt=""></div>
    <div class="insta-tile"><img src="https://images.unsplash.com/photo-1605100804763-247f67b3557e?q=80&w=400&auto=format&fit=crop" alt=""></div>
    <div class="insta-tile"><img src="https://images.unsplash.com/photo-1535632066927-ab7c9ab60908?q=80&w=400&auto=format&fit=crop" alt=""></div>
  </div>
</section>

<!-- ================= NEWSLETTER ================= -->
<section>
  <div class="wrap">
    <div class="newsletter-band reveal">
      <span class="eyebrow" style="justify-content:center;">Stay Close</span>
      <h2 style="margin:16px 0;">Private previews, before anyone else.</h2>
      <form class="newsletter-form">
        <input type="email" placeholder="Your email address" required>
        <button type="submit" class="btn btn-gold">Subscribe</button>
      </form>
    </div>
  </div>
</section>

<!-- ================= FOOTER ================= -->
<footer id="contact">
  <div class="wrap">
    <div class="footer-grid">
      <div>
        <div class="logo" style="margin-bottom:16px;">Aurelle <span>House</span></div>
        <p style="max-width:280px;">Fine jewelry designed in-studio and finished by hand — quiet luxury, made to last.</p>
        <div class="footer-social">
          <a href="#" aria-label="Instagram">IG</a>
          <a href="#" aria-label="Facebook">FB</a>
          <a href="https://wa.me/10000000000" aria-label="WhatsApp">WA</a>
        </div>
      </div>
      <div>
        <h4>Shop</h4>
        <ul>
          <li><a href="shop.php?category=engagement-rings">Engagement Rings</a></li>
          <li><a href="shop.php?category=necklaces">Necklaces</a></li>
          <li><a href="shop.php?category=luxury-watches">Watches</a></li>
          <li><a href="shop.php">All Collections</a></li>
        </ul>
      </div>
      <div>
        <h4>Support</h4>
        <ul>
          <li><a href="cart.html">Your Bag</a></li>
          <li><a href="#">Shipping &amp; Returns</a></li>
          <li><a href="#">Ring Sizing Guide</a></li>
          <li><a href="#">Contact Concierge</a></li>
        </ul>
      </div>
      <div>
        <h4>Contact</h4>
        <ul>
          <li>concierge@aurellehouse.com</li>
          <li>+1 (000) 000-0000</li>
          <li>By appointment only</li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© 2026 Aurelle House. All rights reserved.</span>
      <span>Crafted with care, not mass-produced.</span>
    </div>
  </div>
</footer>

<a class="whatsapp-float" href="https://wa.me/10000000000" target="_blank" rel="noopener" title="Chat on WhatsApp">
  <svg width="28" height="28" viewBox="0 0 24 24" fill="white"><path d="M17.5 14.4c-.3-.1-1.7-.8-2-1-.3-.1-.5-.1-.7.1-.2.3-.7 1-.9 1.2-.2.2-.3.2-.6.1-.3-.1-1.3-.5-2.4-1.5-.9-.8-1.5-1.8-1.7-2.1-.2-.3 0-.5.1-.6.1-.1.3-.3.4-.5.1-.1.2-.3.3-.5.1-.2 0-.4 0-.5C10 9 9.3 7.6 9 7c-.1-.5-.4-.4-.6-.4h-.5c-.2 0-.5.1-.7.3-.2.3-1 1-1 2.4s1 2.8 1.1 3c.1.2 2 3.1 4.9 4.3.7.3 1.2.5 1.6.6.7.2 1.3.2 1.8.1.5-.1 1.7-.7 1.9-1.4.2-.7.2-1.2.2-1.4-.1-.1-.3-.2-.6-.3z"/><path d="M12 2C6.5 2 2 6.5 2 12c0 1.9.5 3.6 1.4 5.1L2 22l5.1-1.3c1.4.8 3.1 1.3 4.9 1.3 5.5 0 10-4.5 10-10S17.5 2 12 2zm0 18.2c-1.6 0-3.1-.4-4.4-1.2l-.3-.2-3.2.8.9-3.1-.2-.3C4 14.8 3.6 13.4 3.6 12 3.6 7.4 7.4 3.6 12 3.6S20.4 7.4 20.4 12 16.6 20.2 12 20.2z"/></svg>
</a>

<script type="module" src="assets/js/main.js"></script>
<script>
  window.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.rail-card').forEach((el) => { if (window.VanillaTilt) VanillaTilt.init(el, { max: 6, speed: 400, glare: true, 'max-glare': 0.15 }); });
    if (window.Swiper) {
      new Swiper('.testimonial-swiper', {
        slidesPerView: 1, spaceBetween: 24, loop: true,
        autoplay: { delay: 4500 },
        breakpoints: { 800: { slidesPerView: 3 } },
      });
    }
  });
</script>
<script type="module">
  import { createJewelryScene } from './assets/js/three-scene.js';
  document.querySelectorAll('#featured-grid [data-jewel]').forEach((el) => {
    createJewelryScene(el, { type: el.dataset.jewel, autoRotate: true, interactive: false, cameraDistance: 3.6, bloom: false });
  });
</script>
</body>
</html>
