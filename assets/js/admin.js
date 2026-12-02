/* Admin panel helpers (external file: CSP allows no inline JS). */
(function () {
  'use strict';
  // Confirmation for destructive forms: <form data-confirm="…">
  document.addEventListener('submit', function (e) {
    var f = e.target.closest('[data-confirm]') || (e.submitter && e.submitter.form && e.submitter.form.matches('[data-confirm]') ? e.submitter.form : null);
    if (f && !window.confirm(f.getAttribute('data-confirm'))) { e.preventDefault(); }
  }, true);
  // Bulk selection on the requests list
  var all = document.querySelector('[data-check-all]'), boxes = [].slice.call(document.querySelectorAll('[data-check]'));
  var btn = document.querySelector('[data-bulk-btn]'), cnt = document.querySelector('[data-bulk-count]');
  function sync() { var n = boxes.filter(function (b) { return b.checked; }).length; if (cnt) { cnt.textContent = n; } if (btn) { btn.disabled = !n; } }
  if (all) { all.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = all.checked; }); sync(); }); }
  boxes.forEach(function (b) { b.addEventListener('change', sync); });
  // Image preview before upload
  document.querySelectorAll('[data-preview-input]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var img = document.querySelector('[data-preview="' + inp.id + '"]');
      if (img && inp.files && inp.files[0]) { img.src = URL.createObjectURL(inp.files[0]); img.hidden = false; }
    });
  });
  // Live price preview (server-rendered, same templates & conversion as the public site)
  document.querySelectorAll('[data-price-preview]').forEach(function (box) {
    var $ = function (s) { return document.querySelector(s); };
    var byId = function (k) { return $('#' + box.getAttribute('data-' + k)); };
    var price = byId('src-price') || $('[data-fx-price]'), disc = byId('src-discount') || $('[data-fx-discount]'), dep = byId('src-deposit');
    var rate = box.hasAttribute('data-use-rate') ? $('[data-fx-rate]') : null;
    var modeManual = $('input[name="mode"][value="manual"]');
    var timer, seq = 0;
    function run() {
      var p = new URLSearchParams();
      p.set('price', price ? price.value : ''); p.set('discount', disc ? disc.value : '0'); p.set('deposit', dep ? dep.value : '0');
      if (rate && rate.value && (!modeManual || modeManual.checked)) { p.set('rate', rate.value); }
      var my = ++seq;
      fetch(box.getAttribute('data-url') + '?' + p.toString(), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) { if (my === seq) { box.innerHTML = d.html; } })
        .catch(function () {});
    }
    function later() { clearTimeout(timer); timer = setTimeout(run, 150); }
    [price, disc, dep, rate, modeManual, $('input[name="mode"][value="auto"]')].forEach(function (el) { if (el) { el.addEventListener('input', later); el.addEventListener('change', later); } });
    run();
  });
})();
