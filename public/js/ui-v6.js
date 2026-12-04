/*
 * Peko Paw v6 – interface extras (customer site + admin)
 *  1. dropdowns: every normal <select> opens a Peko-style list instead of the browser's grey one
 *     (computer mouse only – phones keep their own picker, which is easier to use with a thumb).
 *     The real <select> stays in the page, so forms, validation and auto-submit work exactly as before.
 *  2. date pickers: a Peko calendar for the hotel / spa date fields (filled by section 2 below)
 *  3. small touches: closable announcement bar, image shimmer while photos load
 * Nothing here is required for the site to work.
 */
(function () {
  'use strict';
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var mq = function (q) { return !!(window.matchMedia && window.matchMedia(q).matches); };
  var reduce = mq('(prefers-reduced-motion: reduce)');
  var fine = mq('(pointer: fine)');
  var CHECK = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>';

  /* ======================= 1. dropdowns ======================= */
  function eligible(s) {
    return !s.multiple && !(s.size > 1) && !s.hasAttribute('data-native') && !s.closest('[data-native-selects]');
  }
  function prep(root) {
    $$('select', root || document).forEach(function (s) { if (eligible(s)) s.classList.add('pp-sel'); });
  }
  prep();
  // pages that swap parts of themselves (live refresh) may bring new selects
  if (window.MutationObserver) {
    var prepT = 0;
    new MutationObserver(function () { clearTimeout(prepT); prepT = setTimeout(prep, 60); })
      .observe(document.body, { childList: true, subtree: true });
  }

  var menu = null, list = null, search = null, cur = null, items = [], active = -1, typed = '', typedT = 0, uid = 0;

  function labelFor(sel) {
    var l = sel.id && document.querySelector('label[for="' + sel.id + '"]');
    return (l && l.textContent.trim()) || sel.getAttribute('aria-label') || sel.name || 'Options';
  }
  function visibleItems() { return items.filter(function (it) { return !it.el.hidden; }); }
  function setActive(idx, scroll) {
    items.forEach(function (it) { it.el.classList.remove('on'); });
    active = idx;
    var it = items[idx];
    if (!it) { menu.removeAttribute('aria-activedescendant'); return; }
    it.el.classList.add('on');
    (search || menu).setAttribute('aria-activedescendant', it.el.id);
    if (scroll) {
      var top = it.el.offsetTop, bottom = top + it.el.offsetHeight;
      if (top < list.scrollTop) list.scrollTop = top - 4;
      else if (bottom > list.scrollTop + list.clientHeight) list.scrollTop = bottom - list.clientHeight + 4;
    }
  }
  function move(step) {
    var vis = visibleItems().filter(function (it) { return !it.disabled; });
    if (!vis.length) return;
    var pos = vis.indexOf(items[active]);
    var next = pos < 0 ? (step > 0 ? 0 : vis.length - 1) : Math.max(0, Math.min(vis.length - 1, pos + step));
    setActive(items.indexOf(vis[next]), true);
  }
  function choose(idx) {
    var it = items[idx];
    if (!it || it.disabled || !cur) return;
    var sel = cur;
    var changed = sel.selectedIndex !== it.index;
    close(true);
    if (changed) {
      sel.selectedIndex = it.index;
      sel.dispatchEvent(new Event('input', { bubbles: true }));
      sel.dispatchEvent(new Event('change', { bubbles: true }));
    }
  }
  function place() {
    if (!menu || !cur) return;
    if (!document.contains(cur)) { close(false); return; }
    var r = cur.getBoundingClientRect(), vw = window.innerWidth, vh = window.innerHeight;
    if (r.bottom < 0 || r.top > vh) { close(false); return; }
    var w = Math.min(Math.max(r.width, 210), vw - 16);
    menu.style.width = w + 'px';
    var head = search ? search.parentNode.offsetHeight : 0;
    var below = vh - r.bottom - 12, above = r.top - 12;
    var natural = Math.min(list.scrollHeight + head + 12, 340);
    var up = below < natural && above > below;
    list.style.maxHeight = Math.max(120, Math.min(330, (up ? above : below)) - head - 14) + 'px';
    var h = menu.offsetHeight;
    var x = Math.max(8, Math.min(r.left, vw - w - 8));
    var y = up ? r.top - 6 - h : r.bottom + 6;
    // the list may sit inside a dialog (or another box) that moves "fixed" children: correct for it
    menu.style.left = '0px'; menu.style.top = '0px';
    var o = menu.getBoundingClientRect();
    menu.style.left = (x - o.left) + 'px'; menu.style.top = (y - o.top) + 'px';
    menu.classList.toggle('up', up);
  }
  function open(sel) {
    if (sel.disabled) return;
    close(false);
    cur = sel; items = []; active = -1; uid++;
    menu = document.createElement('div');
    menu.className = 'pp-menu';
    menu.id = 'pp-menu-' + uid;
    menu.tabIndex = -1;
    menu.setAttribute('role', 'listbox');
    menu.setAttribute('aria-label', labelFor(sel));
    var shown = Array.prototype.filter.call(sel.options, function (o) { return !o.hidden && !(o.parentNode.tagName === 'OPTGROUP' && o.parentNode.hidden); }).length;
    if (shown > 10) {
      var wrap = document.createElement('div');
      wrap.className = 'pp-menu-search';
      wrap.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>';
      search = document.createElement('input');
      search.type = 'text';
      search.placeholder = 'Type to search…';
      search.setAttribute('aria-label', 'Search ' + labelFor(sel));
      search.setAttribute('aria-controls', menu.id);
      search.autocomplete = 'off';
      wrap.appendChild(search);
      menu.appendChild(wrap);
    } else { search = null; }
    list = document.createElement('div');
    list.className = 'pp-menu-list';
    var add = function (opt, grp) {
      if (opt.hidden) return;
      var el = document.createElement('div');
      var idx = items.length;
      el.className = 'pp-opt';
      el.id = menu.id + '-o' + idx;
      el.setAttribute('role', 'option');
      var selected = opt.index === sel.selectedIndex;
      var disabled = opt.disabled || (grp && grp.disabled);
      el.setAttribute('aria-selected', selected ? 'true' : 'false');
      if (disabled) el.setAttribute('aria-disabled', 'true');
      var t = document.createElement('span');
      t.textContent = opt.textContent.trim() || ' ';
      el.appendChild(t);
      if (selected) el.insertAdjacentHTML('beforeend', CHECK);
      list.appendChild(el);
      items.push({ el: el, index: opt.index, disabled: disabled, text: t.textContent.toLowerCase() });
    };
    Array.prototype.forEach.call(sel.children, function (node) {
      if (node.tagName === 'OPTGROUP') {
        if (node.hidden) return;   // e.g. the other animal's breeds
        var g = document.createElement('div');
        g.className = 'pp-grp';
        g.setAttribute('role', 'presentation');
        g.textContent = node.label;
        list.appendChild(g);
        Array.prototype.forEach.call(node.children, function (o) { add(o, node); });
      } else if (node.tagName === 'OPTION') add(node, null);
    });
    if (!items.length) list.innerHTML = '<div class="pp-menu-empty">No options</div>';
    menu.appendChild(list);
    (sel.closest('dialog[open]') || document.body).appendChild(menu);
    sel.classList.add('pp-sel-open');
    sel.setAttribute('aria-expanded', 'true');
    place();
    if (!menu) return;   // the field scrolled away while opening
    var start = -1;
    items.forEach(function (it, i) { if (it.index === sel.selectedIndex) start = i; });
    if (start < 0) move(1); else setActive(start, true);
    (search || menu).focus({ preventScroll: true });

    menu.addEventListener('mousedown', function (e) { if (e.target !== search) e.preventDefault(); });
    list.addEventListener('mousemove', function (e) {
      var o = e.target.closest('.pp-opt');
      if (o) { var i = +o.id.split('-o').pop(); if (i !== active && !items[i].disabled) setActive(i, false); }
    });
    list.addEventListener('click', function (e) {
      var o = e.target.closest('.pp-opt');
      if (o) choose(+o.id.split('-o').pop());
    });
    if (search) search.addEventListener('input', function () {
      var q = search.value.trim().toLowerCase(), first = -1;
      items.forEach(function (it, i) { it.el.hidden = q && it.text.indexOf(q) < 0; if (!it.el.hidden && first < 0 && !it.disabled) first = i; });
      $$('.pp-grp', list).forEach(function (g) {   // hide a group title when none of its options match
        var n = g.nextElementSibling, any = false;
        while (n && !n.classList.contains('pp-grp')) { if (!n.hidden) any = true; n = n.nextElementSibling; }
        g.hidden = !any;
      });
      var empty = list.querySelector('.pp-menu-empty');
      if (first < 0 && !empty) list.insertAdjacentHTML('beforeend', '<div class="pp-menu-empty">No match</div>');
      if (first >= 0 && empty) empty.remove();
      setActive(first, true);
      place();
    });
    menu.addEventListener('keydown', onMenuKey);
  }
  function close(focusBack) {
    if (!menu) return;
    var sel = cur, m = menu;
    menu = null; list = null; search = null; cur = null; items = []; active = -1;
    if (sel) { sel.classList.remove('pp-sel-open'); sel.removeAttribute('aria-expanded'); }
    if (reduce || !m.animate) m.remove();
    else m.animate([{ opacity: 1 }, { opacity: 0, transform: 'translateY(-4px) scale(.98)' }], { duration: 110, easing: 'ease-in' }).onfinish = function () { m.remove(); };
    if (focusBack && sel && document.contains(sel)) sel.focus({ preventScroll: true });
  }
  function onMenuKey(e) {
    var k = e.key;
    if (k === 'ArrowDown') { e.preventDefault(); move(1); }
    else if (k === 'ArrowUp') { e.preventDefault(); move(-1); }
    else if (k === 'PageDown') { e.preventDefault(); move(8); }
    else if (k === 'PageUp') { e.preventDefault(); move(-8); }
    else if (k === 'Home' && !search) { e.preventDefault(); move(-9999); }
    else if (k === 'End' && !search) { e.preventDefault(); move(9999); }
    else if (k === 'Enter' || (k === ' ' && !search)) { e.preventDefault(); choose(active); }
    else if (k === 'Escape') { e.preventDefault(); e.stopPropagation(); close(true); }
    else if (k === 'Tab') { close(true); }
    else if (!search && k.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {   // type to jump
      clearTimeout(typedT); typed += k.toLowerCase(); typedT = setTimeout(function () { typed = ''; }, 700);
      for (var i = 0; i < items.length; i++) { if (!items[i].disabled && items[i].text.indexOf(typed) === 0) { setActive(i, true); break; } }
    }
  }
  if (fine) {
    document.addEventListener('mousedown', function (e) {
      if (e.button !== 0) return;
      var s = e.target.closest && e.target.closest('select.pp-sel');
      if (s) {
        e.preventDefault();
        if (s.disabled) return;
        s.focus({ preventScroll: true });
        if (cur === s) close(true); else open(s);
      } else if (menu && !menu.contains(e.target)) close(false);
    }, true);
    document.addEventListener('keydown', function (e) {
      var s = e.target;
      if (!s.classList || !s.classList.contains('pp-sel') || menu) return;
      if (e.key === ' ' || e.key === 'Enter' || e.key === 'F4' || ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && (e.altKey || /Mac/.test(navigator.platform)))) {
        e.preventDefault(); open(s);
      }
    }, true);
    window.addEventListener('scroll', function (e) { if (menu && !menu.contains(e.target)) place(); }, true);
    window.addEventListener('resize', function () { close(false); });
    window.addEventListener('blur', function () { close(false); });
  }

  /* ======================= 1b. 3D tilt with a light reflection (spa cards outside the Home page) ======================= */
  (function tilt() {
    if (reduce || !fine || document.body.classList.contains('is-landing')) return;   // Home has its own (landing.js)
    $$('[data-tilt]').forEach(function (card) {
      if (!card.querySelector('.lp-glare')) { var g = document.createElement('span'); g.className = 'lp-glare'; g.setAttribute('aria-hidden', 'true'); (card.querySelector('.spa-face') || card).appendChild(g); }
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

  /* ======================= 2. date pickers (calendar) ======================= */
  // Customer site only. The real <input type="date"> stays in the form (hidden under a button), so the
  // value, "required" and the hotel page's own scripts work as before.
  (function datePickers() {
    if (document.body.classList.contains('admin-body')) return;
    var inputs = $$('input[type="date"]:not([data-native])');
    if (!inputs.length) return;
    var desc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
    var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    var DOW = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    var fmt = window.Intl ? new Intl.DateTimeFormat('en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }) : null;
    var fmtShort = window.Intl ? new Intl.DateTimeFormat('en-GB', { day: 'numeric', month: 'short' }) : null;   // narrow fields (home booking bar)
    var CAL = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4.5" width="18" height="16" rx="3"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4"/></svg>';
    var ARROW = function (d) { return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' + (d < 0 ? 'm15 6-6 6 6 6' : 'm9 6 6 6-6 6') + '"/></svg>'; };
    var pad = function (n) { return (n < 10 ? '0' : '') + n; };
    var iso = function (d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); };
    var parse = function (s) { if (!/^\d{4}-\d{2}-\d{2}$/.test(s || '')) return null; var p = s.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); };
    var addDays = function (s, n) { var d = parse(s); d.setDate(d.getDate() + n); return iso(d); };
    var nice = function (s) { var d = parse(s); return d ? (fmt ? fmt.format(d) : s) : ''; };

    // rooms left / full nights from the big hotel calendar (only for the month that calendar shows)
    var avail = {};
    $$('[data-stay-cal] .day[data-date]').forEach(function (d) {
      var sm = d.querySelector('small');
      avail[d.getAttribute('data-date')] = { note: sm ? sm.textContent.trim() : '', few: !!(sm && sm.classList.contains('few')) };
    });
    $$('[data-stay-cal] [data-full-date]').forEach(function (d) { avail[d.getAttribute('data-full-date')] = { full: true, note: 'Full' }; });

    var pop = null, cur = null, curBtn = null, view = null, focusIso = null;
    var partner = function (input) {
      var f = input.form || document;
      if (input.name === 'checkout') return { role: 'out', other: f.querySelector('input[name="checkin"]') };
      if (input.name === 'checkin') return { role: 'in', other: f.querySelector('input[name="checkout"]') };
      return { role: '', other: null };
    };
    var limits = function (input) {
      var min = input.getAttribute('min') || '', max = input.getAttribute('max') || '', p = partner(input);
      if (p.role === 'out' && p.other && p.other.value) { var m = addDays(p.other.value, 1); if (!min || m > min) min = m; }
      return { min: min, max: max };
    };
    var allowed = function (s, lim) { return !(lim.min && s < lim.min) && !(lim.max && s > lim.max) && !(avail[s] && avail[s].full); };

    function render() {
      var lim = limits(cur), sel = cur.value, p = partner(cur), other = p.other ? p.other.value : '';
      var y = view.getFullYear(), m = view.getMonth();
      var lead = (new Date(y, m, 1).getDay() + 6) % 7, n = new Date(y, m + 1, 0).getDate(), today = iso(new Date());
      var prevOk = !lim.min || iso(new Date(y, m, 0)) >= lim.min, nextOk = !lim.max || iso(new Date(y, m + 1, 1)) <= lim.max;
      var rin = p.role === 'out' ? other : p.role === 'in' ? sel : '', rout = p.role === 'out' ? sel : p.role === 'in' ? other : '';
      var h = '<div class="pp-cal-head"><button type="button" class="pp-cal-nav" data-nav="-1" aria-label="Previous month"' + (prevOk ? '' : ' disabled') + '>' + ARROW(-1) + '</button>' +
        '<b aria-live="polite">' + MONTHS[m] + ' ' + y + '</b><button type="button" class="pp-cal-nav" data-nav="1" aria-label="Next month"' + (nextOk ? '' : ' disabled') + '>' + ARROW(1) + '</button></div>' +
        '<div class="pp-cal-grid">' + DOW.map(function (d) { return '<span class="pp-dow" aria-hidden="true">' + d + '</span>'; }).join('');
      for (var i = 0; i < lead; i++) h += '<span></span>';
      var anyInfo = false;
      for (var d = 1; d <= n; d++) {
        var s = iso(new Date(y, m, d)), a = avail[s], ok = allowed(s, lim);
        if (a) anyInfo = true;
        var cls = 'pp-day' + (s === sel ? ' sel' : '') + (s === today ? ' today' : '') + (other && s === other ? ' partner' : '') +
          (rin && rout && s > rin && s < rout ? ' in-range' : '') + (a && a.full ? ' full' : a && a.few ? ' few' : '');
        h += '<button type="button" class="' + cls + '" data-d="' + s + '" tabindex="-1"' + (ok ? '' : ' disabled') +
          ' aria-label="' + nice(s) + (a ? ', ' + a.note : '') + '"' + (s === sel ? ' aria-pressed="true"' : '') + '><span>' + d + '</span>' +
          (a && !(lim.min && s < lim.min) ? '<small>' + a.note + '</small>' : '') + '</button>';
      }
      h += '</div>';
      if (anyInfo) h += '<div class="pp-cal-legend"><span><i class="ok"></i>Rooms left</span><span><i class="few"></i>Last room</span><span><i class="full"></i>Full</span></div>';
      pop.innerHTML = h;
    }
    function place() {
      if (!pop || !curBtn) return;
      var r = curBtn.getBoundingClientRect(), vw = window.innerWidth, vh = window.innerHeight;
      if (r.bottom < 0 || r.top > vh) { close(false); return; }
      var w = Math.min(312, vw - 16), h = pop.offsetHeight;
      pop.style.width = w + 'px';
      var up = vh - r.bottom - 12 < h && r.top - 12 > vh - r.bottom - 12;
      pop.style.left = Math.max(8, Math.min(r.left, vw - w - 8)) + 'px';
      pop.style.top = (up ? Math.max(8, r.top - 8 - h) : r.bottom + 8) + 'px';
      pop.classList.toggle('up', up);
    }
    function focusDay() {
      var b = pop && pop.querySelector('.pp-day[data-d="' + focusIso + '"]');
      if (!b) return;
      $$('.pp-day', pop).forEach(function (x) { x.tabIndex = -1; });
      b.tabIndex = 0; b.focus({ preventScroll: true });
    }
    function moveFocus(days, months) {
      var d = parse(focusIso);
      if (months) d.setMonth(d.getMonth() + months); else d.setDate(d.getDate() + days);
      focusIso = iso(d);
      if (d.getMonth() !== view.getMonth() || d.getFullYear() !== view.getFullYear()) { view = new Date(d.getFullYear(), d.getMonth(), 1); render(); place(); }
      focusDay();
    }
    function pick(s) {
      var input = cur, p = partner(input);
      input.value = s;
      input.dispatchEvent(new Event('input', { bubbles: true }));
      input.dispatchEvent(new Event('change', { bubbles: true }));
      if (input._ppBtn) input._ppBtn.classList.remove('pp-invalid');
      close(true);
      // chose check-in → go straight on to check-out
      if (p.role === 'in' && p.other && p.other._ppBtn && !p.other.value) setTimeout(function () { open(p.other, p.other._ppBtn); }, 80);
    }
    function open(input, btn) {
      close(false);
      cur = input; curBtn = btn;
      var lim = limits(input), p = partner(input);
      var start = input.value || (p.role === 'out' && p.other && p.other.value ? addDays(p.other.value, 1) : '') || lim.min || iso(new Date());
      if (lim.min && start < lim.min) start = lim.min;
      var sd = parse(start);
      view = new Date(sd.getFullYear(), sd.getMonth(), 1); focusIso = start;
      pop = document.createElement('div');
      pop.className = 'pp-cal';
      pop.setAttribute('role', 'dialog');
      pop.setAttribute('aria-label', 'Choose a date');
      document.body.appendChild(pop);
      var br = btn.getBoundingClientRect();
      if (br.top < 0 || br.bottom > window.innerHeight) btn.scrollIntoView({ block: 'center' });
      render(); place();
      if (!pop) return;
      btn.classList.add('pp-date-open'); btn.setAttribute('aria-expanded', 'true');
      focusDay();
      pop.addEventListener('mousedown', function (e) { e.preventDefault(); });
      pop.addEventListener('click', function (e) {
        var nav = e.target.closest('[data-nav]');
        if (nav && !nav.disabled) { view.setMonth(view.getMonth() + (+nav.getAttribute('data-nav'))); focusIso = iso(view); render(); place(); var f = pop.querySelector('.pp-day:not(:disabled)'); if (f) { focusIso = f.getAttribute('data-d'); focusDay(); } return; }
        var day = e.target.closest('.pp-day');
        if (day && !day.disabled) pick(day.getAttribute('data-d'));
      });
      pop.addEventListener('mouseover', function (e) {   // preview the stay while choosing check-out
        var p2 = partner(cur), day = e.target.closest('.pp-day');
        if (p2.role !== 'out' || !p2.other || !p2.other.value) return;
        var to = day && !day.disabled ? day.getAttribute('data-d') : '';
        $$('.pp-day', pop).forEach(function (x) { var v = x.getAttribute('data-d'); x.classList.toggle('hover-range', !!to && v > p2.other.value && v < to); });
      });
      pop.addEventListener('keydown', function (e) {
        var k = e.key;
        if (k === 'ArrowLeft') { e.preventDefault(); moveFocus(-1); }
        else if (k === 'ArrowRight') { e.preventDefault(); moveFocus(1); }
        else if (k === 'ArrowUp') { e.preventDefault(); moveFocus(-7); }
        else if (k === 'ArrowDown') { e.preventDefault(); moveFocus(7); }
        else if (k === 'PageUp') { e.preventDefault(); moveFocus(0, -1); }
        else if (k === 'PageDown') { e.preventDefault(); moveFocus(0, 1); }
        else if (k === 'Escape') { e.preventDefault(); e.stopPropagation(); close(true); }
        else if (k === 'Tab') { close(false); }
        else if (k === 'Enter' || k === ' ') { var b = e.target.closest('.pp-day'); if (b) { e.preventDefault(); if (!b.disabled) pick(b.getAttribute('data-d')); } }
      });
    }
    function close(focusBack) {
      if (!pop) return;
      var p = pop, b = curBtn;
      pop = null; cur = null; curBtn = null;
      if (b) { b.classList.remove('pp-date-open'); b.setAttribute('aria-expanded', 'false'); }
      if (reduce || !p.animate) p.remove();
      else p.animate([{ opacity: 1 }, { opacity: 0, transform: 'translateY(-4px) scale(.98)' }], { duration: 110, easing: 'ease-in' }).onfinish = function () { p.remove(); };
      if (focusBack && b && document.contains(b)) b.focus({ preventScroll: true });
    }
    inputs.forEach(function (input, k) {
      var wrap = document.createElement('span');
      wrap.className = 'pp-date-wrap';
      input.parentNode.insertBefore(wrap, input);
      wrap.appendChild(input);
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'pp-date';
      btn.setAttribute('aria-haspopup', 'dialog');
      btn.setAttribute('aria-expanded', 'false');
      var lab = input.id && document.querySelector('label[for="' + input.id + '"]');
      var tid = 'pp-date-t' + k;
      if (lab) { if (!lab.id) lab.id = input.id + '-label'; btn.setAttribute('aria-labelledby', lab.id + ' ' + tid); }
      wrap.appendChild(btn);
      input.classList.add('pp-date-input');
      input.tabIndex = -1;
      input.setAttribute('aria-hidden', 'true');
      input._ppBtn = btn;
      var compact = !!input.closest('.bb-fields');
      var refresh = function () {
        var v = desc.get.call(input);
        var txt = v ? (compact && fmtShort ? fmtShort.format(parse(v)) : nice(v)) : (compact ? 'Add date' : 'Select a date');
        btn.innerHTML = '<span id="' + tid + '">' + txt + '</span>' + CAL;
        btn.classList.toggle('empty', !v);
      };
      try {   // the hotel page sets the value from its own calendar: keep the button text in step
        Object.defineProperty(input, 'value', { configurable: true, get: function () { return desc.get.call(this); }, set: function (v) { desc.set.call(this, v); refresh(); } });
      } catch (err) { /* old browser: the change event below still updates the text */ }
      input.addEventListener('change', refresh);
      input.addEventListener('invalid', function () { btn.classList.add('pp-invalid'); });
      if (lab) lab.addEventListener('click', function (e) { e.preventDefault(); btn.focus(); });
      btn.addEventListener('click', function () { if (curBtn === btn) close(true); else open(input, btn); });
      btn.addEventListener('keydown', function (e) { if (e.key === 'ArrowDown' && curBtn !== btn) { e.preventDefault(); open(input, btn); } });
      refresh();
    });
    document.addEventListener('mousedown', function (e) {
      if (pop && !pop.contains(e.target) && !(e.target.closest && e.target.closest('.pp-date'))) close(false);
    }, true);
    document.addEventListener('touchstart', function (e) {
      if (pop && !pop.contains(e.target) && !(e.target.closest && e.target.closest('.pp-date'))) close(false);
    }, { capture: true, passive: true });
    window.addEventListener('scroll', function (e) { if (pop && !pop.contains(e.target)) place(); }, true);
    window.addEventListener('resize', function () { close(false); });
  })();

  /* ======================= 3. small touches ======================= */
  // 3a. the announcement bar can be closed; it stays closed on this browser until its message changes
  $$('[data-announce-close]').forEach(function (btn) {
    var bar = btn.closest('.announce');
    btn.addEventListener('click', function () {
      try { localStorage.setItem('pp-announce-closed', bar.textContent.replace(/\s+/g, ' ').trim()); } catch (e) { /* private mode */ }
      if (reduce || !bar.animate) { bar.hidden = true; return; }
      var h = bar.offsetHeight;
      bar.style.overflow = 'hidden';
      bar.animate([{ height: h + 'px', opacity: 1 }, { height: '0px', paddingTop: '0px', paddingBottom: '0px', opacity: 0 }],
        { duration: 280, easing: 'cubic-bezier(.4,0,.2,1)' }).onfinish = function () { bar.hidden = true; };
    });
  });

  // 3b. photos: a soft shimmer while they load, a gentle fade-in, and a paw picture if a product photo is missing
  (function photos() {
    var icon = document.querySelector('link[rel="icon"][sizes="64x64"]');
    var fallback = icon ? icon.href.replace(/favicon\.png.*$/, 'product-placeholder.svg') : '';
    var SEL = '.product-card .thumb img, .line-item .img-ph img, .room-card img, .svc-card img, .pd-gallery img, [data-fly-img]';
    var done = function (img) {
      if (!img.classList.contains('pp-img-wait')) return;
      img.classList.remove('pp-img-wait');
      if (img.parentElement) img.parentElement.classList.remove('pp-shimmer');
      if (!reduce) img.classList.add('pp-img-in');
    };
    var broken = function (img) {
      done(img);
      if (fallback && !img.dataset.ppFallback && img.closest('.product-card, .line-item, [data-fly-img], .pd-gallery')) { img.dataset.ppFallback = '1'; img.src = fallback; }
    };
    $$(SEL).forEach(function (img) {
      if (img.complete) { if (!img.naturalWidth) broken(img); return; }
      img.classList.add('pp-img-wait');
      if (img.parentElement) img.parentElement.classList.add('pp-shimmer');
    });
    // load / error do not bubble, but they can be caught on the way down (also covers copies made later, e.g. the home slider)
    document.addEventListener('load', function (e) { if (e.target.tagName === 'IMG') done(e.target); }, true);
    document.addEventListener('error', function (e) { if (e.target.tagName === 'IMG' && e.target.matches(SEL)) broken(e.target); }, true);
    setTimeout(function () { $$('.pp-img-wait').forEach(done); }, 8000);   // never leave a photo hidden
    // page-header photos are CSS backgrounds: shimmer until the picture is in the browser
    $$('.ph-arch, .ph-small').forEach(function (el) {
      var m = /url\(["']?([^"')]+)["']?\)/.exec(el.style.backgroundImage || '');
      if (!m) return;
      var im = new Image();
      el.classList.add('pp-shimmer-bg');
      im.onload = im.onerror = function () { el.classList.remove('pp-shimmer-bg'); };
      im.src = m[1];
      if (im.complete) el.classList.remove('pp-shimmer-bg');
    });
  })();

  // 3c. quantity numbers roll up / down; prices give a little "tick" when they change
  $$('.qty input').forEach(function (i) { i.dataset.ppPrev = i.value; });
  document.addEventListener('change', function (e) {
    var input = e.target;
    if (!input.matches || !input.matches('.qty input')) return;
    var prev = parseInt(input.dataset.ppPrev, 10), now = parseInt(input.value, 10);
    input.dataset.ppPrev = input.value;
    if (reduce || !input.animate || isNaN(prev) || isNaN(now) || prev === now) return;
    var dir = now > prev ? 1 : -1;
    input.animate([{ transform: 'translateY(' + (dir * 80) + '%)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 280, easing: 'cubic-bezier(.22,1,.36,1)' });
  }, true);
  if (!reduce && window.MutationObserver) {
    $$('[data-line-total], [data-sum-total], [data-sum-subtotal], [data-subtotal], [data-stay-total], [data-sum-deposit], [data-stay-deposit]').forEach(function (el) {
      var last = el.textContent;
      new MutationObserver(function () {
        if (el.textContent === last) return;
        last = el.textContent;
        el.classList.remove('pp-tick'); void el.offsetWidth; el.classList.add('pp-tick');
      }).observe(el, { childList: true, characterData: true, subtree: true });
    });
  }
})();
