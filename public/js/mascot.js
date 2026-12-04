/*
 * Peko Paw v6.1 – "Peko", the chibi cat mascot
 *  - Home: a big cat in the hero  (<div class="peko-cat hero-cat" data-peko-cat="hero">)
 *  - other customer pages: a small cat peeking from the bottom-right corner (data-peko-cat="mini")
 * It looks at the mouse (or finger), purrs when you hover its face, meows with hearts when clicked,
 * dozes off when nobody moves, and cheers when something is added to the cart.
 * Pure SVG + JavaScript (no images). "Reduce motion" shows a calm, still cat.
 */
(function () {
  'use strict';
  var roots = Array.prototype.slice.call(document.querySelectorAll('[data-peko-cat]'));
  if (!roots.length) return;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var PAW = '<ellipse cx="32" cy="42" rx="14" ry="12"/><ellipse cx="14" cy="26" rx="6" ry="8"/><ellipse cx="26" cy="15" rx="6" ry="8"/><ellipse cx="38" cy="15" rx="6" ry="8"/><ellipse cx="50" cy="26" rx="6" ry="8"/>';
  var EYE = '<g class="k-open"><g class="k-pup"><ellipse rx="27" ry="31" fill="#2B1D14"/><ellipse cy="12" rx="19" ry="13" fill="#5E3A22"/>' +
    '<g class="k-hi"><circle cx="-9" cy="-11" r="9.5" fill="#fff"/><circle cx="9" cy="8" r="4" fill="#fff"/><circle cx="-12" cy="11" r="2.5" fill="#fff" opacity=".85"/></g></g></g>';
  var HEART = '<svg viewBox="-12 -13 24 24" aria-hidden="true"><path d="M-10 -4 C-10 -10 -2 -12 0 -6 C2 -12 10 -10 10 -4 C10 2 0 8 0 10 C0 8 -10 2 -10 -4Z"/></svg>';
  var FUR = '#F6DDBA', CREAM = '#FFF2E0', PINK = '#FFC2C2', BEAN = '#FFB3B8';

  function beans(cx, cy) {
    return '<circle cx="' + (cx - 10) + '" cy="' + (cy + 2) + '" r="4" fill="' + BEAN + '"/><circle cx="' + cx + '" cy="' + (cy + 5) + '" r="4" fill="' + BEAN + '"/><circle cx="' + (cx + 10) + '" cy="' + (cy + 2) + '" r="4" fill="' + BEAN + '"/>';
  }
  function markup(mini) {
    var s = '<svg class="k-svg" viewBox="' + (mini ? '190 26 300 302' : '180 24 352 378') + '" aria-hidden="true" focusable="false">';
    if (!mini) s += '<ellipse class="k-shadow" cx="340" cy="390" rx="140" ry="10" fill="#C2D87E" opacity=".55"/>';
    s += '<g class="k-all">';
    if (!mini) s += '<g class="k-tail"><path d="M424 346 C 492 352 516 298 496 256" fill="none" stroke="' + FUR + '" stroke-width="28" stroke-linecap="round"/><circle cx="496" cy="256" r="14" fill="' + CREAM + '"/></g>';
    s += '<ellipse cx="340" cy="320" rx="102" ry="74" fill="' + FUR + '"/><ellipse cx="340" cy="330" rx="62" ry="52" fill="' + CREAM + '"/>' +
      '<path d="M262 264 Q340 298 418 264 L415 280 Q340 316 265 280 Z" fill="#6E8E2A"/>' +
      '<circle cx="340" cy="298" r="15" fill="#C2D87E" stroke="#6E8E2A" stroke-width="2.5"/><g fill="#4F6B1E" transform="translate(331 289) scale(.28)">' + PAW + '</g>';
    if (mini) {   // little paws holding on to the bottom edge of the screen
      s += '<g class="k-pawL"><ellipse cx="284" cy="318" rx="26" ry="15" fill="' + FUR + '"/>' + beans(284, 314) + '</g>' +
        '<g class="k-pawR"><ellipse cx="398" cy="318" rx="26" ry="15" fill="' + FUR + '"/>' + beans(398, 314) + '</g>';
    } else {
      s += '<g class="k-pawL"><ellipse cx="298" cy="378" rx="30" ry="18" fill="' + FUR + '"/>' + beans(298, 378) + '</g>' +
        '<g class="k-pawR"><ellipse cx="382" cy="378" rx="30" ry="18" fill="' + FUR + '"/>' + beans(382, 378) + '</g>';
    }
    s += '<g class="k-head"><g class="k-ears">' +
      '<path d="M226 142 Q212 60 248 42 Q292 62 316 102 Z" fill="' + FUR + '"/><path d="M238 128 Q232 78 252 64 Q280 82 298 106 Z" fill="' + PINK + '"/>' +
      '<path d="M454 142 Q468 60 432 42 Q388 62 364 102 Z" fill="' + FUR + '"/><path d="M442 128 Q448 78 428 64 Q400 82 382 106 Z" fill="' + PINK + '"/></g>' +
      '<path d="M214 178 l-16 6 l12 8 l-14 9 l18 3 Z M466 178 l16 6 l-12 8 l14 9 l-18 3 Z" fill="' + FUR + '"/>' +
      '<ellipse cx="340" cy="190" rx="132" ry="112" fill="' + FUR + '"/>' +
      '<g class="k-face">' +
      '<path d="M324 92 q16 -7 32 0 M330 108 q10 -5 20 0" fill="none" stroke="#EBBE86" stroke-width="5" stroke-linecap="round"/>' +
      '<ellipse cx="340" cy="244" rx="46" ry="30" fill="' + CREAM + '"/>' +
      '<ellipse class="k-blush" cx="258" cy="234" rx="21" ry="12" fill="#FFAFB0" opacity=".7"/><ellipse class="k-blush" cx="422" cy="234" rx="21" ry="12" fill="#FFAFB0" opacity=".7"/>' +
      '<g transform="translate(292 196)">' + EYE + '</g><g transform="translate(388 196)">' + EYE + '</g>' +
      '<path class="k-happy" d="M270 202 Q292 178 314 202 M366 202 Q388 178 410 202" fill="none" stroke="#2B1D14" stroke-width="6" stroke-linecap="round" opacity="0"/>' +
      '<path class="k-sleepy" d="M270 198 Q292 212 314 198 M366 198 Q388 212 410 198" fill="none" stroke="#2B1D14" stroke-width="6" stroke-linecap="round" opacity="0"/>' +
      '<path d="M332 230 h16 q4 0 1 4 l-6 6 q-3 3 -6 0 l-6 -6 q-3 -4 1 -4 z" fill="#F28C93"/>' +
      '<path class="k-mouth" d="M324 246 q8 9 16 0 q8 9 16 0" fill="none" stroke="#7A4A33" stroke-width="3.5" stroke-linecap="round"/>' +
      '<g class="k-mouthO" opacity="0"><ellipse cx="340" cy="254" rx="10" ry="12" fill="#8E3D40"/><ellipse cx="340" cy="260" rx="6" ry="4" fill="#FF9AA6"/></g>' +
      '<path d="M250 238 q-30 -7 -56 -3 M250 248 q-30 2 -58 12 M430 238 q30 -7 56 -3 M430 248 q30 2 58 12" fill="none" stroke="#E0BE96" stroke-width="2.5" stroke-linecap="round"/>' +
      '</g></g></g></svg>';
    return s;
  }

  // one shared pointer for all cats (the whole window, not only the cat's box)
  var ptr = { x: 0, y: 0, active: false, last: performance.now(), touch: false };
  window.addEventListener('pointermove', function (e) {
    ptr.x = e.clientX; ptr.y = e.clientY; ptr.active = true; ptr.last = performance.now(); ptr.touch = e.pointerType === 'touch';
  }, { passive: true });
  window.addEventListener('pointerdown', function (e) { ptr.x = e.clientX; ptr.y = e.clientY; ptr.active = true; ptr.last = performance.now(); ptr.touch = e.pointerType === 'touch'; }, { passive: true });
  window.addEventListener('pointerup', function (e) { if (e.pointerType === 'touch') setTimeout(function () { ptr.active = false; }, 1600); }, { passive: true });
  document.addEventListener('mouseout', function (e) { if (!e.relatedTarget) ptr.active = false; });
  window.addEventListener('blur', function () { ptr.active = false; });

  var clamp = function (v, a) { return Math.max(-a, Math.min(a, v)); };
  var cats = [];

  function Cat(root) {
    var mini = root.getAttribute('data-peko-cat') === 'mini';
    root.innerHTML = markup(mini) + '<span class="k-bubble" aria-hidden="true"></span><span class="k-zzz" aria-hidden="true"><i>z</i><i>z</i><i>z</i></span>';
    var q = function (s) { return root.querySelector(s); }, qa = function (s) { return Array.prototype.slice.call(root.querySelectorAll(s)); };
    var svg = q('.k-svg'), all = q('.k-all'), head = q('.k-head'), face = q('.k-face'), ears = q('.k-ears'), tail = q('.k-tail'), shadow = q('.k-shadow');
    var opens = qa('.k-open'), pups = qa('.k-pup'), his = qa('.k-hi'), happy = q('.k-happy'), sleepy = q('.k-sleepy');
    var mouth = q('.k-mouth'), mouthO = q('.k-mouthO'), blush = qa('.k-blush'), pawL = q('.k-pawL'), pawR = q('.k-pawR');
    var bubble = q('.k-bubble'), zzz = q('.k-zzz');
    var vb = { x: mini ? 190 : 180, y: mini ? 26 : 24, w: mini ? 300 : 352 };
    var S = { x: 0, y: 0, blink: 0, nextBlink: 1.8, joy: 0, hop: 0, look: null, lookUntil: 0, heartAt: 0, visible: true, said: '' };
    var t0 = performance.now();
    var set = function (el, v) { if (el) el.setAttribute('transform', v); };

    function headPos() {
      var r = svg.getBoundingClientRect(), k = r.width / vb.w;
      return { x: r.left + (340 - vb.x) * k, y: r.top + (196 - vb.y) * k, k: k };
    }
    function heart(big) {
      var h = document.createElement('span');
      h.className = 'k-heart' + (big ? ' big' : '');
      h.innerHTML = HEART;
      h.style.left = (32 + Math.random() * 36) + '%';
      h.style.top = (mini ? 0 : 10) + Math.random() * 14 + '%';
      h.style.color = Math.random() < 0.5 ? '#FF8FA3' : '#FFB3C1';
      root.appendChild(h);
      setTimeout(function () { h.remove(); }, 1200);
    }
    function cheer(text, hearts) {
      S.joy = 1; S.hop = 1; S.said = text;
      bubble.textContent = text;
      if (reduce) { bubble.classList.add('show'); setTimeout(function () { bubble.classList.remove('show'); }, 1400); return; }
      for (var i = 0; i < hearts; i++) (function (i) { setTimeout(function () { heart(i % 2); }, i * 120); })(i);
    }
    this.cheer = cheer;
    this.lookAt = function (x, y, ms) { S.look = { x: x, y: y }; S.lookUntil = performance.now() + ms; };

    all.addEventListener('pointerdown', function (e) {
      e.stopPropagation();
      ptr.last = performance.now();
      cheer(['meow!', 'nyaa~', 'mrrp!'][Math.floor(Math.random() * 3)], 4);
    });

    if (reduce) {   // calm and still: no loop
      root.classList.add('k-still');
      return;
    }
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (en) { S.visible = en[0].isIntersecting; }).observe(root);
    }

    this.frame = function (now) {
      if (!S.visible) return;
      var t = (now - t0) / 1000, h = headPos();
      var idle = now - ptr.last > (mini ? 9000 : 6000) && S.joy === 0;
      var tgt = S.lookUntil > now ? S.look : (ptr.active && !idle ? ptr : null);
      var petting = !!(ptr.active && !ptr.touch && Math.hypot(ptr.x - h.x, ptr.y - h.y) < 112 * h.k);
      var gx, gy;
      if (tgt) {
        gx = clamp((tgt.x - h.x) / Math.max(240, window.innerWidth * 0.32), 1);
        gy = clamp((tgt.y - h.y) / Math.max(200, window.innerHeight * 0.38), 1);
      } else if (idle) { gx = 0; gy = 0.35; }
      else { gx = Math.sin(t * 0.7) * 0.3; gy = Math.sin(t * 0.9) * 0.12 - 0.05; }
      S.x += (gx - S.x) * 0.12; S.y += (gy - S.y) * 0.12;
      var x = S.x, y = S.y;
      var purr = petting ? Math.sin(t * 38) * 1.2 : 0;
      S.hop = Math.max(0, S.hop - 0.025);
      var hy = -Math.abs(Math.sin((1 - S.hop) * Math.PI * 2)) * (mini ? 14 : 22) * S.hop;
      set(all, 'translate(0 ' + hy.toFixed(2) + ')');
      if (shadow) shadow.setAttribute('rx', (140 + hy * 1.2).toFixed(1));
      set(head, 'translate(' + (x * 14).toFixed(2) + ' ' + (y * 9 + purr).toFixed(2) + ') rotate(' + (x * 6 + (petting ? Math.sin(t * 6) * 2.5 : 0)).toFixed(2) + ' 340 230)');
      set(face, 'translate(' + (x * 20).toFixed(2) + ' ' + (y * 13).toFixed(2) + ')');
      set(ears, 'translate(' + (-x * 6).toFixed(2) + ' ' + (-y * 4 - (gy < -0.35 ? 5 : 0)).toFixed(2) + ')');
      var pt = 'translate(' + (x * 6).toFixed(2) + ' ' + (y * 5).toFixed(2) + ')', ht = 'translate(' + (-x * 2.5).toFixed(2) + ' ' + (-y * 2).toFixed(2) + ')';
      pups.forEach(function (p) { set(p, pt); }); his.forEach(function (p) { set(p, ht); });
      if (t > S.nextBlink) { S.blink = 1; S.nextBlink = t + 2.2 + Math.random() * 2.8; }
      var s = 1;
      if (S.blink > 0) { s = Math.abs(S.blink - 0.5) * 2; S.blink = Math.max(0, S.blink - 0.14); }
      S.joy = Math.max(0, S.joy - 0.008);
      var mode = (S.joy > 0.25 || petting) ? 'happy' : (idle ? 'sleepy' : 'open');
      var eyeS = mode === 'open' ? Math.max(0.08, s).toFixed(2) : 0;
      opens.forEach(function (o) { set(o, 'scale(1 ' + eyeS + ')'); });
      happy.setAttribute('opacity', mode === 'happy' ? 1 : 0);
      sleepy.setAttribute('opacity', mode === 'sleepy' ? 1 : 0);
      var talking = S.joy > 0.55;
      mouth.setAttribute('opacity', talking ? 0 : 1); mouthO.setAttribute('opacity', talking ? 1 : 0);
      bubble.classList.toggle('show', talking);
      blush.forEach(function (b) { b.setAttribute('opacity', (petting || S.joy > 0.2) ? 1 : 0.7); });
      zzz.classList.toggle('show', idle);
      if (tail) set(tail, 'rotate(' + ((petting || S.joy > 0.2) ? Math.sin(t * 14) * 16 : Math.sin(t * 2.4) * (idle ? 3 : 9)).toFixed(2) + ' 424 346)');
      var knead = petting ? Math.sin(t * 9) : 0;
      set(pawL, 'translate(0 ' + (Math.max(0, knead) * -5).toFixed(2) + ')');
      set(pawR, 'translate(0 ' + (Math.max(0, -knead) * -5).toFixed(2) + ')');
      if (petting && now - S.heartAt > 700) { S.heartAt = now; heart(false); }
    };
  }

  roots.forEach(function (r) { cats.push(new Cat(r)); });
  if (roots.some(function (r) { return r.getAttribute('data-peko-cat') === 'mini'; })) document.body.classList.add('has-peko-cat');

  // added to the cart → the cat looks at the cart button and cheers
  document.addEventListener('peko:cart', function () {
    var link = Array.prototype.slice.call(document.querySelectorAll('[data-cart-link]')).filter(function (a) { return a.getBoundingClientRect().width; })[0];
    var r = link ? link.getBoundingClientRect() : { left: window.innerWidth - 80, top: 20, width: 40, height: 40 };
    cats.forEach(function (c) {
      if (c.lookAt) c.lookAt(r.left + r.width / 2, r.top + r.height / 2, 1900);
      setTimeout(function () { c.cheer('yay!', 3); }, reduce ? 0 : 650);
    });
  });

  if (reduce) return;
  (function loop(now) {
    if (!document.hidden) cats.forEach(function (c) { if (c.frame) c.frame(now); });
    requestAnimationFrame(loop);
  })(performance.now());
})();
