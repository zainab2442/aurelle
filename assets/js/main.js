import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';
import { createJewelryScene } from './three-scene.js';
import { initCart, addToCart, refreshCartBadge } from './cart.js';

gsap.registerPlugin(ScrollTrigger);

/* ---------------------------------------------------------
   Loading screen
--------------------------------------------------------- */
window.addEventListener('load', () => {
  const loader = document.querySelector('.loader');
  if (loader) {
    gsap.to(loader, {
      opacity: 0, duration: 0.8, delay: 0.4, ease: 'power2.out',
      onComplete: () => loader.classList.add('hidden'),
    });
  }
});

/* ---------------------------------------------------------
   Smooth scroll (Lenis) wired into GSAP ticker
--------------------------------------------------------- */
const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
let lenis;
if (!prefersReducedMotion) {
  lenis = new Lenis({ duration: 1.1, smoothWheel: true });
  lenis.on('scroll', ScrollTrigger.update);
  gsap.ticker.add((time) => lenis.raf(time * 1000));
  gsap.ticker.lagSmoothing(0);
}

/* ---------------------------------------------------------
   Custom cursor + mouse glow
--------------------------------------------------------- */
if (window.matchMedia('(hover: hover)').matches) {
  const glow = document.createElement('div');
  glow.className = 'cursor-glow';
  const dot = document.createElement('div');
  dot.className = 'cursor-dot';
  document.body.append(glow, dot);

  let gx = 0, gy = 0, dx = 0, dy = 0;
  window.addEventListener('mousemove', (e) => { gx = e.clientX; gy = e.clientY; });
  gsap.ticker.add(() => {
    dx += (gx - dx) * 0.15;
    dy += (gy - dy) * 0.15;
    glow.style.transform = `translate(${dx}px, ${dy}px) translate(-50%, -50%)`;
    dot.style.transform = `translate(${gx}px, ${gy}px) translate(-50%, -50%)`;
  });
}

/* ---------------------------------------------------------
   Nav: scroll state + mobile toggle
--------------------------------------------------------- */
const nav = document.querySelector('.site-nav');
if (nav) {
  ScrollTrigger.create({
    start: 'top -60',
    onUpdate: (self) => nav.classList.toggle('scrolled', self.progress > 0 || window.scrollY > 60),
  });
}
const navToggle = document.querySelector('.nav-mobile-toggle');
const navLinks = document.querySelector('.nav-links');
navToggle?.addEventListener('click', () => navLinks.classList.toggle('open'));
navLinks?.querySelectorAll('a').forEach((a) => a.addEventListener('click', () => navLinks.classList.remove('open')));

/* ---------------------------------------------------------
   Floating golden sparkle particles (lightweight canvas)
--------------------------------------------------------- */
function initParticles(canvas) {
  const ctx = canvas.getContext('2d');
  let w, h;
  function resize() {
    w = canvas.width = canvas.offsetWidth;
    h = canvas.height = canvas.offsetHeight;
  }
  window.addEventListener('resize', resize);
  resize();

  const count = window.innerWidth < 700 ? 26 : 55;
  const particles = Array.from({ length: count }, () => ({
    x: Math.random() * w,
    y: Math.random() * h,
    r: Math.random() * 1.6 + 0.4,
    speed: Math.random() * 0.25 + 0.05,
    drift: (Math.random() - 0.5) * 0.15,
    twinkle: Math.random() * Math.PI * 2,
  }));

  function draw() {
    ctx.clearRect(0, 0, w, h);
    for (const p of particles) {
      p.y -= p.speed;
      p.x += p.drift;
      p.twinkle += 0.03;
      if (p.y < -10) { p.y = h + 10; p.x = Math.random() * w; }
      const alpha = 0.35 + Math.sin(p.twinkle) * 0.25;
      ctx.beginPath();
      ctx.fillStyle = `rgba(212,175,55,${Math.max(alpha, 0.1)})`;
      ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
      ctx.fill();
    }
    requestAnimationFrame(draw);
  }
  draw();
}
document.querySelectorAll('.particle-canvas').forEach(initParticles);

/* ---------------------------------------------------------
   Hero 3D scene
--------------------------------------------------------- */
const heroContainer = document.querySelector('#hero-canvas');
if (heroContainer) {
  createJewelryScene(heroContainer, { type: 'ring', autoRotate: true, interactive: true, cameraDistance: 3.1 });
}

/* ---------------------------------------------------------
   Any element with data-jewel="ring|necklace|..." gets its own
   mini 3D viewer (used on collection cards, spotlight, product page)
--------------------------------------------------------- */
document.querySelectorAll('[data-jewel]').forEach((el) => {
  createJewelryScene(el, {
    type: el.dataset.jewel,
    autoRotate: el.dataset.autorotate !== 'false',
    interactive: true,
    cameraDistance: parseFloat(el.dataset.distance) || 3.4,
  });
});

/* ---------------------------------------------------------
   Scroll reveals
--------------------------------------------------------- */
document.querySelectorAll('.reveal').forEach((el, i) => {
  gsap.to(el, {
    opacity: 1, y: 0, duration: 1.1, ease: 'power3.out',
    scrollTrigger: { trigger: el, start: 'top 85%' },
    delay: (i % 4) * 0.08,
  });
});

/* ---------------------------------------------------------
   Toast helper (global)
--------------------------------------------------------- */
window.showToast = function showToast(message) {
  let toast = document.querySelector('.toast');
  if (!toast) {
    toast = document.createElement('div');
    toast.className = 'toast';
    document.body.appendChild(toast);
  }
  toast.textContent = message;
  toast.classList.add('show');
  clearTimeout(toast._timer);
  toast._timer = setTimeout(() => toast.classList.remove('show'), 2600);
};

/* ---------------------------------------------------------
   Newsletter form (shared across footer + newsletter band)
--------------------------------------------------------- */
document.querySelectorAll('.newsletter-form').forEach((form) => {
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const email = form.querySelector('input[type="email"]').value;
    try {
      const res = await fetch('api/newsletter.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email }),
      });
      const data = await res.json();
      window.showToast(data.message);
      if (data.success) form.reset();
    } catch {
      window.showToast('Network error — please try again.');
    }
  });
});

/* ---------------------------------------------------------
   Add-to-cart buttons (delegated)
--------------------------------------------------------- */
document.addEventListener('click', async (e) => {
  const btn = e.target.closest('[data-add-to-cart]');
  if (!btn) return;
  e.preventDefault();
  const productId = parseInt(btn.dataset.addToCart, 10);
  const qtyInput = document.querySelector(btn.dataset.qtyTarget || '#quantity');
  const qty = qtyInput ? parseInt(qtyInput.value, 10) || 1 : 1;
  await addToCart(productId, qty);
  window.showToast('Added to your bag');
});

initCart();
refreshCartBadge();
