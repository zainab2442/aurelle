import { fetchCart } from './cart.js';

const summaryEl = document.querySelector('#checkout-summary');
const form = document.querySelector('#checkout-form');
let currentSubtotal = 0;
let currentDiscount = 0;

function renderSummary(cart, discount = 0) {
  const shipping = cart.subtotal >= 500 ? 0 : 25;
  const total = Math.max(0, cart.subtotal - discount + shipping);
  currentSubtotal = cart.subtotal;
  currentDiscount = discount;

  summaryEl.innerHTML = `
    ${cart.items.map((i) => `
      <div class="summary-row"><span>${i.name} × ${i.quantity}</span><span>$${i.line_total.toFixed(2)}</span></div>
    `).join('')}
    <div class="summary-row"><span>Subtotal</span><span>$${cart.subtotal.toFixed(2)}</span></div>
    ${discount > 0 ? `<div class="summary-row"><span>Discount</span><span>-$${discount.toFixed(2)}</span></div>` : ''}
    <div class="summary-row"><span>Shipping</span><span>${shipping === 0 ? 'Complimentary' : '$' + shipping.toFixed(2)}</span></div>
    <div class="summary-row total"><span>Total</span><span>$${total.toFixed(2)}</span></div>
  `;
}

async function init() {
  const cart = await fetchCart();
  if (!cart.items.length) {
    summaryEl.innerHTML = `<p>Your bag is empty. <a href="shop.php" style="color:var(--gold-soft);">Browse the collection →</a></p>`;
    form?.querySelector('button[type="submit"]')?.setAttribute('disabled', 'true');
    return;
  }
  renderSummary(cart);
}
init();

document.querySelector('#apply-coupon')?.addEventListener('click', async () => {
  const codeInput = document.querySelector('#coupon-code');
  const code = codeInput.value.trim();
  if (!code) return;
  const cart = await fetchCart();
  const res = await fetch('api/coupon.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ code, subtotal: cart.subtotal }),
  });
  const data = await res.json();
  window.showToast(data.message || (data.success ? `Coupon applied: -$${data.discount.toFixed(2)}` : 'Could not apply coupon.'));
  if (data.success) renderSummary(cart, data.discount);
});

form?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const payload = {
    name: document.querySelector('#f-name').value.trim(),
    email: document.querySelector('#f-email').value.trim(),
    phone: document.querySelector('#f-phone').value.trim(),
    address: document.querySelector('#f-address').value.trim(),
    payment_method: document.querySelector('input[name="payment_method"]:checked')?.value || 'cod',
  };

  const submitBtn = form.querySelector('button[type="submit"]');
  submitBtn.disabled = true;
  submitBtn.textContent = 'Placing order…';

  try {
    const res = await fetch('api/checkout.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const data = await res.json();

    if (!data.success) {
      window.showToast(data.message || 'Could not place order.');
      submitBtn.disabled = false;
      submitBtn.textContent = 'Place Order';
      return;
    }

    document.querySelector('#checkout-form-wrap').innerHTML = `
      <div class="glass" style="padding:50px;text-align:center;">
        <h2 style="margin-bottom:14px;">Thank you, your order is confirmed.</h2>
        <p style="margin-bottom:26px;">Order <strong style="color:var(--gold-soft);">${data.order_number}</strong> — total $${data.total.toFixed(2)}.
        A confirmation has been recorded and our concierge team will reach out shortly.</p>
        <a class="btn btn-gold" href="${data.whatsapp_link}" target="_blank" rel="noopener">Confirm via WhatsApp</a>
      </div>
    `;
    document.querySelectorAll('.cart-count').forEach((el) => { el.textContent = '0'; el.style.display = 'none'; });
  } catch {
    window.showToast('Network error — please try again.');
    submitBtn.disabled = false;
    submitBtn.textContent = 'Place Order';
  }
});
