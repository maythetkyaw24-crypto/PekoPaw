// Peko Paw – form helpers: password show/hide, strong-password checklist, confirmation match, digits-only phone.
(function () {
  // Eye toggle
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-pw-toggle]');
    if (!btn) return;
    var input = document.getElementById(btn.getAttribute('data-pw-toggle'));
    if (!input) return;
    var show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.setAttribute('aria-pressed', show ? 'true' : 'false');
    btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    btn.classList.toggle('on', show);
    input.focus();
  });

  var tests = {
    len: function (v) { return v.length >= 8; },
    lower: function (v) { return /[a-z]/.test(v); },
    upper: function (v) { return /[A-Z]/.test(v); },
    num: function (v) { return /\d/.test(v); },
    sym: function (v) { return /[^A-Za-z0-9]/.test(v); }
  };

  function checkStrength(input) {
    var list = document.querySelector('[data-pw-rules="' + input.id + '"]');
    if (!list) return;
    var v = input.value, ok = true;
    list.querySelectorAll('[data-rule]').forEach(function (li) {
      var pass = tests[li.getAttribute('data-rule')](v);
      li.classList.toggle('ok', pass);
      if (!pass) ok = false;
    });
    input.setCustomValidity(ok || !v ? '' : 'Use at least 8 characters with upper and lower case letters, a number and a symbol.');
  }

  function checkConfirm(confirm) {
    var main = document.getElementById(confirm.getAttribute('data-pw-confirm'));
    if (!main) return;
    confirm.setCustomValidity(confirm.value && confirm.value !== main.value ? 'The passwords do not match.' : '');
  }

  document.addEventListener('input', function (e) {
    var t = e.target;
    if (t.matches('[data-pw-meter]')) {
      checkStrength(t);
      document.querySelectorAll('[data-pw-confirm="' + t.id + '"]').forEach(checkConfirm);
    }
    if (t.matches('[data-pw-confirm]')) checkConfirm(t);
    if (t.matches('[data-digits]')) {
      var max = parseInt(t.getAttribute('maxlength') || '11', 10);
      var clean = t.value.replace(/\D/g, '').slice(0, max);
      if (clean !== t.value) t.value = clean;
    }
  });

  document.querySelectorAll('[data-pw-meter]').forEach(checkStrength);
})();

// v2.3 pet form: − / + buttons for the age (years 0–30, months 0–11; 12 months roll over to a year)
document.addEventListener('click', function (e) {
  var b = e.target.closest('.pf-step');
  if (!b) return;
  var inp = document.getElementById(b.getAttribute('data-for'));
  if (!inp) return;
  var step = parseInt(b.getAttribute('data-step'), 10);
  var v = (parseInt(inp.value, 10) || 0) + step;
  var min = parseInt(inp.min, 10) || 0, max = parseInt(inp.max, 10);
  if (inp.id === 'age_months') {
    var y = document.getElementById('age_years');
    if (v > max && y) { v = 0; y.value = Math.min((parseInt(y.value, 10) || 0) + 1, parseInt(y.max, 10) || 30); }
    if (v < min && y && (parseInt(y.value, 10) || 0) > 0) { v = max; y.value = (parseInt(y.value, 10) || 0) - 1; }
  }
  inp.value = Math.max(min, Math.min(max, v));
  inp.dispatchEvent(new Event('input', { bubbles: true }));
});
