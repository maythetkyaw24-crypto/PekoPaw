// Mobile menu toggle
document.addEventListener('click', function (e) {
  var btn = e.target.closest('[data-menu-toggle]');
  if (!btn) return;
  var nav = document.getElementById(btn.getAttribute('aria-controls'));
  var open = nav.classList.toggle('open');
  btn.setAttribute('aria-expanded', open ? 'true' : 'false');
});

// Checkout: hide the "new address" fields when a saved address is picked
document.addEventListener('change', function (e) {
  if (e.target.name !== 'address_id') return;
  var box = document.getElementById('new-address');
  if (box) box.hidden = e.target.value !== '';
});

// Confirm dangerous actions
document.addEventListener('submit', function (e) {
  var msg = (e.submitter && e.submitter.getAttribute('data-confirm')) || e.target.getAttribute('data-confirm');
  if (msg && !window.confirm(msg)) e.preventDefault();
});

/* ===================== v2.2 admin ===================== */

// Orders list: bulk "Start processing" / "Mark ready for delivery"
document.addEventListener('change', function (e) {
  var form = e.target.closest('form[data-bulk]');
  if (!form) return;
  if (e.target.matches('[data-bulk-all]')) {
    form.querySelectorAll('[data-bulk-item]').forEach(function (c) { c.checked = e.target.checked; });
  }
  var n = form.querySelectorAll('[data-bulk-item]:checked').length;
  var bar = form.querySelector('[data-bulk-bar]');
  if (bar) { bar.hidden = n === 0; bar.querySelector('[data-bulk-count]').textContent = n; }
});

// Buttons show progress and cannot be double-clicked while an action is running
document.addEventListener('submit', function (e) {
  if (e.defaultPrevented) return;
  var btn = e.submitter || e.target.querySelector('button[type="submit"]');
  if (!btn || btn.hasAttribute('data-no-busy')) return;
  setTimeout(function () {
    if (e.defaultPrevented) return;
    btn.classList.add('is-busy');
    btn.setAttribute('aria-busy', 'true');
    btn.disabled = true;
  }, 0);
});
window.addEventListener('pageshow', function () {
  document.querySelectorAll('.is-busy').forEach(function (b) { b.classList.remove('is-busy'); b.disabled = false; b.removeAttribute('aria-busy'); });
});

// Payment screenshot viewer (lightbox): fit / zoom / rotate / pan, approve or reject without leaving the page
(function () {
  var dlg, img, stage, cap, zoomLabel, approveBtn, rejectBtn, openLink;
  var state = { scale: 1, fit: 1, rot: 0, x: 0, y: 0 };
  var current = null;

  function build() {
    dlg = document.createElement('dialog');
    dlg.className = 'lightbox';
    dlg.setAttribute('aria-label', 'Payment screenshot');
    dlg.innerHTML =
      '<div class="lb-bar">' +
        '<span class="lb-cap"></span>' +
        '<div class="lb-tools">' +
          '<button type="button" data-lb="out" aria-label="Zoom out">−</button>' +
          '<span class="lb-zoom" aria-live="polite">100%</span>' +
          '<button type="button" data-lb="in" aria-label="Zoom in">+</button>' +
          '<button type="button" data-lb="fit">Fit</button>' +
          '<button type="button" data-lb="actual">1:1</button>' +
          '<button type="button" data-lb="rotate" aria-label="Rotate">⟳</button>' +
          '<a class="lb-open" target="_blank" rel="noopener">Open original</a>' +
          '<button type="button" data-lb="close" class="lb-close" aria-label="Close">×</button>' +
        '</div>' +
      '</div>' +
      '<div class="lb-stage"><img alt=""></div>' +
      '<div class="lb-foot">' +
        '<span class="small">Scroll / pinch or use + − to zoom, drag to move. Esc closes.</span>' +
        '<span class="lb-actions"><button type="button" class="btn btn-light btn-sm" data-lb="reject">Reject…</button>' +
        '<button type="button" class="btn btn-coral btn-sm" data-lb="approve">Money received – approve</button></span>' +
      '</div>';
    document.body.appendChild(dlg);
    img = dlg.querySelector('img'); stage = dlg.querySelector('.lb-stage'); cap = dlg.querySelector('.lb-cap');
    zoomLabel = dlg.querySelector('.lb-zoom'); openLink = dlg.querySelector('.lb-open');
    approveBtn = dlg.querySelector('[data-lb="approve"]'); rejectBtn = dlg.querySelector('[data-lb="reject"]');

    dlg.addEventListener('click', function (e) {
      if (e.target === dlg) return dlg.close();                 // backdrop
      var b = e.target.closest('[data-lb]'); if (!b) return;
      var a = b.getAttribute('data-lb');
      if (a === 'close') dlg.close();
      if (a === 'in') zoom(1.25);
      if (a === 'out') zoom(0.8);
      if (a === 'fit') fit();
      if (a === 'actual') { state.scale = 1; state.x = state.y = 0; apply(); }
      if (a === 'rotate') { state.rot = (state.rot + 90) % 360; fit(); }
      if (a === 'approve' && current) { var f = document.getElementById(current.getAttribute('data-approve')); dlg.close(); if (f) f.requestSubmit ? f.requestSubmit() : f.submit(); }
      if (a === 'reject' && current) {
        var r = document.getElementById(current.getAttribute('data-reject'));
        dlg.close();
        if (r) { r.scrollIntoView({ block: 'center', behavior: 'smooth' }); var inp = r.querySelector('input[name="reason"]'); if (inp) setTimeout(function () { inp.focus(); }, 300); }
      }
    });
    dlg.addEventListener('keydown', function (e) {
      if (e.key === '+' || e.key === '=') zoom(1.25);
      else if (e.key === '-') zoom(0.8);
      else if (e.key === '0') fit();
      else if (e.key === 'r' || e.key === 'R') { state.rot = (state.rot + 90) % 360; fit(); }
    });
    stage.addEventListener('wheel', function (e) { e.preventDefault(); zoom(e.deltaY < 0 ? 1.12 : 0.89); }, { passive: false });
    var drag = null;
    stage.addEventListener('pointerdown', function (e) { drag = { x: e.clientX - state.x, y: e.clientY - state.y }; stage.setPointerCapture(e.pointerId); stage.classList.add('dragging'); });
    stage.addEventListener('pointermove', function (e) { if (!drag) return; state.x = e.clientX - drag.x; state.y = e.clientY - drag.y; apply(); });
    stage.addEventListener('pointerup', function () { drag = null; stage.classList.remove('dragging'); });
    img.addEventListener('load', fit);
    window.addEventListener('resize', function () { if (dlg.open) fit(); });
    dlg.addEventListener('close', function () { img.removeAttribute('src'); if (current) current.focus(); });
  }

  function apply() {
    img.style.transform = 'translate(' + state.x + 'px,' + state.y + 'px) rotate(' + state.rot + 'deg) scale(' + state.scale + ')';
    zoomLabel.textContent = Math.round(state.scale * 100) + '%';
  }
  function fit() {
    if (!img.naturalWidth) return;
    var side = state.rot % 180 !== 0;
    var w = side ? img.naturalHeight : img.naturalWidth, h = side ? img.naturalWidth : img.naturalHeight;
    var sw = stage.clientWidth - 24, sh = stage.clientHeight - 24;
    state.scale = Math.min(sw / w, sh / h, 4);   // whole image visible, aspect ratio kept
    state.x = state.y = 0;
    apply();
  }
  function zoom(f) { state.scale = Math.max(0.1, Math.min(8, state.scale * f)); apply(); }

  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[data-lightbox]');
    if (!a || e.ctrlKey || e.metaKey || e.shiftKey || !window.HTMLDialogElement) return;
    e.preventDefault();
    if (!dlg) build();
    current = a;
    state = { scale: 1, fit: 1, rot: 0, x: 0, y: 0 };
    cap.textContent = a.getAttribute('data-caption') || '';
    openLink.href = a.href;
    var can = a.hasAttribute('data-approve') && document.getElementById(a.getAttribute('data-approve'));
    approveBtn.hidden = rejectBtn.hidden = !can;
    img.style.transform = '';
    img.src = a.href;
    dlg.showModal();
    if (img.complete) fit();
  });
})();

/* ===================== v2.3 admin orders ===================== */
(function () {
  function open(id) { var d = document.getElementById(id); if (d && d.showModal) { d.showModal(); var f = d.querySelector('input:not([type=hidden]):not([type=checkbox])'); if (f) setTimeout(function () { f.focus(); f.select && f.select(); }, 30); } return d; }

  document.addEventListener('click', function (e) {
    var t;
    if ((t = e.target.closest('[data-open-dialog]'))) { open(t.getAttribute('data-open-dialog')); return; }
    if ((t = e.target.closest('[data-close-dialog]'))) { var d = t.closest('dialog'); if (d) d.close(); return; }
    if (e.target.matches && e.target.matches('dialog.o-dialog')) { e.target.close(); return; }   // backdrop click

    // Courier chips fill the provider field (dialog and order page)
    if ((t = e.target.closest('[data-provider]'))) {
      var inp = document.getElementById(t.getAttribute('data-provider-for') || 'ho-provider');
      if (!inp) return;
      inp.value = t.getAttribute('data-provider');
      t.parentNode.querySelectorAll('[data-provider]').forEach(function (c) { c.classList.toggle('on', c === t); });
      inp.focus();
      return;
    }

    // Hand over one order (from its row) …
    var dlg = document.getElementById('handover-dialog');
    if (!dlg) return;
    var form = dlg.querySelector('[data-handover-form]'), box = dlg.querySelector('[data-ho-orders]');
    if ((t = e.target.closest('[data-handover]'))) {
      form.action = t.getAttribute('data-url');
      box.innerHTML = '';
      dlg.querySelector('[data-ho-code]').textContent = 'Order ' + t.getAttribute('data-code');
      dlg.querySelector('[data-ho-tracking]').hidden = false;
      open('handover-dialog');
      return;
    }
    // … or every ticked order with the same courier
    if ((t = e.target.closest('[data-handover-bulk]'))) {
      var bulk = document.getElementById('bulk-form');
      var ids = Array.prototype.map.call(bulk.querySelectorAll('[data-bulk-item]:checked'), function (c) { return c.value; });
      if (!ids.length) return;
      form.action = bulk.action;
      box.innerHTML = ids.map(function (id) { return '<input type="hidden" name="orders[]" value="' + id + '">'; }).join('');
      dlg.querySelector('[data-ho-code]').textContent = ids.length + ' selected order' + (ids.length > 1 ? 's' : '') + ' (orders that cannot be handed over yet are skipped)';
      dlg.querySelector('[data-ho-tracking]').hidden = ids.length > 1;
      open('handover-dialog');
    }
  });
  document.addEventListener('input', function (e) {
    if (e.target.name !== 'provider') return;
    var chips = e.target.parentNode.querySelectorAll('[data-provider]');
    chips.forEach(function (c) { c.classList.toggle('on', c.getAttribute('data-provider') === e.target.value); });
  });
})();
