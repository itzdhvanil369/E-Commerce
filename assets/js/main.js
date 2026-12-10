/* ============================================================================
   E-Commerce Platform - Clean Vanilla JS (Cart Drawer, Search, Promo, Dark/Light Mode)
   ========================================================================== */
(function () {
  const $ = (s, ctx = document) => ctx.querySelector(s);
  const $$ = (s, ctx = document) => Array.from(ctx.querySelectorAll(s));

  /* Toast helper */
  window.showToast = function (msg) {
    const wrap = $('#toastWrap');
    if (!wrap) return;
    const t = document.createElement('div');
    t.className = 'vm-toast';
    t.textContent = msg;
    wrap.appendChild(t);
    setTimeout(() => t.remove(), 3000);
  };

  /* Dark / Light Mode */
  const themeBtns = $$('[data-theme-toggle]');
  const applyTheme = (t) => {
    document.documentElement.setAttribute('data-theme', t);
    try { localStorage.setItem('vm_theme', t); } catch (_) {}
    themeBtns.forEach((b) => { b.textContent = t === 'dark' ? 'â˜€ï¸' : 'ðŸŒ™'; });
  };
  let curTheme = 'light';
  try { curTheme = localStorage.getItem('vm_theme') || 'light'; } catch (_) {}
  applyTheme(curTheme);
  themeBtns.forEach((b) => b.addEventListener('click', () => {
    applyTheme(document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark');
  }));

  /* Cart Drawer */
  const drawer = $('#cartDrawer');
  const overlay = $('#cartOverlay');
  const body = $('#cartDrawerBody');

  function openCart() {
    if (!drawer) return;
    drawer.classList.add('open');
    overlay.classList.add('open');
    refreshCartDrawer();
  }
  function closeCart() {
    if (!drawer) return;
    drawer.classList.remove('open');
    overlay.classList.remove('open');
  }
  if ($('#openCartBtn')) $('#openCartBtn').addEventListener('click', openCart);
  if ($('#closeCartBtn')) $('#closeCartBtn').addEventListener('click', closeCart);
  if (overlay) overlay.addEventListener('click', closeCart);

  async function refreshCartDrawer() {
    if (!body) return;
    const r = await fetch(window.VM.base + 'api/cart.php');
    const d = await r.json();
    if (!d.ok) return;
    const sum = d.summary;
    const badge = $('#navCartCount');
    if (badge) badge.textContent = sum.count;

    if (!sum.items.length) {
      body.innerHTML = '<p class="vm-muted" style="text-align:center;padding:40px 0">Your cart is empty.</p>';
      return;
    }
    let html = '';
    sum.items.forEach((it) => {
      const thumb = /^https?:\/\//i.test(it.thumbnail) ? it.thumbnail : (window.VM.base + it.thumbnail);
      html += `
        <div class="vm-cart-row" style="padding:12px 0">
          <img src="${thumb}" alt="" style="width:52px;height:52px;object-fit:cover;border-radius:8px">
          <div style="flex:1;min-width:0">
            <div style="font-weight:600;font-size:14px">${it.title}</div>
            <div class="vm-muted">â‚¹${Number(it.unit_price).toLocaleString('en-IN', {minimumFractionDigits:2})} &times; ${it.quantity}</div>
          </div>
          <button type="button" class="vm-btn vm-btn-danger vm-btn-sm" onclick="updateCartQty(${it.product_id}, 0)">Ã—</button>
        </div>`;
    });
    html += `
      <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border)">
        <div class="vm-sum-row"><strong>Subtotal</strong><strong>â‚¹${Number(sum.subtotal).toLocaleString('en-IN', {minimumFractionDigits:2})}</strong></div>
        <a href="${window.VM.base}cart.php" class="vm-btn vm-btn-outline vm-btn-block" style="margin-bottom:8px">View Cart</a>
        <a href="${window.VM.base}checkout.php" class="vm-btn vm-btn-primary vm-btn-block">Checkout</a>
      </div>`;
    body.innerHTML = html;
  }

  window.addToCart = async function (productId, qty) {
    const fd = new FormData();
    fd.append('csrf_token', window.VM.csrf);
    fd.append('action', 'add');
    fd.append('product_id', productId);
    fd.append('qty', qty || 1);
    const r = await fetch(window.VM.base + 'api/cart.php', { method: 'POST', body: fd });
    const d = await r.json();
    if (d.ok) {
      showToast('Added to cart!');
      openCart();
    } else {
      showToast(d.error || 'Could not add item.');
    }
  };

  window.updateCartQty = async function (productId, qty, reloadPage = false) {
    const fd = new FormData();
    fd.append('csrf_token', window.VM.csrf);
    fd.append('action', qty <= 0 ? 'remove' : 'update');
    fd.append('product_id', productId);
    fd.append('qty', qty);
    await fetch(window.VM.base + 'api/cart.php', { method: 'POST', body: fd });
    if (reloadPage) window.location.reload();
    else refreshCartDrawer();
  };

  /* Promo Code */
  window.applyPromo = async function () {
    const code = ($('#promoInput')?.value || '').trim();
    const msg  = $('#promoMsg');
    if (!code) { if (msg) msg.innerHTML = '<span style="color:var(--danger)">Enter a code.</span>'; return; }
    const fd = new FormData();
    fd.append('csrf_token', window.VM.csrf);
    fd.append('action', 'apply');
    fd.append('code', code);
    const r = await fetch(window.VM.base + 'api/promo.php', { method: 'POST', body: fd });
    const d = await r.json();
    if (!d.ok) {
      if (msg) msg.innerHTML = '<span style="color:var(--danger)">' + (d.error || 'Invalid code') + '</span>';
      return;
    }
    window.location.reload();
  };

  window.removePromo = async function () {
    const fd = new FormData();
    fd.append('csrf_token', window.VM.csrf);
    fd.append('action', 'remove');
    await fetch(window.VM.base + 'api/promo.php', { method: 'POST', body: fd });
    window.location.reload();
  };

  /* Live Search Modal */
  const sModal = $('#searchModal');
  const sInput = $('#liveSearchInput');
  const sRes   = $('#liveSearchResults');
  if ($('#openSearchBtn')) {
    $('#openSearchBtn').addEventListener('click', () => { sModal.hidden = false; sInput.focus(); });
  }
  if ($('#closeSearchBtn')) {
    $('#closeSearchBtn').addEventListener('click', () => { sModal.hidden = true; });
  }
  if (sInput) {
    let timer;
    sInput.addEventListener('input', () => {
      clearTimeout(timer);
      const q = sInput.value.trim();
      if (!q) { sRes.innerHTML = ''; return; }
      timer = setTimeout(async () => {
        const r = await fetch(window.VM.base + 'api/search.php?q=' + encodeURIComponent(q));
        const d = await r.json();
        if (!d.items || !d.items.length) {
          sRes.innerHTML = '<div class="vm-muted" style="padding:16px">No products found.</div>';
          return;
        }
        sRes.innerHTML = d.items.map((it) => `
          <a href="${it.url}" class="vm-search-item">
            <img src="${it.img}" alt="">
            <div style="flex:1"><strong>${it.title}</strong><div class="vm-muted">${it.category_name || ''}</div></div>
            <strong>${it.price_f}</strong>
          </a>`).join('');
      }, 220);
    });
  }
})();
