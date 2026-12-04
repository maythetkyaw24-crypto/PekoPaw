/* Peko Paw v2.2 – real-time sync for the customer website and the admin panel.
 *
 * Server side: every change to an order / booking / payment and every new customer notice is written to
 * the realtime_events table (app/Observers/RealtimeObserver.php). This script receives those events and:
 *   1. shows a toast for things worth noticing (new order for the admin, "Your order was handed over" for the customer …)
 *   2. refreshes the parts of the open page marked data-live="…" (bell, order status, lists, counters)
 *      by fetching the same page and swapping only those parts – no full reload, no lost scroll position.
 *
 * Efficiency & safety
 *   - Only ONE tab per browser talks to the server (leader election via localStorage); the other tabs get
 *     the events through a BroadcastChannel. Background tabs poll 4× slower. An idle poll is a tiny
 *     "204 No Content" answered from the cache (no database query).
 *   - REALTIME_DRIVER=sse uses one Server-Sent Events stream instead of polling (auto-reconnect with Last-Event-ID).
 *   - Every event has an id: events are processed once per tab and a toast is shown once per browser.
 *   - A part the user is typing in (or has unsaved input in) is not replaced until they leave it.
 *   - Errors back off exponentially (max 60 s); signing out stops the sync.
 */
(function () {
  'use strict';
  var C = window.PEKO_RT;
  if (!C || !window.fetch || !window.DOMParser) return;

  var TAB = Math.random().toString(36).slice(2);
  var LKEY = 'peko-rt-leader-' + C.me;
  var SKEY = 'peko-rt-toasted-' + C.me;
  var cursor = C.cursor || 0;          // newest event id the server has told us about
  var handled = cursor;                // events up to page render time are already in the HTML
  var leader = false, stopped = false, failures = 0, timer = null, es = null;

  function store(fn) { try { return fn(); } catch (e) { return null; } }
  var bc = ('BroadcastChannel' in window) ? store(function () { return new BroadcastChannel('peko-rt-' + C.me); }) : null;
  var coordinated = !!bc && store(function () { localStorage.setItem('peko-rt-x', '1'); localStorage.removeItem('peko-rt-x'); return true; });
  var visible = function () { return document.visibilityState === 'visible'; };

  /* ---------------- leader election (one connection per browser) ---------------- */
  function readLeader() { return store(function () { return JSON.parse(localStorage.getItem(LKEY) || 'null'); }); }
  function writeLeader() { store(function () { localStorage.setItem(LKEY, JSON.stringify({ id: TAB, t: Date.now(), hidden: !visible() })); }); }

  function elect() {
    if (stopped) return;
    if (!coordinated) { if (!leader) start(); return; }
    var l = readLeader();
    if (leader) {
      if (l && l.id !== TAB && Date.now() - l.t < 9000) { stop(); return; }   // another tab took over
      writeLeader();
      return;
    }
    if (!l || Date.now() - l.t > 9000 || (l.hidden && visible())) { writeLeader(); start(); }
  }

  function start() {
    leader = true;
    if (C.driver === 'sse' && window.EventSource) openStream(); else schedule(50);
  }
  function stop() {
    leader = false;
    clearTimeout(timer); timer = null;
    if (es) { es.close(); es = null; }
  }

  /* ---------------- transport: polling ---------------- */
  function schedule(ms) {
    clearTimeout(timer);
    if (ms === undefined) {
      ms = C.every * 1000 * (visible() ? 1 : 4);
      if (failures) ms = Math.min(60000, ms * Math.pow(2, failures));
    }
    timer = setTimeout(poll, ms);
  }
  function poll() {
    timer = null;
    if (!leader || stopped) return;
    fetch(C.poll + '?after=' + cursor, {
      credentials: 'same-origin', cache: 'no-store',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (r) {
      if (r.status === 204) return null;
      if (r.status === 401 || r.status === 403 || r.status === 419) { stopped = true; return null; }
      if (!r.ok) throw new Error('HTTP ' + r.status);
      return r.json();
    }).then(function (data) {
      failures = 0;
      if (data) share(data.events || [], data.cursor || cursor);
    }).catch(function () {
      failures = Math.min(failures + 1, 5);
    }).then(function () {
      if (leader && !stopped) schedule();
    });
  }

  /* ---------------- transport: Server-Sent Events ---------------- */
  function openStream() {
    if (es) es.close();
    es = new EventSource(C.stream + '?after=' + cursor, { withCredentials: true });
    es.onmessage = function (m) {
      failures = 0;
      var ev = store(function () { return JSON.parse(m.data); });
      if (ev) share([ev], Math.max(cursor, ev.id));
    };
    es.addEventListener('cursor', function (m) { share([], Math.max(cursor, parseInt(m.data, 10) || 0)); });
    es.onerror = function () {
      if (es && es.readyState === 2) {        // closed for good (auth / server error) → fall back to polling
        es = null; failures++;
        if (failures > 2) { C.driver = 'poll'; schedule(); } else setTimeout(function () { if (leader) openStream(); }, 3000 * failures);
      }
    };
  }

  /* ---------------- events ---------------- */
  function share(events, newCursor) {
    cursor = Math.max(cursor, newCursor);
    handle(events);
    if (bc) bc.postMessage({ events: events, cursor: cursor });
  }
  if (bc) bc.onmessage = function (m) {
    if (!m.data) return;
    cursor = Math.max(cursor, m.data.cursor || 0);
    handle(m.data.events || []);
  };

  function handle(events) {
    var fresh = events.filter(function (e) { return e.id > handled; });
    if (!fresh.length) return;
    handled = fresh[fresh.length - 1].id;
    var refresh = false;
    fresh.forEach(function (e) {
      if (C.scope === 'user' && e.scope === 'admin') return;   // admin events only matter in the admin panel
      refresh = true;
      var d = e.data || {};
      if (e.type === 'cart.updated') document.dispatchEvent(new CustomEvent('peko:cart-sync'));
      if (d.title && String(d.actor || '') !== String(C.me)) toastOnce(e);
      document.dispatchEvent(new CustomEvent('peko:realtime', { detail: e }));
    });
    if (refresh) scheduleRefresh();
  }

  /* ---------------- toasts (once per browser, in a visible tab) ---------------- */
  function toastOnce(e) {
    if (!visible()) return;
    var seen = parseInt(store(function () { return localStorage.getItem(SKEY); }) || '0', 10);
    if (e.id <= seen) return;
    store(function () { localStorage.setItem(SKEY, String(e.id)); });
    showToast(e.data.title, e.data.message, e.data.url, e.type);
  }
  function showToast(title, message, url, type) {
    var box = document.getElementById('rt-toasts');
    if (!box) {
      box = document.createElement('div');
      box.id = 'rt-toasts'; box.className = 'rt-toasts';
      box.setAttribute('aria-live', 'polite');
      document.body.appendChild(box);
    }
    var t = document.createElement(url ? 'a' : 'div');
    t.className = 'rt-toast rt-' + String(type || '').replace(/\W+/g, '-');
    if (url) t.href = url;
    t.setAttribute('role', 'status');
    var dot = document.createElement('span'); dot.className = 'rt-dot'; dot.setAttribute('aria-hidden', 'true');
    var body = document.createElement('span'); body.className = 'rt-body';
    var b = document.createElement('b'); b.textContent = title;
    body.appendChild(b);
    if (message) { var s = document.createElement('small'); s.textContent = message; body.appendChild(s); }
    var x = document.createElement('button');
    x.type = 'button'; x.className = 'rt-x'; x.setAttribute('aria-label', 'Dismiss'); x.textContent = '×';
    x.addEventListener('click', function (ev) { ev.preventDefault(); ev.stopPropagation(); close(); });
    t.appendChild(dot); t.appendChild(body); t.appendChild(x);
    box.appendChild(t);
    while (box.children.length > 4) box.removeChild(box.firstChild);
    requestAnimationFrame(function () { t.classList.add('in'); });
    var h = setTimeout(close, 8000);
    t.addEventListener('mouseenter', function () { clearTimeout(h); });
    t.addEventListener('mouseleave', function () { h = setTimeout(close, 3000); });
    function close() { t.classList.remove('in'); setTimeout(function () { t.remove(); }, 300); }
  }

  /* ---------------- live regions: refresh only the parts that changed ---------------- */
  var refreshing = false, again = false, rtimer = null;
  function scheduleRefresh() { clearTimeout(rtimer); rtimer = setTimeout(refresh, 250); }

  function refresh() {
    if (!document.querySelector('[data-live]')) return;
    if (refreshing) { again = true; return; }
    refreshing = true;
    fetch(location.href, { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Live-Refresh': '1', 'Accept': 'text/html' } })
      .then(function (r) {
        if (r.redirected && r.url !== location.href && document.body.hasAttribute('data-live-follow')) { location.assign(r.url); return null; }
        return r.ok && !r.redirected ? r.text() : null;
      })
      .then(function (html) {
        if (!html) return;
        var doc = new DOMParser().parseFromString(html, 'text/html');
        document.querySelectorAll('[data-live]').forEach(function (el) {
          var name = el.getAttribute('data-live');
          var fresh = null;
          doc.querySelectorAll('[data-live]').forEach(function (f) { if (!fresh && f.getAttribute('data-live') === name) fresh = f; });
          if (!fresh) return;
          if (busy(el)) { el.setAttribute('data-live-pending', '1'); return; }
          swap(el, fresh);
        });
      })
      .catch(function () {})
      .then(function () { refreshing = false; if (again) { again = false; scheduleRefresh(); } });
  }

  function busy(el) {
    if (el.getAttribute('data-dirty') === '1') return true;
    var a = document.activeElement;
    return !!(a && el.contains(a) && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName) && !/^(submit|button|checkbox|radio)$/.test(a.type));
  }

  function swap(el, fresh) {
    el.removeAttribute('data-live-pending');
    if (el.innerHTML === fresh.innerHTML && el.className === fresh.className) return;
    var opened = Array.prototype.map.call(el.querySelectorAll('details'), function (d) { return d.open; });
    var selfOpen = el.tagName === 'DETAILS' && el.open;
    el.innerHTML = fresh.innerHTML;
    el.className = fresh.className;
    Array.prototype.forEach.call(el.querySelectorAll('details'), function (d, i) { if (opened[i]) d.open = true; });
    if (selfOpen) el.open = true;
    el.classList.add('live-flash');
    setTimeout(function () { el.classList.remove('live-flash'); }, 1600);
    document.dispatchEvent(new CustomEvent('peko:live', { detail: { region: el } }));
  }

  // Remember unsaved input inside live parts; catch up once the user leaves the field / submits.
  document.addEventListener('input', function (e) {
    var r = e.target.closest && e.target.closest('[data-live]');
    if (r && /^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName)) r.setAttribute('data-dirty', '1');
  });
  document.addEventListener('submit', function (e) {
    var r = e.target.closest && e.target.closest('[data-live]');
    if (r) r.removeAttribute('data-dirty');
  });
  document.addEventListener('focusout', function () {
    setTimeout(function () { if (document.querySelector('[data-live-pending]:not([data-dirty])')) scheduleRefresh(); }, 50);
  });

  /* ---------------- lifecycle ---------------- */
  document.addEventListener('visibilitychange', function () {
    if (leader) { writeLeader(); if (visible() && C.driver !== 'sse') schedule(50); }
    else elect();
  });
  window.addEventListener('online', function () { failures = 0; if (leader && C.driver !== 'sse') schedule(50); });
  window.addEventListener('pagehide', function () {
    if (leader && coordinated) { var l = readLeader(); if (l && l.id === TAB) store(function () { localStorage.removeItem(LKEY); }); }
    stop();
    if (bc) bc.close();
  });
  window.addEventListener('storage', function (e) { if (e.key === LKEY && !e.newValue) setTimeout(elect, Math.random() * 400); });

  elect();
  setInterval(elect, 3000);
})();
