/* Peko Paw v5 – motion & micro-interactions for every page (customer, admin, sign-in).
 *  - ripple on buttons, spinner on buttons of forms that load a new page
 *  - sliding hover pill in the main menu
 *  - cards fade up as they scroll into view
 *  - back-to-top button with a scroll-progress ring
 *  - bell rings once when a new notification arrives (real-time refresh)
 *  - window.pekoFlyToCart(form, qty, onLand): the product picture flies into the cart icon (used by cart.js)
 * Nothing here is needed for the site to work, and "reduce motion" switches the moving parts off.
 */
(function () {
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* ---------- ripple ---------- */
  document.addEventListener('pointerdown', function (e) {
    if (reduce || e.button !== 0) return;
    var b = e.target.closest && e.target.closest('.btn, .rp-btn, .tk-btn');
    if (!b || b.disabled) return;
    var r = b.getBoundingClientRect();
    var size = Math.max(r.width, r.height) * 2.2;
    var wrap = document.createElement('span');
    wrap.className = 'pp-ripple-wrap';
    var dot = document.createElement('span');
    dot.className = 'pp-ripple';
    dot.style.cssText = 'width:' + size + 'px;height:' + size + 'px;left:' + (e.clientX - r.left - size / 2) + 'px;top:' + (e.clientY - r.top - size / 2) + 'px';
    wrap.appendChild(dot);
    if (getComputedStyle(b).position === 'static') b.style.position = 'relative';
    b.appendChild(wrap);
    setTimeout(function () { wrap.remove(); }, 700);
  }, { passive: true });

  /* ---------- busy spinner on buttons of normal (page-loading) forms ---------- */
  document.addEventListener('submit', function (e) {
    var f = e.target;
    setTimeout(function () {
      if (e.defaultPrevented || f.hasAttribute('data-cart-add') || (f.target && f.target !== '_self')) return;
      var b = e.submitter || f.querySelector('button[type="submit"], button:not([type])');
      if (b && b.classList.contains('btn') && !b.hasAttribute('data-no-busy')) b.classList.add('pp-busy');
    }, 0);
  });
  window.addEventListener('pageshow', function () { $$('.pp-busy').forEach(function (b) { b.classList.remove('pp-busy'); }); });

  /* ---------- sliding hover pill in the main menu ---------- */
  $$('.nav').forEach(function (nav) {
    if (reduce || !window.matchMedia('(hover: hover)').matches) return;
    var g = document.createElement('span');
    g.className = 'nav-glider';
    g.setAttribute('aria-hidden', 'true');
    nav.insertBefore(g, nav.firstChild);
    nav.classList.add('has-glider');
    var move = function (a) {
      g.style.width = a.offsetWidth + 'px';
      g.style.height = a.offsetHeight + 'px';
      g.style.transform = 'translate(' + a.offsetLeft + 'px,' + a.offsetTop + 'px)';
    };
    nav.addEventListener('mouseover', function (e) {
      var a = e.target.closest('a');
      if (!a || !nav.contains(a)) return;
      if (a.classList.contains('active')) { g.classList.remove('on'); return; }
      if (!g.classList.contains('on')) { g.style.transition = 'none'; move(a); void g.offsetWidth; g.style.transition = ''; }
      move(a); g.classList.add('on');
    });
    nav.addEventListener('mouseleave', function () { g.classList.remove('on'); });
  });

  /* ---------- cards fade up while scrolling (only things that start below the fold) ---------- */
  var REVEAL = '.card, .product-card, .svc-card, .room-card, .choice, .spa-page-grid .spa-card, .howbook-step, .db-kpi, .rp-kpi, .px-stat, .pmx-stat, .rh-stat, .ss-stat, .rp-card, .rp-table-card, .rp-type-stat, .line-item';
  if (!reduce && 'IntersectionObserver' in window && !document.body.classList.contains('is-landing')) {
    var vh = window.innerHeight;
    var items = $$(REVEAL).filter(function (el) {
      if (el.closest('.pp-reveal, [data-no-reveal], .bell-menu, .menu, dialog, .o-dialog, .pmx-dialog')) return false;
      var r = el.getBoundingClientRect();
      return r.top > vh * 0.92 && r.height > 0;
    });
    var io = new IntersectionObserver(function (entries) {
      var batch = entries.filter(function (en) { return en.isIntersecting; });
      batch.forEach(function (en, i) {
        var el = en.target;
        io.unobserve(el);
        el.style.setProperty('--pp-d', Math.min(i, 6) * 70 + 'ms');
        el.classList.add('pp-in');
        // hand the element back to its own styles (hover lifts etc.) once it has arrived
        setTimeout(function () { el.classList.remove('pp-reveal', 'pp-in'); el.style.removeProperty('--pp-d'); }, 700 + Math.min(i, 6) * 70);
      });
    }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });
    items.forEach(function (el) { el.classList.add('pp-reveal'); io.observe(el); });
  }

  /* ---------- back to top ---------- */
  var top = document.querySelector('.back-top');
  if (top) {
    var ticking = false;
    var onScroll = function () {
      ticking = false;
      var max = document.documentElement.scrollHeight - window.innerHeight;
      var p = max > 0 ? Math.min(1, window.scrollY / max) : 0;
      top.style.setProperty('--pp-p', p.toFixed(3));
      top.classList.toggle('show', window.scrollY > window.innerHeight * 0.6);
    };
    window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } }, { passive: true });
    onScroll();
  }

  /* ---------- bell rings once when the real-time refresh brings a new notification ---------- */
  document.addEventListener('peko:live', function (e) {
    var region = e.detail && e.detail.region;
    if (!region || !/bell/.test(region.getAttribute('data-live') || '')) return;
    var s = region.querySelector('summary.has-unread');
    if (!s) return;
    s.classList.remove('pp-ring-now'); void s.offsetWidth; s.classList.add('pp-ring-now');
    setTimeout(function () { s.classList.remove('pp-ring-now'); }, 2000);
  });

  /* ---------- the product flies into the cart ---------- */
  function cartTarget() {
    var list = $$('[data-cart-link]');
    for (var i = 0; i < list.length; i++) {
      var r = list[i].getBoundingClientRect();
      if (r.width && r.height && r.bottom > 0 && r.top < window.innerHeight) return { el: list[i], r: r };
    }
    return { el: list[0] || null, r: { left: window.innerWidth - 70, top: 20, width: 40, height: 40 } };
  }
  function gulp(el) {
    if (!el) return;
    el.classList.remove('pp-gulp'); void el.offsetWidth; el.classList.add('pp-gulp');
    setTimeout(function () { el.classList.remove('pp-gulp'); }, 600);
  }
  // starts at once (no waiting for the server); returns { cancel } so cart.js can stop it if the add fails.
  // if onLand() returns false, the cart does not "gulp" (the server already said no).
  window.pekoFlyToCart = function (form, qty, onLand) {
    var t = cartTarget();
    var landed = false, none = { cancel: function () {} };
    var land = function () {
      if (landed) return;
      landed = true;
      if (onLand && onLand() === false) return;
      gulp(t.el);
      var plus = document.createElement('span');
      plus.className = 'pp-plus';
      plus.textContent = '+' + (qty || 1);
      plus.style.left = (t.r.left + t.r.width / 2) + 'px';
      plus.style.top = (t.r.top + t.r.height + 4) + 'px';
      document.body.appendChild(plus);
      setTimeout(function () { plus.remove(); }, 950);
    };
    if (reduce || !document.body.animate) { land(); return none; }
    var card = form && (form.closest('.product-card') || document.querySelector('[data-fly-img]'));
    var img = card && (card.matches && card.matches('[data-fly-img]') ? card : card.querySelector('.thumb img, [data-fly-img]'));
    var from = img ? img.getBoundingClientRect() : (form ? form.getBoundingClientRect() : null);
    if (!from || !from.width) { land(); return none; }
    var size = Math.min(110, Math.max(56, from.width * 0.5));
    var fly;
    if (img && img.tagName === 'IMG' && img.currentSrc) {
      fly = document.createElement('img');
      fly.src = img.currentSrc; fly.alt = '';
    } else {
      fly = document.createElement('span');
      fly.className = 'pp-fly-dot';
      fly.innerHTML = '<svg width="26" height="26" viewBox="0 0 64 64" fill="currentColor" aria-hidden="true"><ellipse cx="32" cy="42" rx="14" ry="12"/><ellipse cx="14" cy="26" rx="6" ry="8"/><ellipse cx="26" cy="15" rx="6" ry="8"/><ellipse cx="38" cy="15" rx="6" ry="8"/><ellipse cx="50" cy="26" rx="6" ry="8"/></svg>';
    }
    fly.classList.add('pp-fly');
    fly.style.width = fly.style.height = size + 'px';
    document.body.appendChild(fly);
    var x0 = from.left + from.width / 2 - size / 2, y0 = from.top + from.height / 2 - size / 2;
    var x1 = t.r.left + t.r.width / 2 - size / 2, y1 = t.r.top + t.r.height / 2 - size / 2;
    // rise first, then glide into the cart (the curve always stays on screen)
    var midX = x0 + (x1 - x0) * 0.22, midY = Math.max(8, y0 - Math.max(60, (y0 - y1) * 0.6));
    var anim = fly.animate([
      { transform: 'translate(' + x0 + 'px,' + y0 + 'px) scale(1) rotate(0deg)', opacity: 1 },
      { transform: 'translate(' + midX + 'px,' + midY + 'px) scale(.7) rotate(-12deg)', opacity: 1, offset: 0.42 },
      { transform: 'translate(' + x1 + 'px,' + y1 + 'px) scale(.18) rotate(8deg)', opacity: 0.35 }
    ], { duration: 820, easing: 'cubic-bezier(.45,0,.25,1)' });
    anim.onfinish = function () { fly.remove(); land(); };
    setTimeout(function () { if (!landed) { fly.remove(); land(); } }, 1400);   // tab in background: never lose the badge update
    return {
      cancel: function () {   // the add failed: the picture fades away instead of landing
        if (landed) return;
        landed = true; anim.pause();
        fly.animate([{ opacity: getComputedStyle(fly).opacity }, { opacity: 0 }], { duration: 200 }).onfinish = function () { fly.remove(); };
      }
    };
  };
})();
