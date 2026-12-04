/* Peko Paw v2.2 – shop & cart without page reloads.
 *
 *  - Product cards / product page: choose a quantity, "Add to cart" → stays on the page,
 *    header badge updates, a small toast confirms (never goes to checkout).
 *    "Buy now" (data-no-ajax) is the only button that goes to checkout, because the shopper asked for it.
 *  - Cart page: quantity changes and removals update the line, totals and badge immediately
 *    (optimistic), then the server's numbers are applied; on error the old value comes back.
 *  - Works without JavaScript too (normal form posts).
 */
(function () {
  'use strict';
  var token = (document.querySelector('meta[name="csrf-token"]') || {}).content;
  var cartLink = document.querySelector('[data-cart-link]');
  var cartUrl = cartLink ? cartLink.href : '/cart';
  var summaryUrl = cartLink ? cartLink.getAttribute('data-summary') : '/cart/summary';

  function ks(n) { return Math.round(n).toLocaleString('en-US') + ' Ks'; }

  /* ---------- toast ---------- */
  function toast(msg, kind, link) {
    var box = document.getElementById('shop-toasts');
    if (!box) {
      box = document.createElement('div');
      box.id = 'shop-toasts';
      box.className = 'toasts';
      box.setAttribute('aria-live', 'polite');
      document.body.appendChild(box);
    }
    var t = document.createElement('div');
    t.className = 'toast' + (kind === 'error' ? ' toast-error' : '');
    t.setAttribute('role', kind === 'error' ? 'alert' : 'status');
    var p = document.createElement('span');
    p.textContent = msg;
    t.appendChild(p);
    if (link && link.onClick) {   // v6: an action button, e.g. "Undo"
      var ub = document.createElement('button');
      ub.type = 'button'; ub.textContent = link.text; ub.className = 'toast-link toast-action';
      ub.onclick = function () { ub.disabled = true; link.onClick(); t.remove(); };
      t.appendChild(ub);
    } else if (link) {
      var a = document.createElement('a');
      a.href = link.href; a.textContent = link.text; a.className = 'toast-link';
      t.appendChild(a);
    }
    var x = document.createElement('button');
    x.type = 'button'; x.className = 'toast-x'; x.setAttribute('aria-label', 'Close'); x.textContent = '×';
    x.onclick = function () { t.remove(); };
    t.appendChild(x);
    box.appendChild(t);
    requestAnimationFrame(function () { t.classList.add('in'); });
    setTimeout(function () { t.classList.remove('in'); setTimeout(function () { t.remove(); }, 300); }, kind === 'error' ? 6000 : (link && link.onClick ? 6000 : 3800));
  }
  window.pekoToast = toast;

  /* ---------- header badge ---------- */
  function setBadge(count) {
    document.querySelectorAll('[data-cart-count]').forEach(function (b) {
      b.textContent = count;
      b.hidden = !(count > 0);
      b.classList.remove('bump'); void b.offsetWidth; b.classList.add('bump');
    });
    document.querySelectorAll('[data-cart-link]').forEach(function (a) {
      a.setAttribute('aria-label', 'Cart, ' + count + (count === 1 ? ' item' : ' items'));
    });
  }
  window.pekoSetCartBadge = setBadge;

  function send(method, url, body) {
    var fd = body instanceof FormData ? body : new FormData();
    if (method !== 'POST') fd.append('_method', method);
    return fetch(url, {
      method: 'POST', body: fd, credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': token || '' }
    }).then(function (r) {
      if (r.status === 419) { location.reload(); throw new Error('expired'); }
      return r.json().catch(function () { return { ok: false, message: 'Something went wrong. Please try again.' }; })
        .then(function (j) { j._status = r.status; return j; });
    });
  }

  /* ---------- quantity → subtotal on cards and the product page ---------- */
  function clampInput(input) {
    var min = parseInt(input.min || '1', 10), max = parseInt(input.max || '99', 10);
    var v = parseInt(input.value, 10);
    if (isNaN(v)) v = min;
    var c = Math.max(min, Math.min(max, v));
    if (String(c) !== input.value) input.value = c;
    return { value: c, capped: v > max };
  }
  function showSubtotal(form) {
    var input = form.querySelector('input[name="quantity"]');
    var price = parseFloat(form.getAttribute('data-price') || '0');
    if (!input || !price) return;
    var q = clampInput(input).value;
    var sub = form.querySelector('[data-subtotal]') || (form.closest('.product-card') || form).querySelector('[data-card-subtotal]');
    if (!sub) return;
    sub.textContent = sub.hasAttribute('data-card-subtotal') ? (q > 1 ? q + ' × = ' + ks(price * q) : '') : ks(price * q);
    if (sub.hasAttribute('data-card-subtotal')) sub.hidden = q <= 1;
  }
  document.addEventListener('change', function (e) {
    var input = e.target;
    if (input.name !== 'quantity') return;
    var add = input.closest('form[data-cart-add]');
    if (add) {
      var c = clampInput(input);
      if (c.capped) toast('Only ' + input.max + ' in stock.', 'error');
      showSubtotal(add);
    }
  });
  document.addEventListener('input', function (e) {
    var add = e.target.name === 'quantity' && e.target.closest('form[data-cart-add]');
    if (add && e.target.value !== '') showSubtotal(add);
  });

  /* ---------- add to cart (stay on the page) ---------- */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.matches('form[data-cart-add]')) return;
    var submitter = e.submitter;
    if (submitter && submitter.hasAttribute('data-no-ajax')) return;   // "Buy now"
    if (!window.fetch || !window.FormData) return;
    e.preventDefault();

    var btn = form.querySelector('button[type="submit"]:not([data-no-ajax])');
    if (btn.disabled) return;
    var input = form.querySelector('input[name="quantity"]');
    if (input) clampInput(input);
    var label = btn.innerHTML;
    btn.disabled = true; btn.classList.add('is-loading'); btn.textContent = 'Adding…';

    var qty = input ? (parseInt(input.value, 10) || 1) : 1;
    // v5.1: the picture starts flying right away while the server saves the item;
    // the badge changes when both are done (flight landed + server said OK)
    var res = null, landed = false;
    var flight = window.pekoFlyToCart ? window.pekoFlyToCart(form, qty, function () {
      landed = true;
      if (res && res.ok) setBadge(res.count);
      return !(res && !res.ok);
    }) : null;
    send('POST', form.action, new FormData(form)).then(function (j) {
      res = j;
      if (j.ok) {
        if (landed || !flight) setBadge(j.count);
        btn.classList.remove('is-loading'); btn.classList.add('pp-added');
        btn.textContent = 'Added';
        toast(j.message, 'ok', { href: cartUrl, text: 'View cart (' + j.count + ')' });
        if (input) { input.value = 1; showSubtotal(form); }
        document.dispatchEvent(new CustomEvent('peko:cart', { detail: j }));
        setTimeout(function () { btn.innerHTML = label; btn.disabled = false; btn.classList.remove('is-loading', 'pp-added'); }, 1400);
      } else {
        if (flight) flight.cancel();
        toast(j.message || 'Could not add this product.', 'error');
        btn.innerHTML = label; btn.disabled = false; btn.classList.remove('is-loading');
      }
    }).catch(function (err) {
      if (flight) flight.cancel();
      btn.innerHTML = label; btn.disabled = false; btn.classList.remove('is-loading');
      if (err && err.message === 'expired') return;
      form.submit();   // network trouble: fall back to a normal post
    });
  });

  /* ---------- cart page ---------- */
  var page = document.querySelector('[data-cart-page]');
  function applySummary(j) {
    if (!page) return;
    var set = function (sel, v) { var el = page.querySelector(sel); if (el) el.textContent = v; };
    set('[data-sum-label]', j.count_label);
    set('[data-sum-subtotal]', j.formatted.subtotal);
    set('[data-sum-fee]', j.formatted.delivery_fee);
    set('[data-sum-total]', j.formatted.total);
    set('[data-cart-lines]', '· ' + j.items + (j.items === 1 ? ' product' : ' products'));
    setBadge(j.count);
    if (j.items === 0) location.reload();   // show the empty-cart state
  }
  function optimistic() {
    var sub = 0, count = 0, items = 0;
    page.querySelectorAll('[data-cart-line]').forEach(function (line) {
      if (line.classList.contains('removing')) return;
      var q = parseInt(line.querySelector('input[name="quantity"]').value, 10) || 1;
      var price = parseFloat(line.getAttribute('data-price'));
      line.querySelector('[data-line-total]').textContent = ks(price * q);
      sub += price * q; count += q; items++;
    });
    var fee = parseFloat(page.getAttribute('data-fee') || '0');
    applySummary({ count: count, items: items || 1, count_label: 'Subtotal (' + count + (count === 1 ? ' item' : ' items') + ')',
      formatted: { subtotal: ks(sub), delivery_fee: ks(fee), total: ks(sub + fee) } });
  }

  if (page) {
    var timers = {};
    page.addEventListener('change', function (e) {
      var input = e.target;
      if (input.name !== 'quantity') return;
      var form = input.closest('form[data-cart-qty]');
      var line = input.closest('[data-cart-line]');
      var err = line.querySelector('[data-line-error]');
      var c = clampInput(input);
      if (c.capped) { err.textContent = 'Only ' + input.max + ' in stock.'; err.hidden = false; } else { err.hidden = true; }
      optimistic();
      var id = line.getAttribute('data-cart-line');
      clearTimeout(timers[id]);
      timers[id] = setTimeout(function () {
        line.classList.add('saving');
        var fd = new FormData(form);
        send('PATCH', form.action, fd).then(function (j) {
          line.classList.remove('saving');
          if (j.ok) {
            input.setAttribute('data-last', j.quantity);
            line.querySelector('[data-line-total]').textContent = j.line_total_formatted;
            applySummary(j);
          } else {
            input.value = input.getAttribute('data-last');
            err.textContent = j.message; err.hidden = false;
            optimistic();
            if (j._status === 404) location.reload();
          }
        }).catch(function () {
          line.classList.remove('saving');
          input.value = input.getAttribute('data-last'); optimistic();
          err.textContent = 'Could not update – check your connection.'; err.hidden = false;
        });
      }, 350);
    });

    // Remove (v6): no "are you sure?" pop-up – the line slides away at once and the toast offers "Undo".
    // (capture phase, so the generic confirm handler never runs for this form)
    var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.addEventListener('submit', function (e) {
      var form = e.target;
      if (!form.matches('form[data-cart-remove]') || !window.fetch) return;
      e.preventDefault(); e.stopImmediatePropagation();
      var line = form.closest('[data-cart-line]');
      if (line.classList.contains('removing')) return;
      var id = line.getAttribute('data-cart-line');
      var qty = parseInt((line.querySelector('input[name="quantity"]') || {}).value, 10) || 1;
      line.classList.add('removing');
      var slide = (!calm && line.animate) ? line.animate([{ transform: 'none', opacity: 1 }, { transform: 'translateX(28%)', opacity: 0 }],
        { duration: 300, easing: 'cubic-bezier(.4,0,.2,1)', fill: 'forwards' }) : null;
      optimistic();
      send('DELETE', form.action, new FormData(form)).then(function (j) {
        if (j.ok) {
          setTimeout(function () {
            line.style.maxHeight = line.offsetHeight + 'px';
            requestAnimationFrame(function () { line.classList.add('gone'); });
            setTimeout(function () { line.remove(); applySummary(j); }, 260);
          }, slide ? 220 : 0);
          toast(j.message, 'ok', { text: 'Undo', onClick: function () {
            var fd = new FormData();
            fd.append('product_id', id); fd.append('quantity', qty);
            send('POST', cartUrl, fd).then(function (r) { if (r.ok) location.reload(); else toast(r.message || 'Could not put it back.', 'error'); })
              .catch(function () { toast('Could not put it back – check your connection.', 'error'); });
          } });
        } else {
          if (slide) slide.cancel();
          line.classList.remove('removing'); optimistic(); toast(j.message, 'error');
        }
      }).catch(function () { if (slide) slide.cancel(); line.classList.remove('removing'); optimistic(); toast('Could not remove – check your connection.', 'error'); });
    }, true);
  }

  // Another tab changed the cart (real-time event) → refresh the badge.
  document.addEventListener('peko:cart-sync', function () {
    fetch(summaryUrl, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : null; }).then(function (j) { if (j) setBadge(j.count); });
  });
})();
