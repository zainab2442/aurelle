import { createJewelryScene } from './three-scene.js';

const grid = document.querySelector('#product-grid');
const sortSelect = document.querySelector('#sort-select');
const chips = document.querySelectorAll('.chip[data-category]');
const searchInput = document.querySelector('#shop-search');

const state = {
  category: new URLSearchParams(location.search).get('category') || '',
  sort: 'newest',
  q: '',
  page: 1,
};

function cardTemplate(p) {
  const tag = p.is_new ? 'New' : (p.is_bestseller ? 'Bestseller' : '');
  const media = p.thumbnail
    ? `<img src="assets/uploads/products/${p.thumbnail}" alt="${p.name}" loading="lazy">`
    : `<div class="mini-jewel" data-jewel="${p.model_type}" data-autorotate="true" data-distance="3.6" style="width:100%;height:100%;"></div>`;
  return `
    <a class="product-card reveal" href="product.php?slug=${p.slug}">
      <div class="product-card-media">
        ${tag ? `<span class="product-tag">${tag}</span>` : ''}
        ${media}
        <div class="product-quick-actions">
          <button class="qa-btn" title="Add to bag" data-add-to-cart="${p.id}">＋</button>
        </div>
      </div>
      <div class="product-card-info">
        <span class="cat">${p.category_name}</span>
        <h3>${p.name}</h3>
        <div class="price-row">
          <span class="price">$${Number(p.price).toLocaleString()}</span>
          ${p.compare_price ? `<span class="price-compare">$${Number(p.compare_price).toLocaleString()}</span>` : ''}
        </div>
      </div>
    </a>
  `;
}

async function loadProducts() {
  if (!grid) return;
  grid.innerHTML = `<p style="color:var(--ink-dim);">Loading the collection…</p>`;
  const params = new URLSearchParams();
  if (state.category) params.set('category', state.category);
  if (state.q) params.set('q', state.q);
  params.set('sort', state.sort);
  params.set('page', state.page);

  let data;
  try {
    const res = await fetch(`api/products.php?${params.toString()}`);
    if (!res.ok) {
      const text = await res.text();
      throw new Error(`Server responded ${res.status}. ${text.slice(0, 300)}`);
    }
    data = await res.json();
  } catch (err) {
    grid.innerHTML = `<div style="grid-column:1/-1;color:#ffb3b3;">
      <h3 style="color:#ffb3b3;margin-bottom:10px;">Couldn't load the collection.</h3>
      <p style="color:#ffb3b3;">${err.message || 'Check that your PHP server and database are running, and that config/db.php has the right credentials.'}</p>
    </div>`;
    console.error('Product listing failed:', err);
    return;
  }

  if (!data.success || !data.products.length) {
    grid.innerHTML = `<p style="color:var(--ink-dim);">No pieces match your search yet — try another filter.</p>`;
    return;
  }

  grid.innerHTML = data.products.map(cardTemplate).join('');
  grid.querySelectorAll('[data-jewel]').forEach((el) => {
    createJewelryScene(el, { type: el.dataset.jewel, autoRotate: true, interactive: false, cameraDistance: 3.6, bloom: false });
  });
}

chips.forEach((chip) => {
  chip.addEventListener('click', () => {
    chips.forEach((c) => c.classList.remove('active'));
    chip.classList.add('active');
    state.category = chip.dataset.category;
    state.page = 1;
    loadProducts();
  });
});

sortSelect?.addEventListener('change', () => {
  state.sort = sortSelect.value;
  loadProducts();
});

let searchTimer;
searchInput?.addEventListener('input', () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => {
    state.q = searchInput.value.trim();
    state.page = 1;
    loadProducts();
  }, 350);
});

if (state.category) {
  chips.forEach((c) => c.classList.toggle('active', c.dataset.category === state.category));
} else {
  document.querySelector('.chip[data-category=""]')?.classList.add('active');
}

loadProducts();
