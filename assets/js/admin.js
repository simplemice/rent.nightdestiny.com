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
})();
