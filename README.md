# Aurelle House — Luxury Jewelry Website

A cinematic jewelry storefront: HTML/CSS/JS + Three.js on the front end,
PHP 8 + MySQL on the back end. No build step — open the HTML files
straight from a PHP-enabled web server.

## Important: pages are now server-rendered (`.php`, not `.html`)

`index.html`, `shop.html`, and `product.html` were replaced with `index.php`,
`shop.php`, and `product.php`. Product data now comes straight from the
database via PHP — no JavaScript `fetch()` call is needed just to *see*
products. This was a deliberate fix: on some setups, the browser couldn't run
the JS module scripts (blocked CDN, browser extension, cache, etc.), which
made the storefront look completely empty with no error at all. Static photos
now render as plain `<img>`/`<video>` tags straight from PHP, so they always
show. The Three.js 3D viewer, cart, and animations remain JavaScript
enhancements on top — if for any reason a script fails to load, the site
still shows real products and prices, just without the 3D spin.

**Visit `index.php` (not `index.html`), `shop.php`, and `product.php`.**
`cart.html` and `checkout.html` are unchanged (they need session-based cart
state, which is fine to keep client-driven).

## What's actually in here

**Frontend (fully working, no server needed to view the design):**
- `index.html` — cinematic hero with a real rotating Three.js diamond ring (gold PBR
  material, bloom, mouse-parallax camera), collections rail, featured products,
  testimonials (Swiper), Instagram-style gallery, newsletter band
- `shop.html` — product grid pulled live from the database, category filters, search, sort
- `product.html` — product detail with its own 3D viewer, reviews, star-rating form, related items
- `cart.html` / `checkout.html` — real session-backed cart, coupon codes, order placement
- Glassmorphism, GSAP + ScrollTrigger reveals, Lenis smooth scroll, VanillaTilt hover, custom cursor glow, floating gold particles

**Backend (fully working against a real MySQL database):**
- `database/schema.sql` — full schema + seed categories/products + a default admin account
- `config/db.php` — PDO connection (prepared statements everywhere, no raw SQL concatenation)
- `admin/` — session-based admin login (bcrypt + CSRF tokens), dashboard with live stats,
  full CRUD for products/categories/coupons, order status management, review moderation,
  password change, and product photo/video upload (JPG/PNG/WEBP up to 5MB, MP4/WEBM/MOV
  up to 40MB — stored in `assets/uploads/products/`)
- `api/` — JSON endpoints for products, cart, checkout, coupons, reviews, newsletter, contact

## If you already set up the database before video support was added

Run this once against your existing database (phpMyAdmin → your DB → SQL tab → paste → Go):
```
database/migration-add-video-support.sql
```
This just adds one column (`media_type`) to `product_images`. Nothing else is affected —
your products, orders, and images are untouched. Skip this if you're setting up the
database for the first time; `schema.sql` already includes it.

## Getting it running

1. Create a database and import the schema:
   ```
   mysql -u root -p -e "CREATE DATABASE aurelle_house"
   mysql -u root -p aurelle_house < database/schema.sql
   ```
2. Edit `config/db.php` with your real DB host/user/password.
3. Point a PHP 8+ web server (Apache/Nginx/`php -S`) at this folder.
4. Visit `/index.html` for the storefront and `/admin/login.php` for the admin panel.
   - Default admin login: `admin@aurellehouse.com` / `ChangeMe!2026` — **change this
     password immediately**, the hash in the seed file is only meant for first login.
5. (Optional) `composer require phpmailer/phpmailer` if you want `api/contact.php`
   to actually send email — it works fine without it, messages are still saved to the DB.

## What I deliberately left out, and why

The original brief asked for a complete, "100% production-ready" platform with a
drag-and-drop homepage editor, an SEO manager, database backup/restore from the UI,
live sales charts, a photo-based virtual try-on, and integrated payment processing.
Those are each substantial products in their own right (a page builder or a payment
gateway integration alone is normally weeks of dedicated work), and faking them would
mean either non-functional UI or insecure shortcuts — neither of which is actually
useful to you. Instead:

- **Virtual try-on** is a teaser section pointing at the product pages, not a real
  photo-overlay tool (that needs a computer-vision service or real product photography).
- **Payments** default to Cash on Delivery / Bank Transfer / WhatsApp confirmation —
  add Stripe or a local gateway's SDK to `api/checkout.php` when you're ready to go live.
- **Homepage editor / SEO manager / backups** aren't built — categories, products,
  coupons, and orders are all manageable from the admin panel, which covers the
  day-to-day running of the store.
- 3D jewelry is stylised procedural geometry (rings, chains, gems built from
  Three.js primitives + physically-based materials), not scanned/modeled assets.
  Upload real product photos from the admin panel and those take over automatically —
  the 3D view becomes an optional "View in 3D" toggle on the product page instead.

## Security notes

- All SQL goes through PDO prepared statements.
- Admin passwords are bcrypt-hashed; login uses `password_verify` with a
  dummy-hash comparison to avoid timing/user-enumeration leaks.
- Every state-changing admin form includes a CSRF token.
- Checkout recalculates prices server-side from the database — the client
  can't tamper with totals.
- `config/` and `includes/` block direct web access via `.htaccess`.
