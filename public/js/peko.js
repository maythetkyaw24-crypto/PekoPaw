/* Peko Paw – customer website interactions (no build step needed) */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var ks = function (n) { return Math.round(n).toLocaleString('en-US') + ' Ks'; };

  // Mobile menu
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-menu-toggle]');
    if (!btn) return;
    var nav = document.getElementById(btn.getAttribute('aria-controls'));
    var open = nav.classList.toggle('open');
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
  });

  // Close the user menu when clicking outside
  document.addEventListener('click', function (e) {
    $$('details.user-menu[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); });
  });

  // Confirm dangerous actions
  document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) e.preventDefault();
  });

  // Quantity steppers
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-qty]');
    if (!b) return;
    var input = b.parentNode.querySelector('input');
    var v = parseInt(input.value || '1', 10) + parseInt(b.getAttribute('data-qty'), 10);
    var max = parseInt(input.max || '99', 10);
    input.value = Math.max(1, Math.min(max, v));
    input.dispatchEvent(new Event('change', { bubbles: true }));
    if (b.hasAttribute('data-submit')) input.form.submit();
  });

  // Product page subtotal
  var pq = $('[data-price-qty]');
  if (pq) {
    var price = parseFloat(pq.getAttribute('data-price-qty'));
    pq.addEventListener('change', function () { $('[data-subtotal]').textContent = ks(price * (parseInt(pq.value, 10) || 1)); });
  }

  // Home booking bar tabs (Pet Hotel / Spa)
  $$('[data-bb-tab]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      $$('[data-bb-tab]').forEach(function (b) { b.classList.toggle('active', b === btn); b.setAttribute('aria-selected', b === btn); });
      $$('[data-bb-panel]').forEach(function (p) { p.hidden = p.getAttribute('data-bb-panel') !== btn.getAttribute('data-bb-tab'); });
    });
  });
  var hotelBar = $('[data-bb-panel="hotel"]');
  if (hotelBar) {
    hotelBar.addEventListener('submit', function (e) {
      var sel = hotelBar.querySelector('select[name="room"]');
      if (sel && sel.value) hotelBar.action = sel.value;
    });
  }

  // Rooms carousel buttons
  $$('[data-scroll]').forEach(function (b) {
    b.addEventListener('click', function () {
      var t = document.getElementById(b.getAttribute('data-target'));
      t.scrollBy({ left: parseInt(b.getAttribute('data-scroll'), 10) * 340, behavior: 'smooth' });
    });
  });

  // Reviews slider
  var slides = $$('[data-slide]');
  if (slides.length > 1) {
    var i = 0;
    var show = function (n) { i = (n + slides.length) % slides.length; slides.forEach(function (s, k) { s.hidden = k !== i; }); var c = $('[data-slide-count]'); if (c) c.textContent = (i + 1) + ' / ' + slides.length; };
    $$('[data-slide-go]').forEach(function (b) { b.addEventListener('click', function () { show(i + parseInt(b.getAttribute('data-slide-go'), 10)); }); });
    show(0);
  }

  // Spa: live "Your spa booking" summary
  var spaForm = $('[data-spa-form]');
  if (spaForm) {
    var update = function () {
      var pkg = spaForm.querySelector('input[name="spa_package_id"]:checked');
      var total = 0, mins = 0, names = [];
      if (pkg) { total += +pkg.dataset.price; mins += +pkg.dataset.min; $('[data-sum-package]').textContent = pkg.dataset.name; }
      $$('input[name="addon_ids[]"]:checked', spaForm).forEach(function (a) { total += +a.dataset.price; mins += +a.dataset.min; names.push(a.dataset.name); });
      $('[data-sum-addons]').textContent = names.length ? names.join(', ') : 'None';
      $('[data-sum-duration]').textContent = mins ? (Math.floor(mins / 60) ? Math.floor(mins / 60) + ' hr ' : '') + (mins % 60 ? (mins % 60) + ' min' : '') : '—';
      $('[data-sum-total]').textContent = ks(total);
      $('[data-sum-deposit]').textContent = ks(total * 0.3);
    };
    spaForm.addEventListener('change', update);
    update();
  }

  // Hotel: pick check-in then check-out on the calendar
  var cal = $('[data-stay-cal]');
  if (cal) {
    var inEl = $('input[name="checkin"]'), outEl = $('input[name="checkout"]');
    var rate = parseFloat(cal.getAttribute('data-rate'));
    var days = $$('.day[data-date]', cal);
    var paint = function () {
      var a = inEl.value, b = outEl.value;
      days.forEach(function (d) {
        var v = d.getAttribute('data-date');
        d.classList.toggle('sel', v === a || v === b);
        d.classList.toggle('in-range', !!(a && b && v > a && v < b));
      });
      var nights = a && b ? Math.round((new Date(b) - new Date(a)) / 86400000) : 0;
      $('[data-stay-dates]').textContent = nights > 0 ? a + ' → ' + b : 'Not selected';
      $('[data-stay-nights]').textContent = nights > 0 ? nights + ' night' + (nights > 1 ? 's' : '') + ' selected' : 'Choose dates';
      $('[data-stay-total]').textContent = ks(Math.max(0, nights) * rate);
      $('[data-stay-deposit]').textContent = ks(Math.max(0, nights) * rate * 0.3);
    };
    // 'YYYY-MM-DD' + n days, in local time (no UTC shift).
    var addDays = function (iso, n) {
      var p = iso.split('-'), dt = new Date(+p[0], +p[1] - 1, +p[2] + n);
      return dt.getFullYear() + '-' + String(dt.getMonth() + 1).padStart(2, '0') + '-' + String(dt.getDate()).padStart(2, '0');
    };
    var maxNights = parseInt(cal.getAttribute('data-max-nights'), 10) || 30;
    var outMinDefault = outEl.getAttribute('min');
    // Check-out must be 1–30 nights after check-in: move the check-out picker's limits with check-in,
    // and clear a check-out that is no longer valid (e.g. check-in moved past it).
    var limitOut = function () {
      if (inEl.value) {
        outEl.min = addDays(inEl.value, 1);
        outEl.max = addDays(inEl.value, maxNights);
        if (outEl.value && (outEl.value <= inEl.value || outEl.value > outEl.max)) outEl.value = '';
      } else {
        outEl.min = outMinDefault || '';
        outEl.removeAttribute('max');
      }
    };
    days.forEach(function (d) {
      d.addEventListener('click', function () {
        if (d.classList.contains('off')) return;
        var v = d.getAttribute('data-date');
        if (!inEl.value || (inEl.value && outEl.value) || v <= inEl.value || v > addDays(inEl.value, maxNights)) { inEl.value = v; outEl.value = ''; }
        else { outEl.value = v; }
        limitOut();
        paint();
      });
    });
    inEl.addEventListener('change', function () { limitOut(); paint(); });
    outEl.addEventListener('change', function () {
      // Typed / picked a check-out on or before check-in → start the stay on that day instead.
      if (outEl.value && inEl.value && outEl.value <= inEl.value) { inEl.value = outEl.value; outEl.value = ''; }
      limitOut();
      paint();
    });
    limitOut();
    paint();
  }

  // Payment method: the QR / account of the selected method is shown by CSS (:has(input:checked)); update the button text.
  $$('[data-method-form]').forEach(function (f) {
    var sync = function () {
      var m = f.querySelector('input[name="payment_method_id"]:checked');
      var lbl = f.querySelector('[data-pay-label]');
      if (!lbl || !m) return;
      var name = m.closest('label').querySelector('b').textContent.trim();
      lbl.textContent = 'Continue with ' + name;
    };
    f.addEventListener('change', sync); sync();
  });

  // Checkout address: new address fields
  $$('[data-address-form]').forEach(function (f) {
    var sync = function () {
      var m = f.querySelector('input[name="address_id"]:checked');
      var box = f.querySelector('[data-new-address]');
      if (box) box.hidden = !(m && m.value === 'new');
    };
    f.addEventListener('change', sync); sync();
  });

  // Copy booking token
  $$('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      navigator.clipboard && navigator.clipboard.writeText(b.getAttribute('data-copy'));
      b.textContent = 'Copied!';
    });
  });

  // Scroll reveal
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) { es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } }); }, { threshold: .12 });
    $$('.reveal').forEach(function (el) { io.observe(el); });
  } else { $$('.reveal').forEach(function (el) { el.classList.add('in'); }); }
})();

/* v4 – same-day spa times: switch off start times as the clock passes them (server checks again on submit). */
(function () {
    var grid = document.querySelector('[data-time-grid]');
    if (!grid) return;
    var lead = parseInt(grid.dataset.lead || '0', 10);
    var skew = parseInt(grid.dataset.serverNow, 10) - Math.floor(Date.now() / 1000);   // trust the shop clock, not the phone's
    var clock = document.querySelector('[data-clock]');
    var warn = document.querySelector('[data-time-expired]');

    function tick() {
        var now = Math.floor(Date.now() / 1000) + skew;
        grid.querySelectorAll('.choice.time-ok').forEach(function (label) {
            if (parseInt(label.dataset.startTs, 10) >= now + lead) return;
            var input = label.querySelector('input');
            if (input.checked && warn) warn.hidden = false;
            input.checked = false;
            input.disabled = true;
            label.classList.remove('time-ok');
            label.classList.add('time-past');
            label.setAttribute('aria-disabled', 'true');
            label.querySelector('[data-state]').textContent = 'Passed';
        });
        if (clock) {
            var d = new Date((now) * 1000);
            clock.textContent = d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', timeZone: grid.dataset.tz || undefined });
        }
        if (!grid.querySelector('.choice.time-ok')) {
            var btn = document.querySelector('form [type="submit"]');
            if (btn && btn.closest('form').contains(grid)) btn.disabled = true;
        }
    }
    tick();
    setInterval(tick, 30000);
    grid.addEventListener('change', function () { if (warn) warn.hidden = true; });
})();
