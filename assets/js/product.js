import { createJewelryScene } from './three-scene.js';

const slug = new URLSearchParams(location.search).get('slug');
const root = document.querySelector('#product-root');

function stars(rating) {
  const full = Math.round(rating || 0);
  return '★'.repeat(full) + '☆'.repeat(5 - full);
}

async function loadProduct() {
  if (!slug || !root) {
    if (root) root.innerHTML = '<p>Product not specified.</p>';
    return;
  }

  let data;
  try {
    const res = await fetch(`api/products.php?slug=${encodeURIComponent(slug)}`);
    if (!res.ok) {
      const text = await res.text();
      throw new Error(`Server responded ${res.status}. ${text.slice(0, 300)}`);
    }
    data = await res.json();
  } catch (err) {
    root.innerHTML = `<div style="padding:80px 0;color:#ffb3b3;">
      <h2 style="color:#ffb3b3;margin-bottom:12px;">Couldn't load this product.</h2>
      <p style="max-width:640px;color:#ffb3b3;">${err.message || 'Check that your PHP server and database are running, and that config/db.php has the right credentials.'}</p>
    </div>`;
    console.error('Product load failed:', err);
    return;
  }

  if (!data.success) {
    root.innerHTML = `<p style="padding:120px 0;">This piece could not be found. <a href="shop.php" style="color:var(--gold-soft);">Browse the collection →</a></p>`;
    return;
  }

  const p = data.product;
  document.title = `${p.name} — Aurelle House`;

  const media = p.media || [];
  const hasPhotos = media.length > 0;

  function mediaTag(item, extraStyle = '') {
    const src = `assets/uploads/products/${item.image_path}`;
    return item.media_type === 'video'
      ? `<video src="${src}" controls playsinline style="width:100%;height:100%;object-fit:cover;${extraStyle}"></video>`
      : `<img src="${src}" alt="${p.name}" style="width:100%;height:100%;object-fit:cover;${extraStyle}">`;
  }

  const galleryHtml = hasPhotos ? `
    <div class="glass" style="height:560px;padding:16px;display:flex;flex-direction:column;gap:12px;">
      <div id="main-media" style="flex:1;border-radius:14px;overflow:hidden;background:#0a0a0a;">
        ${mediaTag(media[0])}
      </div>
      <div style="display:flex;gap:8px;align-items:center;overflow-x:auto;">
        ${media.map((item, i) => `
          <button class="thumb-btn" data-index="${i}" style="position:relative;width:56px;height:56px;border-radius:8px;overflow:hidden;
                  border:1px solid ${i === 0 ? 'var(--gold)' : 'rgba(255,255,255,.15)'};padding:0;cursor:pointer;flex-shrink:0;background:#0a0a0a;">
            ${item.media_type === 'video'
              ? `<video src="assets/uploads/products/${item.image_path}" muted style="width:100%;height:100%;object-fit:cover;"></video>
                 <span style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#fff;font-size:16px;">▶</span>`
              : `<img src="assets/uploads/products/${item.image_path}" style="width:100%;height:100%;object-fit:cover;">`}
          </button>
        `).join('')}
        <button id="toggle-3d" class="btn btn-ghost btn-sm" style="margin-left:auto;">View in 3D</button>
      </div>
    </div>
  ` : `<div class="spotlight-viewer glass" id="product-viewer" style="height:560px;"></div>`;

  root.innerHTML = `
    <div class="spotlight" style="align-items:flex-start;">
      ${galleryHtml}
      <div class="spotlight-copy">
        <span class="eyebrow">${p.category_name}</span>
        <h1 style="font-size:clamp(30px,4vw,46px);margin:16px 0 10px;">${p.name}</h1>
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:16px;">
          <span style="color:var(--gold);">${stars(p.average_rating)}</span>
          <span style="color:var(--ink-dim);font-size:13px;">${p.review_count} review${p.review_count === 1 ? '' : 's'}</span>
        </div>
        <p class="price-tag">$${Number(p.price).toLocaleString()}${p.compare_price ? ` <span class="price-compare" style="font-size:20px;">$${Number(p.compare_price).toLocaleString()}</span>` : ''}</p>
        <p>${p.short_description || ''}</p>
        <ul class="spotlight-feature-list">
          ${p.metal ? `<li>${p.metal}</li>` : ''}
          ${p.gemstone ? `<li>${p.gemstone}</li>` : ''}
          <li>${p.stock > 0 ? `${p.stock} in stock — ships in 3–5 days` : 'Made to order — ships in 2–3 weeks'}</li>
        </ul>
        <div style="display:flex;align-items:center;gap:16px;margin-bottom:26px;">
          <div class="qty-stepper">
            <button id="qty-minus" type="button">−</button>
            <span id="quantity" data-value="1">1</span>
            <button id="qty-plus" type="button">+</button>
          </div>
          <button class="btn btn-gold" data-add-to-cart="${p.id}">Add to Bag</button>
        </div>
        <div style="display:flex;gap:12px;flex-wrap:wrap;">
          <a class="btn btn-ghost btn-sm" href="https://wa.me/10000000000?text=${encodeURIComponent('I\'m interested in ' + p.name)}" target="_blank" rel="noopener">Order via WhatsApp</a>
          <button class="btn btn-ghost btn-sm" id="wishlist-btn">♡ Wishlist</button>
        </div>
      </div>
    </div>

    <div style="margin-top:90px;">
      <h2 style="margin-bottom:24px;">The Details</h2>
      <p style="max-width:720px;">${p.description || 'A house-original design, cast and finished by hand.'}</p>
    </div>

    <div style="margin-top:80px;">
      <h2 style="margin-bottom:30px;">Reviews</h2>
      <div id="reviews-list" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:20px;margin-bottom:50px;">
        ${p.reviews.length ? p.reviews.map((r) => `
          <div class="testimonial-card glass">
            <div>
              <div class="stars">${stars(r.rating)}</div>
              <p class="testimonial-quote" style="font-size:15px;">${r.comment || ''}</p>
            </div>
            <div class="testimonial-name">${r.reviewer_name}</div>
          </div>
        `).join('') : '<p style="color:var(--ink-dim);">Be the first to review this piece.</p>'}
      </div>

      <form id="review-form" class="admin-form" style="max-width:480px;">
        <h2>Write a Review</h2>
        <div class="star-input" id="star-input">
          ${[1, 2, 3, 4, 5].map((n) => `<span data-star="${n}">★</span>`).join('')}
        </div>
        <input type="hidden" id="rating-value" value="0">
        <label>Your Name</label>
        <input id="review-name" required>
        <label>Comment</label>
        <textarea id="review-comment" rows="3"></textarea>
        <button type="submit">Submit Review</button>
      </form>
    </div>

    ${p.related.length ? `
      <div style="margin-top:100px;">
        <h2 style="margin-bottom:30px;">You May Also Love</h2>
        <div class="product-grid">
          ${p.related.map((r) => `
            <a class="product-card" href="product.php?slug=${r.slug}">
              <div class="product-card-media">${r.thumbnail
                ? `<img src="assets/uploads/products/${r.thumbnail}" alt="${r.name}" loading="lazy" style="width:100%;height:100%;object-fit:cover;">`
                : `<div data-jewel="${r.model_type}" style="width:100%;height:100%;"></div>`}</div>
              <div class="product-card-info"><h3>${r.name}</h3><span class="price">$${Number(r.price).toLocaleString()}</span></div>
            </a>
          `).join('')}
        </div>
      </div>
    ` : ''}
  `;

  if (!hasPhotos) {
    createJewelryScene(document.querySelector('#product-viewer'), { type: p.model_type, autoRotate: true, interactive: true, cameraDistance: 3.2 });
  } else {
    // Thumbnail clicks swap the main media panel (image or video).
    root.querySelectorAll('.thumb-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        const item = media[parseInt(btn.dataset.index, 10)];
        document.querySelector('#main-media').innerHTML = mediaTag(item);
        root.querySelectorAll('.thumb-btn').forEach((b) => (b.style.borderColor = 'rgba(255,255,255,.15)'));
        btn.style.borderColor = 'var(--gold)';
      });
    });
    // "View in 3D" swaps the whole gallery panel for the procedural 3D viewer.
    document.querySelector('#toggle-3d')?.addEventListener('click', (e) => {
      const panel = e.target.closest('.glass');
      panel.outerHTML = '<div class="spotlight-viewer glass" id="product-viewer" style="height:560px;"></div>';
      createJewelryScene(document.querySelector('#product-viewer'), { type: p.model_type, autoRotate: true, interactive: true, cameraDistance: 3.2 });
    });
  }
  root.querySelectorAll('[data-jewel]').forEach((el) => {
    createJewelryScene(el, { type: el.dataset.jewel, autoRotate: true, interactive: false, cameraDistance: 3.6, bloom: false });
  });

  // Quantity stepper
  const qtyEl = document.querySelector('#quantity');
  document.querySelector('#qty-plus')?.addEventListener('click', () => {
    qtyEl.textContent = parseInt(qtyEl.textContent, 10) + 1;
  });
  document.querySelector('#qty-minus')?.addEventListener('click', () => {
    qtyEl.textContent = Math.max(1, parseInt(qtyEl.textContent, 10) - 1);
  });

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
    if (!rating || !name) {
      window.showToast('Add your name and a star rating.');
      return;
    }
    const res = await fetch('api/reviews.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ product_id: p.id, name, rating, comment }),
    });
    const result = await res.json();
    window.showToast(result.message);
    if (result.success) e.target.reset();
  });
}

loadProduct();
