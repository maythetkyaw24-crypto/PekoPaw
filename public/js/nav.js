/* Peko Paw v2.2 – smoother page changes (customer website and admin panel).
 *  1. A thin progress bar at the top starts the moment a link or form is used, so a slow page never
 *     looks "frozen".
 *  2. Hover prefetch: when the pointer rests on an internal link (or a finger touches it), the next page
 *     starts loading in the background, so the click opens it almost instantly.
 *     Skipped for downloads, logout, notifications, booking / payment steps, links marked data-no-prefetch,
 *     on slow / data-saver connections, and after 25 prefetches per page.
 */
(function () {
  'use strict';
  var bar = document.createElement('div');
  bar.className = 'nav-progress';
  bar.setAttribute('aria-hidden', 'true');
  document.addEventListener('DOMContentLoaded', function () { document.body.appendChild(bar); });
  var t1, t2;

  function start() {
    clearTimeout(t1); clearTimeout(t2);
    bar.style.transition = 'none'; bar.style.width = '0'; bar.style.opacity = '1';
    void bar.offsetWidth;
    bar.style.transition = 'width 8s cubic-bezier(.1,.7,.2,1), opacity .3s';
    bar.style.width = '85%';
    t2 = setTimeout(done, 15000);   // e.g. a download kept us on the page
  }
  function done() {
    clearTimeout(t2);
    bar.style.transition = 'width .2s, opacity .4s .2s';
    bar.style.width = '100%'; bar.style.opacity = '0';
  }
  window.addEventListener('pageshow', done);

  function internal(a) {
    if (!a || !a.href || a.target && a.target !== '_self' || a.hasAttribute('download')) return false;
    var u;
    try { u = new URL(a.href, location.href); } catch (e) { return false; }
    if (u.origin !== location.origin || !/^https?:$/.test(u.protocol)) return false;
    if (u.pathname === location.pathname && u.search === location.search) return false;   // same page / #anchor
    return u;
  }

  document.addEventListener('click', function (e) {
    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest && e.target.closest('a[href]');
    if (!internal(a) || a.hasAttribute('data-lightbox')) return;
    setTimeout(function () { if (!e.defaultPrevented) start(); }, 0);
  });
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f.target && f.target !== '_self') return;
    setTimeout(function () { if (!e.defaultPrevented) start(); }, 0);
  });

  // ---- hover prefetch ----
  var conn = navigator.connection || {};
  if (conn.saveData || /2g/.test(conn.effectiveType || '') || /^(localhost|127.0.0.1)$/.test(location.hostname)) return;
  var done_ = {}, count = 0, hoverTimer = null;
  // pages whose GET changes something (marks notices read, starts a booking step …) are never prefetched
  var skip = /\/(logout|language|export|proof|download|qr|notifications|realtime)(\/|$|\?)|\/pay(\/|$)|^\/spa(\/|$|\?)|\/stay(\?|$)|\/deposit|\/cancel/;

  function prefetch(a) {
    var u = internal(a);
    if (!u || count >= 25 || a.hasAttribute('data-no-prefetch') || skip.test(u.pathname + u.search)) return;
    var key = u.pathname + u.search;
    if (done_[key]) return;
    done_[key] = 1; count++;
    var l = document.createElement('link');
    l.rel = 'prefetch'; l.href = u.href; l.as = 'document';
    document.head.appendChild(l);
  }
  document.addEventListener('mouseover', function (e) {
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a) return;
    clearTimeout(hoverTimer);
    hoverTimer = setTimeout(function () { prefetch(a); }, 90);
  }, { passive: true });
  document.addEventListener('mouseout', function () { clearTimeout(hoverTimer); }, { passive: true });
  document.addEventListener('touchstart', function (e) {
    var a = e.target.closest && e.target.closest('a[href]');
    if (a) prefetch(a);
  }, { passive: true });
})();
