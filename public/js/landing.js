/* Peko Paw v5 – landing page (home) only.
 *  1. floating paws on a canvas behind the hero (they move away from the mouse)
 *  2. paw-print trail + paw "stamps" on click (mouse only)
 *  3. hero: words rise, picture layers follow the mouse (parallax)
 *  4. scroll-triggered entrances, count-up numbers, marquee that leans while scrolling
 *  5. 3D tilt with a light reflection (spa cards, "what we offer" tiles)
 *  6. infinite product slider: drag / swipe, arrows, keyboard; moves on by itself, slowly, when nobody touches it
 * "Reduce motion" keeps everything still (no canvas, no trail, no auto-play).
 */
(function () {
  'use strict';
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var PAW = '<svg viewBox="0 0 64 64" fill="currentColor" aria-hidden="true"><ellipse cx="32" cy="42" rx="14" ry="12"/><ellipse cx="14" cy="26" rx="6" ry="8"/><ellipse cx="26" cy="15" rx="6" ry="8"/><ellipse cx="38" cy="15" rx="6" ry="8"/><ellipse cx="50" cy="26" rx="6" ry="8"/></svg>';

  /* ================= 0. page-wide sky: soft blobs + a few rising paws ================= */
  (function sky() {
    var sky = $('.lp-sky');
    if (!sky || reduce) return;
    var n = window.innerWidth < 700 ? 5 : 9;
    for (var i = 0; i < n; i++) {
      var p = document.createElement('span');
      p.className = 'paw';
      var size = 16 + Math.random() * 26;
      p.style.cssText = 'left:' + (Math.random() * 96) + 'vw;width:' + size + 'px;height:' + size + 'px;animation-duration:' + (26 + Math.random() * 22) + 's;animation-delay:-' + (Math.random() * 40) + 's;--r:' + (Math.random() * 60 - 30) + 'deg;--o:' + (0.08 + Math.random() * 0.1).toFixed(2);
      p.innerHTML = PAW;
      sky.appendChild(p);
    }
  })();

  /* ================= 1. hero canvas: floating paws & bubbles ================= */
  (function heroCanvas() {
    var canvas = $('[data-lp-canvas]');
    if (!canvas || reduce || !canvas.getContext) return;
    var hero = canvas.parentNode, ctx = canvas.getContext('2d');
    var dpr = Math.min(2, window.devicePixelRatio || 1), W = 0, H = 0, parts = [], mouse = { x: -999, y: -999 }, running = false, last = 0;
    var colors = ['110,142,42', '170,177,126', '194,216,126', '78,102,28'];
    function resize() {
      W = hero.clientWidth; H = hero.clientHeight;
      canvas.width = W * dpr; canvas.height = H * dpr;
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }
    function make(initial) {
      var paw = Math.random() < 0.6;
      return {
        x: Math.random() * W, y: initial ? Math.random() * H : H + 30,
        s: paw ? 10 + Math.random() * 16 : 3 + Math.random() * 6,
        vy: 0.12 + Math.random() * 0.3, sway: Math.random() * Math.PI * 2, swaySp: 0.004 + Math.random() * 0.01,
        rot: Math.random() * Math.PI, vr: (Math.random() - 0.5) * 0.004,
        a: paw ? 0.08 + Math.random() * 0.14 : 0.12 + Math.random() * 0.18, paw: paw,
        c: colors[(Math.random() * colors.length) | 0], ox: 0, oy: 0
      };
    }
    function drawPaw(p) {
      ctx.save();
      ctx.translate(p.x + p.ox, p.y + p.oy); ctx.rotate(p.rot); ctx.scale(p.s / 64, p.s / 64);
      ctx.fillStyle = 'rgba(' + p.c + ',' + p.a + ')';
      ctx.beginPath();
      [[0, 10, 14, 12], [-18, -6, 6, 8], [-6, -17, 6, 8], [6, -17, 6, 8], [18, -6, 6, 8]].forEach(function (e) {
        ctx.moveTo(e[0] + e[2], e[1]); ctx.ellipse(e[0], e[1], e[2], e[3], 0, 0, Math.PI * 2);
      });
      ctx.fill(); ctx.restore();
    }
    function frame(t) {
      if (!running) return;
      var dt = Math.min(3, (t - last) / 16.7 || 1); last = t;
      ctx.clearRect(0, 0, W, H);
      for (var i = 0; i < parts.length; i++) {
        var p = parts[i];
        p.y -= p.vy * dt; p.sway += p.swaySp * dt; p.x += Math.sin(p.sway) * 0.25 * dt; p.rot += p.vr * dt;
        var dx = p.x - mouse.x, dy = p.y - mouse.y, d2 = dx * dx + dy * dy;
        if (d2 < 140 * 140) { var d = Math.sqrt(d2) || 1, f = (140 - d) / 140 * 26; p.ox += (dx / d * f - p.ox) * 0.08; p.oy += (dy / d * f - p.oy) * 0.08; }
        else { p.ox *= 0.94; p.oy *= 0.94; }
        if (p.y < -40) parts[i] = make(false);
        if (p.paw) drawPaw(p);
        else { ctx.beginPath(); ctx.fillStyle = 'rgba(' + p.c + ',' + p.a + ')'; ctx.arc(p.x + p.ox, p.y + p.oy, p.s, 0, Math.PI * 2); ctx.fill(); }
      }
      requestAnimationFrame(frame);
    }
    function start() { if (!running && !document.hidden) { running = true; last = performance.now(); requestAnimationFrame(frame); } }
    function stop() { running = false; }
    resize();
    var count = W < 700 ? 12 : 24;
    for (var i = 0; i < count; i++) parts.push(make(true));
    window.addEventListener('resize', resize);
    hero.addEventListener('pointermove', function (e) { var r = hero.getBoundingClientRect(); mouse.x = e.clientX - r.left; mouse.y = e.clientY - r.top; });
    hero.addEventListener('pointerleave', function () { mouse.x = mouse.y = -999; });
    new IntersectionObserver(function (en) { en[0].isIntersecting ? start() : stop(); }).observe(hero);
    document.addEventListener('visibilitychange', function () { document.hidden ? stop() : start(); });
  })();

  /* ================= 2. paw-print trail & click stamps (mouse only) ================= */
  (function trail() {
    if (reduce || !finePointer) return;
    var pool = [], idx = 0, lastX = null, lastY = null, dist = 0, side = 1;
    for (var i = 0; i < 16; i++) {
      var el = document.createElement('span');
      el.className = 'lp-trail'; el.setAttribute('aria-hidden', 'true'); el.innerHTML = PAW;
      document.body.appendChild(el); pool.push(el);
    }
    document.addEventListener('pointermove', function (e) {
      if (e.pointerType !== 'mouse') return;
      if (lastX === null) { lastX = e.clientX; lastY = e.clientY; return; }
      var dx = e.clientX - lastX, dy = e.clientY - lastY;
      dist += Math.sqrt(dx * dx + dy * dy);
      if (dist < 46) return;
      dist = 0;
      var ang = Math.atan2(dy, dx), deg = ang * 180 / Math.PI + 90;
      side = -side;
      var ox = Math.cos(ang + Math.PI / 2) * 7 * side, oy = Math.sin(ang + Math.PI / 2) * 7 * side;
      var el = pool[idx++ % pool.length];
      el.getAnimations().forEach(function (a) { a.cancel(); });
      el.animate([
        { transform: 'translate(' + (e.clientX + ox) + 'px,' + (e.clientY + oy) + 'px) rotate(' + deg + 'deg) scale(.6)', opacity: 0.55 },
        { transform: 'translate(' + (e.clientX + ox) + 'px,' + (e.clientY + oy) + 'px) rotate(' + deg + 'deg) scale(1)', opacity: 0 }
      ], { duration: 1100, easing: 'ease-out' });
      lastX = e.clientX; lastY = e.clientY;
    }, { passive: true });
    document.addEventListener('pointerdown', function (e) {
      if (e.pointerType !== 'mouse' || e.button !== 0) return;
      for (var i = 0; i < 6; i++) {
        var s = document.createElement('span');
        s.className = 'lp-stamp'; s.setAttribute('aria-hidden', 'true'); s.innerHTML = PAW;
        document.body.appendChild(s);
        var a = (Math.PI * 2 / 6) * i + Math.random() * 0.4, r = 26 + Math.random() * 18;
        s.animate([
          { transform: 'translate(' + e.clientX + 'px,' + e.clientY + 'px) scale(.3) rotate(0deg)', opacity: 0.9 },
          { transform: 'translate(' + (e.clientX + Math.cos(a) * r) + 'px,' + (e.clientY + Math.sin(a) * r) + 'px) scale(1) rotate(' + (a * 57 + 90) + 'deg)', opacity: 0 }
        ], { duration: 650, easing: 'cubic-bezier(.22,1,.36,1)' }).onfinish = (function (n) { return function () { n.remove(); }; })(s);
      }
    }, { passive: true });
  })();

  /* ================= 3. split titles into words ================= */
  function splitWords(el) {
    if (el.dataset.lpSplit) return;
    el.dataset.lpSplit = '1';
    var i = 0;
    (function walk(node) {
      Array.prototype.slice.call(node.childNodes).forEach(function (c) {
        if (c.nodeType === 3) {
          var parts = c.textContent.split(/(\s+)/), frag = document.createDocumentFragment();
          parts.forEach(function (w) {
            if (!w) return;
            if (/^\s+$/.test(w)) { frag.appendChild(document.createTextNode(w)); return; }
            var outer = document.createElement('span'); outer.className = 'lp-w';
            var inner = document.createElement('span'); inner.textContent = w; inner.style.setProperty('--i', i++);
            outer.appendChild(inner); frag.appendChild(outer);
          });
          c.parentNode.replaceChild(frag, c);
        } else if (c.nodeType === 1 && !c.matches('svg, .lp-w')) {
          if (c.matches('.lp-squig')) {   // keep the squiggle word whole
            var w = document.createElement('span'); w.className = 'lp-w';
            var inner = document.createElement('span'); inner.style.setProperty('--i', i++);
            c.parentNode.insertBefore(w, c); inner.appendChild(c); w.appendChild(inner);
          } else walk(c);
        }
      });
    })(el);
  }

  /* ================= 4. hero ================= */
  var heroTitle = $('.hero h1');
  if (heroTitle && !reduce) {
    splitWords(heroTitle);
    heroTitle.style.setProperty('--lp-d', '200ms');
    requestAnimationFrame(function () { requestAnimationFrame(function () { heroTitle.classList.add('lp-words-in'); }); });
  }
  (function parallax() {
    var art = $('.hero-art'), hero = $('.hero');
    if (!art || reduce || !finePointer) return;
    var raf = 0, tx = 0, ty = 0;
    hero.addEventListener('pointermove', function (e) {
      var r = hero.getBoundingClientRect();
      tx = ((e.clientX - r.left) / r.width - 0.5) * 2; ty = ((e.clientY - r.top) / r.height - 0.5) * 2;
      if (!raf) raf = requestAnimationFrame(function () { raf = 0; art.style.setProperty('--px', tx.toFixed(3)); art.style.setProperty('--py', ty.toFixed(3)); });
    });
    hero.addEventListener('pointerleave', function () { art.style.setProperty('--px', 0); art.style.setProperty('--py', 0); });
  })();

  /* ================= 5. scroll-triggered entrances ================= */
  function group(sel, kind) {
    $$(sel).forEach(function (box) {
      Array.prototype.slice.call(box.children).forEach(function (c, i) {
        c.classList.add('lp-item'); if (kind) c.classList.add(kind);
        c.style.setProperty('--i', Math.min(i, 8));
      });
      box.setAttribute('data-lp-watch', '');
    });
  }
  if (!reduce && 'IntersectionObserver' in window) {
    $$('main section h2').forEach(function (h) { if (!h.closest('.hero')) { splitWords(h); h.setAttribute('data-lp-watch', 'words'); } });
    group('.bento'); group('.circles', 'lp-pop'); group('.rooms'); group('.gallery', 'lp-pop'); group('.howto', 'lp-left');
    group('.rating-cards'); group('.stats'); group('.promises', 'lp-left'); group('.faq'); group('.brands', 'lp-pop'); group('.spa-grid'); group('.alacarte');
    // the photo frame is watched (a fully clipped photo never counts as "on screen" by itself)
    $$('.about-art .arch').forEach(function (a) { a.classList.add('lp-clip'); a.parentNode.setAttribute('data-lp-watch', ''); });
    $$('.about-art .stamp').forEach(function (s) { s.classList.add('lp-spin-in'); s.parentNode.setAttribute('data-lp-watch', ''); });

    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        var el = en.target, mode = el.getAttribute('data-lp-watch');
        io.unobserve(el);
        el.classList.add(mode === 'words' ? 'lp-words-in' : 'lp-in');
        $$('[data-count]', el).concat(el.matches('[data-count]') ? [el] : []).forEach(countUp);
        // after the entrance, give the elements back their own hover styles
        setTimeout(function () {
          $$('.lp-item', el).forEach(function (c) { c.classList.remove('lp-item', 'lp-pop', 'lp-left'); c.style.removeProperty('--i'); });
          $$('.lp-clip', el).forEach(function (c) { c.classList.remove('lp-clip'); });
        }, 2200);
      });
    }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
    $$('[data-lp-watch]').forEach(function (el) { io.observe(el); });
  }

  /* count-up numbers: 12+, 4.9, 1,240+ … (24/7 and other text stay as they are) */
  $$('.stats b, .rating-cards b, .about-art .stamp b').forEach(function (b) {
    var m = b.textContent.trim().match(/^([\d,]+(?:\.\d+)?)(\+?)$/);
    if (m) b.setAttribute('data-count', '');
  });
  function countUp(el) {
    if (reduce || el.dataset.counted) return;
    el.dataset.counted = '1';
    var m = el.textContent.trim().match(/^([\d,]+(?:\.\d+)?)(\+?)$/);
    if (!m) return;
    var target = parseFloat(m[1].replace(/,/g, '')), dec = (m[1].split('.')[1] || '').length, plus = m[2], t0 = performance.now(), dur = 1400;
    (function step(t) {
      var k = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - k, 3);
      var v = target * e;
      el.textContent = (dec ? v.toFixed(dec) : Math.round(v).toLocaleString('en-US')) + plus;
      if (k < 1) requestAnimationFrame(step);
    })(t0);
  }

  /* marquee leans / speeds up with scroll speed */
  (function marquee() {
    var track = $('.marquee .track');
    if (!track || reduce || !track.getAnimations) return;
    var lastY = window.scrollY, boost = 0, raf = 0;
    function tick() {
      raf = 0;
      boost *= 0.9;
      var anims = track.getAnimations();
      if (anims[0]) anims[0].playbackRate = 1 + Math.min(5, boost);
      track.style.transform = 'skewX(' + (-Math.min(8, boost * 2)).toFixed(2) + 'deg)';
      if (boost > 0.02) raf = requestAnimationFrame(tick);
    }
    window.addEventListener('scroll', function () {
      var y = window.scrollY; boost = Math.min(6, boost + Math.abs(y - lastY) / 60); lastY = y;
      if (!raf) raf = requestAnimationFrame(tick);
    }, { passive: true });
  })();

  /* ================= 6. 3D tilt with light reflection ================= */
  (function tilt() {
    if (reduce || !finePointer) return;
    $$('.bento a').forEach(function (a) { a.setAttribute('data-tilt', 'soft'); });
    $$('[data-tilt]').forEach(function (card) {
      if (!$('.lp-glare', card)) { var g = document.createElement('span'); g.className = 'lp-glare'; g.setAttribute('aria-hidden', 'true'); (card.querySelector('.spa-face') || card).appendChild(g); }
      var max = card.getAttribute('data-tilt') === 'soft' ? 6 : 11, raf = 0, ev = null;
      card.addEventListener('pointermove', function (e) {
        ev = e;
        if (raf) return;
        raf = requestAnimationFrame(function () {
          raf = 0;
          var r = card.getBoundingClientRect(), x = (ev.clientX - r.left) / r.width, y = (ev.clientY - r.top) / r.height;
          card.classList.add('is-tilting');
          card.style.setProperty('--ry', ((x - 0.5) * max * 2).toFixed(2) + 'deg');
          card.style.setProperty('--rx', ((0.5 - y) * max * 2).toFixed(2) + 'deg');
          card.style.setProperty('--gx', (x * 100).toFixed(1) + '%');
          card.style.setProperty('--gy', (y * 100).toFixed(1) + '%');
        });
      });
      card.addEventListener('pointerleave', function () {
        card.classList.remove('is-tilting');
        card.style.setProperty('--rx', '0deg'); card.style.setProperty('--ry', '0deg');
      });
    });
  })();

  /* ================= 7. infinite product slider ================= */
  $$('[data-lp-slider]').forEach(function (root) {
    var stage = $('[data-stage]', root);
    var originals = $$('.lp-slide', stage);
    var nOrig = originals.length;
    if (nOrig < 2) return;

    // at least 7 cards so the loop never shows a gap: repeat the list (ids renamed so labels still work)
    var copy = 0;
    while (stage.children.length < 7) {
      copy++;
      originals.forEach(function (s) {
        var c = s.cloneNode(true);
        $$('[id]', c).forEach(function (el) {
          var old = el.id; el.id = old + '-c' + copy;
          $$('label[for="' + old + '"]', c).forEach(function (l) { l.setAttribute('for', el.id); });
        });
        c.setAttribute('data-clone', '');
        stage.appendChild(c);
      });
    }
    var slides = $$('.lp-slide', stage), n = slides.length;
    var dots = $$('.lp-dot', root), live = $('[data-lp-live]', root);
    var INTERVAL = parseInt(root.getAttribute('data-interval') || '3800', 10);
    root.style.setProperty('--lp-int', INTERVAL + 'ms');
    root.classList.add('is-ready');

    var pos = 0, target = 0, ease = 0.1, raf = 0, w = 290, gap = 0;
    var dragging = false, down = null, suppressClick = false, hover = false, focusIn = false, userPaused = reduce, visible = true, lastTouch = 0, timer = 0;

    function wrap(d) { d = ((d % n) + n) % n; return d > n / 2 ? d - n : d; }
    function measure() {
      w = slides[0].offsetWidth || 290;
      gap = Math.max(14, Math.min(30, w * 0.08));
      var h = 0;
      slides.forEach(function (s) { h = Math.max(h, s.offsetHeight); });
      stage.style.height = (h + 48) + 'px';
      render();
    }
    function xFor(d) {
      var a = Math.abs(d), s1 = w * 0.86 + gap, s2 = w * 0.62 + gap * 0.6;
      var x = a <= 1 ? a * s1 : s1 + (a - 1) * s2;
      return d < 0 ? -x : x;
    }
    function render() {
      var center = Math.round(pos);
      slides.forEach(function (s, i) {
        var d = wrap(i - pos), a = Math.abs(d);
        var scale = a <= 1 ? 1 - 0.16 * a : Math.max(0.5, 0.84 - 0.13 * (a - 1));
        var op = a <= 1 ? 1 - 0.3 * a : Math.max(0, 0.7 - 0.35 * (a - 1));
        s.style.transform = 'translate3d(' + xFor(d).toFixed(1) + 'px,' + (a * 10).toFixed(1) + 'px,0) scale(' + scale.toFixed(3) + ')';
        s.style.opacity = op.toFixed(3);
        s.style.zIndex = String(100 - Math.round(a * 10));
        s.style.visibility = a > 2.9 ? 'hidden' : 'visible';
        var isC = wrap(i - center) === 0;
        if (s.classList.contains('is-center') !== isC) s.classList.toggle('is-center', isC);
      });
      var k = ((center % nOrig) + nOrig) % nOrig;
      dots.forEach(function (d, i) {
        var on = i === k;
        if (d.classList.contains('on') !== on) {
          d.classList.toggle('on', on); d.setAttribute('aria-current', on ? 'true' : 'false');
        }
      });
    }
    function loop() {
      raf = 0;
      if (!dragging) {
        var diff = target - pos;
        if (Math.abs(diff) < 0.0008) { pos = target; render(); return; }
        pos += diff * ease;
      }
      render();
      raf = requestAnimationFrame(loop);
    }
    function kick() { if (!raf) raf = requestAnimationFrame(loop); }
    function go(to, slow) {
      ease = slow ? 0.045 : 0.11;
      target = to; kick();
      var k = ((Math.round(to) % nOrig) + nOrig) % nOrig;
      if (live) live.textContent = 'Product ' + (k + 1) + ' of ' + nOrig;
      restartTimer();
    }
    function touched() { lastTouch = Date.now(); restartTimer(); }

    // ----- auto-play: one step every few seconds, slowly; pauses while hovered / focused / dragged / off-screen -----
    function playing() { return !userPaused && !hover && !focusIn && !dragging && visible && !document.hidden; }
    function restartTimer() {
      clearTimeout(timer);
      root.classList.toggle('is-playing', playing());
      if (!playing()) return;
      var wait = Math.max(INTERVAL, 4200 - (Date.now() - lastTouch));
      if (wait !== INTERVAL) root.classList.remove('is-playing');
      timer = setTimeout(function () { if (playing()) go(Math.round(target) + 1, true); else restartTimer(); }, wait);
    }

    // ----- drag / swipe -----
    stage.addEventListener('pointerdown', function (e) {
      if (e.button !== 0 || e.target.closest('input, select, textarea')) return;
      down = { x: e.clientX, y: e.clientY, pos: pos, t: performance.now(), lx: e.clientX, lt: performance.now(), v: 0, id: e.pointerId };
    });
    stage.addEventListener('pointermove', function (e) {
      if (!down || e.pointerId !== down.id) return;
      var dx = e.clientX - down.x, dy = e.clientY - down.y;
      if (!dragging) {
        if (Math.abs(dx) < 7 || Math.abs(dx) < Math.abs(dy)) { if (Math.abs(dy) > 12) down = null; return; }
        dragging = true; root.classList.add('is-dragging');
        try { stage.setPointerCapture(e.pointerId); } catch (err) {}
        restartTimer();
      }
      var now = performance.now();
      down.v = (e.clientX - down.lx) / Math.max(1, now - down.lt); down.lx = e.clientX; down.lt = now;
      pos = down.pos - dx / (w * 0.86 + gap);
      target = pos;
      kick();
    });
    function endDrag() {
      if (!down) return;
      if (dragging) {
        var fling = Math.max(-3, Math.min(3, -down.v * 220 / (w * 0.86 + gap)));
        dragging = false; root.classList.remove('is-dragging');
        suppressClick = true; setTimeout(function () { suppressClick = false; }, 60);
        touched();
        go(Math.round(pos + fling), false);
      }
      down = null;
    }
    stage.addEventListener('pointerup', endDrag);
    stage.addEventListener('pointercancel', endDrag);
    stage.addEventListener('dragstart', function (e) { e.preventDefault(); });

    // ----- clicks: a side card comes to the middle; links / buttons work on the middle card -----
    stage.addEventListener('click', function (e) {
      if (suppressClick) { e.preventDefault(); e.stopPropagation(); return; }
      var s = e.target.closest('.lp-slide');
      if (!s || s.classList.contains('is-center')) return;
      e.preventDefault(); e.stopPropagation();
      var i = slides.indexOf(s);
      touched();
      go(pos + wrap(i - pos), false);
    }, true);
    // keyboard: tabbing into a side card brings it to the middle
    stage.addEventListener('focusin', function (e) {
      focusIn = true; restartTimer();
      var s = e.target.closest('.lp-slide');
      if (s && !s.classList.contains('is-center')) { var i = slides.indexOf(s); go(pos + wrap(i - pos), false); }
    });
    stage.addEventListener('focusout', function (e) { if (!stage.contains(e.relatedTarget)) { focusIn = false; restartTimer(); } });
    root.addEventListener('keydown', function (e) {
      if (e.target.matches('input, select, textarea')) return;
      if (e.key === 'ArrowRight') { e.preventDefault(); touched(); go(Math.round(target) + 1); }
      if (e.key === 'ArrowLeft') { e.preventDefault(); touched(); go(Math.round(target) - 1); }
    });
    // trackpad: two-finger sideways swipe
    var wheelAcc = 0, wheelT = 0;
    stage.addEventListener('wheel', function (e) {
      if (Math.abs(e.deltaX) <= Math.abs(e.deltaY)) return;
      e.preventDefault();
      wheelAcc += e.deltaX;
      clearTimeout(wheelT);
      if (Math.abs(wheelAcc) > 60) { touched(); go(Math.round(target) + (wheelAcc > 0 ? 1 : -1)); wheelAcc = 0; }
      wheelT = setTimeout(function () { wheelAcc = 0; }, 160);
    }, { passive: false });

    // ----- buttons -----
    $$('[data-lp-prev]', root).forEach(function (b) { b.addEventListener('click', function () { touched(); go(Math.round(target) - 1); }); });
    $$('[data-lp-next]', root).forEach(function (b) { b.addEventListener('click', function () { touched(); go(Math.round(target) + 1); }); });
    dots.forEach(function (d, i) {
      d.addEventListener('click', function () {
        touched();
        var cur = ((Math.round(target) % nOrig) + nOrig) % nOrig, step = i - cur;
        if (step > nOrig / 2) step -= nOrig; if (step < -nOrig / 2) step += nOrig;
        go(Math.round(target) + step);
      });
    });
    var pauseBtn = $('[data-lp-pause]', root);
    if (pauseBtn) {
      if (reduce) root.classList.add('is-user-paused');
      pauseBtn.addEventListener('click', function () {
        userPaused = !userPaused;
        root.classList.toggle('is-user-paused', userPaused);
        pauseBtn.setAttribute('aria-label', userPaused ? 'Play the product slider' : 'Pause the product slider');
        pauseBtn.setAttribute('aria-pressed', userPaused ? 'true' : 'false');
        restartTimer();
      });
    }
    if (finePointer) {
      stage.addEventListener('pointerenter', function () { hover = true; restartTimer(); });
      stage.addEventListener('pointerleave', function () { hover = false; touched(); });
    }
    new IntersectionObserver(function (en) { visible = en[0].isIntersecting; restartTimer(); }, { threshold: 0.25 }).observe(root);
    document.addEventListener('visibilitychange', restartTimer);
    window.addEventListener('resize', measure);
    window.addEventListener('load', measure);
    $$('img', stage).forEach(function (im) { if (!im.complete) im.addEventListener('load', measure, { once: true }); });
    measure();
    restartTimer();
  });

  /* ================= 8. newsletter: a little paw burst ================= */
  var nl = $('.cta form');
  if (nl && !reduce) {
    nl.addEventListener('submit', function () {
      var b = nl.querySelector('button').getBoundingClientRect(), cx = b.left + b.width / 2, cy = b.top + b.height / 2;
      for (var i = 0; i < 12; i++) {
        var s = document.createElement('span');
        s.className = 'lp-burst'; s.innerHTML = PAW; document.body.appendChild(s);
        var a = Math.random() * Math.PI * 2, r = 50 + Math.random() * 70;
        s.animate([
          { transform: 'translate(' + cx + 'px,' + cy + 'px) scale(.4)', opacity: 1 },
          { transform: 'translate(' + (cx + Math.cos(a) * r) + 'px,' + (cy + Math.sin(a) * r - 30) + 'px) scale(1) rotate(' + (Math.random() * 180 - 90) + 'deg)', opacity: 0 }
        ], { duration: 900 + Math.random() * 300, easing: 'cubic-bezier(.22,1,.36,1)' }).onfinish = (function (n) { return function () { n.remove(); }; })(s);
      }
    });
  }
})();
