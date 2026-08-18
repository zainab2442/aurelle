/**
 * Session-backed shopping cart. Server (api/cart.php) is the source of
 * truth — this module just calls it and renders the result.
 */

export async function fetchCart() {
  const res = await fetch('api/cart.php?action=get');
  const data = await res.json();
  return data.cart;
}

export async function addToCart(productId, quantity = 1) {
  const res = await fetch('api/cart.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'add', product_id: productId, quantity }),
  });
  const data = await res.json();
  if (data.success) renderCartBadge(data.cart.count);
  return data;
}

export async function updateCartItem(productId, quantity) {
  const res = await fetch('api/cart.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'update', product_id: productId, quantity }),
  });
  const data = await res.json();
  if (data.success) renderCartBadge(data.cart.count);
  return data;
}

export async function removeCartItem(productId) {
  const res = await fetch('api/cart.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'remove', product_id: productId }),
  });
  const data = await res.json();
  if (data.success) renderCartBadge(data.cart.count);
  return data;
}

function renderCartBadge(count) {
  document.querySelectorAll('.cart-count').forEach((el) => {
    el.textContent = count;
    el.style.display = count > 0 ? 'flex' : 'none';
  });
}

export async function refreshCartBadge() {
  const cart = await fetchCart();
  renderCartBadge(cart.count);
  return cart;
}

/** Renders the full cart list into #cart-items, if present on the page. */
export async function initCart() {
  const container = document.querySelector('#cart-items');
  if (!container) return;

  async function render() {
    const cart = await fetchCart();
    if (!cart.items.length) {
      container.innerHTML = `<p style="padding:40px 0;">Your bag is empty. <a href="shop.php" style="color:var(--gold-soft);">Continue shopping →</a></p>`;
    } else {
      container.innerHTML = cart.items.map((item) => `
        <div class="cart-line" data-id="${item.product_id}">
          <div style="width:90px;height:90px;border-radius:10px;background:linear-gradient(160deg,#141210,#0a0a0a);
               display:flex;align-items:center;justify-content:center;color:#D4AF37;font-size:11px;text-transform:uppercase;">
            ${item.model_type}
          </div>
          <div>
            <h3 style="margin:0 0 6px;font-size:17px;">${item.name}</h3>
            <p style="margin:0;color:var(--gold-soft);font-size:14px;">$${item.price.toFixed(2)} each</p>
          </div>
          <div class="qty-stepper">
            <button data-decrement>−</button>
            <span>${item.quantity}</span>
            <button data-increment>+</button>
          </div>
          <div style="text-align:right;">
            <p style="margin:0 0 8px;font-weight:500;color:var(--diamond);">$${item.line_total.toFixed(2)}</p>
            <button data-remove style="background:none;border:none;color:var(--danger);font-size:12px;cursor:pointer;">Remove</button>
          </div>
        </div>
      `).join('');
    }

    document.querySelector('#cart-subtotal') && (document.querySelector('#cart-subtotal').textContent = `$${cart.subtotal.toFixed(2)}`);
    document.querySelector('#cart-total') && (document.querySelector('#cart-total').textContent = `$${cart.subtotal.toFixed(2)}`);
    window.__cartSubtotal = cart.subtotal;

    container.querySelectorAll('[data-increment]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const line = btn.closest('.cart-line');
        const id = parseInt(line.dataset.id, 10);
        const current = parseInt(line.querySelector('.qty-stepper span').textContent, 10);
        await updateCartItem(id, current + 1);
        render();
      });
    });
    container.querySelectorAll('[data-decrement]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const line = btn.closest('.cart-line');
        const id = parseInt(line.dataset.id, 10);
        const current = parseInt(line.querySelector('.qty-stepper span').textContent, 10);
        await updateCartItem(id, current - 1);
        render();
      });
    });
    container.querySelectorAll('[data-remove]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const line = btn.closest('.cart-line');
        await removeCartItem(parseInt(line.dataset.id, 10));
        render();
      });
    });
  }

  render();
}
