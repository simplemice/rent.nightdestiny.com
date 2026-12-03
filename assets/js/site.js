/* Nightdestiny Car Rental — progressive enhancement only; every form also works without JS. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var MIN_DAYS = parseInt(document.documentElement.getAttribute('data-min-days') || '3', 10);
  var I18N = {};
  try { I18N = JSON.parse(document.getElementById('i18n').textContent); } catch (e) {}
  /* t('sum.days', 3, '$50') → fills %d / %s placeholders in order */
  function t(key) { var a = Array.prototype.slice.call(arguments, 1), i = 0; return String(I18N[key] || key).replace(/%[sd]/g, function () { return a[i++]; }); }

  function track(name, params) { if (typeof window.gtag === 'function') { window.gtag('event', name, params || {}); } }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function toLocal(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes()); }
  function parseLocal(v) { var m = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/.exec(v || ''); return m ? new Date(+m[1], m[2] - 1, +m[3], +m[4], +m[5]) : null; }

  /* ---- lead attribution: first landing page + external referrer domain of this visit (sessionStorage, no cookies) ---- */
  try {
    if (!sessionStorage.getItem('nd_landing')) {
      sessionStorage.setItem('nd_landing', location.pathname + location.search);
      var rh = '';
      try { rh = document.referrer ? new URL(document.referrer).hostname : ''; } catch (e) {}
      sessionStorage.setItem('nd_ref', rh && rh !== location.hostname ? rh : '');
    }
    $$('[data-attr-landing]').forEach(function (i) { i.value = sessionStorage.getItem('nd_landing') || ''; });
    $$('[data-attr-ref]').forEach(function (i) { i.value = sessionStorage.getItem('nd_ref') || ''; });
  } catch (e) {}

  /* ---- mobile menu ---- */
  var burger = $('[data-burger]'), nav = $('#mainnav');
  if (burger && nav) {
    burger.addEventListener('click', function () {
      var open = nav.classList.toggle('is-open');
      burger.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    nav.addEventListener('click', function (e) { if (e.target.closest('a')) { nav.classList.remove('is-open'); burger.setAttribute('aria-expanded', 'false'); } });
  }

  /* ---- forms: return location toggle + date constraints ---- */
  $$('form').forEach(function (form) {
    var toggle = $('[data-return-toggle]', form), field = $('[data-return-field]', form);
    if (toggle && field) {
      var sync = function () {
        field.hidden = !toggle.checked;
        var sel = $('select', field);
        if (sel) { sel.disabled = !toggle.checked; }
      };
      toggle.addEventListener('change', sync);
      sync();
    }
    var from = $('[data-date-from]', form), to = $('[data-date-to]', form);
    if (from && to) {
      var now = new Date(); now.setMinutes(now.getMinutes() < 30 ? 30 : 60, 0, 0);
      from.min = toLocal(now);
      var bump = function () {
        var f = parseLocal(from.value); if (!f) { return; }
        var minTo = new Date(f.getTime()); minTo.setDate(minTo.getDate() + MIN_DAYS);
        to.min = toLocal(minTo);
        var t = parseLocal(to.value);
        if (!t || t < minTo) { to.value = toLocal(minTo); to.dispatchEvent(new Event('change', { bubbles: true })); }
      };
      from.addEventListener('change', bump);
      bump();
    }
  });

  /* ---- catalogue sort: submit on change ---- */
  $$('[data-autosubmit] select').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });

  /* ---- booking form: live quote + AJAX submit ---- */
  $$('[data-booking]').forEach(function (form) {
    var summary = $('[data-summary]', form), alertBox = $('[data-form-alert]', form), btn = $('[data-submit]', form);
    var result = form.parentNode.querySelector('[data-result]');
    var timer, seq = 0;

    function setText(sel, val) { var el = $(sel, form); if (el) { el.textContent = val; } }
    function carId() { var c = form.elements.car; return c ? c.value : ''; }

    function refreshQuote() {
      if (!carId()) { if (summary) { summary.hidden = true; } return; }
      var params = new URLSearchParams();
      ['car', 'place_from', 'place_to', 'date_from', 'date_to'].forEach(function (n) { var el = form.elements[n]; if (el && !el.disabled) { params.set(n, el.value); } });
      ['insurance', 'chair', 'sim', 'new_return'].forEach(function (n) { var el = form.elements[n]; if (el && el.checked) { params.set(n, '1'); } });
      var my = ++seq;
      if (summary) { summary.classList.add('is-loading'); }
      fetch('/api/quote?' + params.toString(), { headers: { Accept: 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (my !== seq || !d || !d.quote) { return; }
          var q = d.quote, f = d.fmt;
          setText('[data-q="days_label"]', t('sum.days', q.days, f.per_day));
          ['rent', 'delivery', 'options', 'total', 'deposit'].forEach(function (k) {
            setText('[data-q="' + k + '"]', f[k]);
            setText('[data-q="' + k + '_usd"]', f[k + '_usd']);
          });
          var row = $('[data-q-row="options"]', form); if (row) { row.hidden = !(q.options > 0); }
          setText('[data-opt="insurance"]', '+' + f.insurance);
          setText('[data-opt="child_seat"]', '+' + f.child_seat);
          if (summary) { summary.hidden = false; }
          $$('[data-sticky-cta] .price__now').forEach(function (el) { el.textContent = f.per_day; });
          $$('[data-sticky-cta] .price__usd').forEach(function (el) { el.textContent = f.per_day_from; });
        })
        .catch(function () {})
        .then(function () { if (summary && my === seq) { summary.classList.remove('is-loading'); } });
    }
    form.addEventListener('change', function (e) {
      if (e.target.name && ['name', 'phone', 'email', 'messenger', 'comment'].indexOf(e.target.name) === -1) {
        clearTimeout(timer); timer = setTimeout(refreshQuote, 150);
      }
    });

    function showErrors(errors) {
      $$('.field__error', form).forEach(function (p) { p.hidden = true; p.textContent = ''; });
      $$('[aria-invalid]', form).forEach(function (el) { el.removeAttribute('aria-invalid'); });
      var first = null;
      Object.keys(errors || {}).forEach(function (k) {
        var p = $('#err-' + k, form), input = form.elements[k];
        if (p) { p.textContent = errors[k]; p.hidden = false; }
        if (input && input.setAttribute) { input.setAttribute('aria-invalid', 'true'); first = first || input; }
      });
      if (first && first.focus) { first.focus(); }
    }

    function clientCheck() {
      var errors = {};
      if (form.elements.car && !form.elements.car.value) { errors.car = t('v.car'); }
      if ((form.elements.name.value || '').trim().length < 2) { errors.name = t('v.name'); }
      var digits = (form.elements.phone.value || '').replace(/\D/g, '');
      if (digits.length < 6 || digits.length > 15) { errors.phone = t('v.phone'); }
      var em = form.elements.email.value.trim();
      if (em && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(em)) { errors.email = t('v.email'); }
      var f = parseLocal(form.elements.date_from.value), to = parseLocal(form.elements.date_to.value);
      if (!f) { errors.date_from = t('v.date_from'); }
      if (!to) { errors.date_to = t('v.date_to'); }
      else if (f && (to - f) < MIN_DAYS * 864e5) { errors.date_to = t('v.min_days'); }
      return errors;
    }

    form.addEventListener('submit', function (e) {
      if (!window.fetch || !window.FormData) { return; } // plain POST fallback
      e.preventDefault();
      if (btn.disabled) { return; }
      alertBox.hidden = true;
      var errs = clientCheck();
      if (Object.keys(errs).length) { showErrors(errs); return; }
      showErrors({});
      btn.disabled = true;
      var label = btn.textContent; btn.textContent = t('js.sending');
      fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json().catch(function () { return { ok: false, message: t('js.server') }; }); })
        .then(function (d) {
          if (d.ok) {
            var s = d.summary || {};
            if (result) {
              result.querySelector('[data-r="request_id"]').textContent = d.request_id;
              result.querySelector('[data-r="car"]').textContent = s.car || '';
              result.querySelector('[data-r="pickup"]').textContent = s.pickup || '';
              result.querySelector('[data-r="return"]').textContent = s.return || '';
              result.querySelector('[data-r="total"]').textContent = t('r.plus_dep', s.total || '', s.deposit || '');
              result.querySelector('[data-r="note"]').textContent = t(d.notified ? 'r.notified' : 'r.saved', I18N.hours || '');
              form.hidden = true; result.hidden = false; result.focus();
              result.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            if (!d.duplicate) {
              track('generate_lead', { currency: 'USD', value: parseFloat((s.total || '0').replace(/[^0-9.]/g, '')) || 0,
                landing_page: (form.elements._landing || {}).value || '', referrer_host: (form.elements._ref || {}).value || '', site_language: document.documentElement.lang });
            }
            return;
          }
          if (d.errors && Object.keys(d.errors).length) { showErrors(d.errors); }
          alertBox.textContent = d.message || t('js.err_send');
          alertBox.hidden = false;
        })
        .catch(function () {
          alertBox.textContent = t('js.offline');
          alertBox.hidden = false;
        })
        .then(function () { btn.disabled = false; btn.textContent = label; });
    });
  });

  /* ---- gallery lightbox ---- */
  var lb = $('[data-lightbox]');
  if (lb && typeof lb.showModal === 'function') {
    $$('[data-gallery-open]').forEach(function (b) {
      b.addEventListener('click', function () {
        var i = b.getAttribute('data-gallery-open');
        $$('[data-lightbox-img]', lb).forEach(function (img) { img.hidden = img.getAttribute('data-lightbox-img') !== i; });
        lb.showModal();
      });
    });
    lb.addEventListener('click', function (e) { if (e.target === lb || e.target.closest('[data-lightbox-close]')) { lb.close(); } });
  }

  /* ---- sticky mobile CTA: hide while the booking form is on screen ---- */
  var sticky = $('[data-sticky-cta]'), book = $('#book');
  if (sticky && book && 'IntersectionObserver' in window) {
    new IntersectionObserver(function (en) { sticky.classList.toggle('is-hidden', en[0].isIntersecting); }, { rootMargin: '0px 0px -30% 0px' }).observe(book);
  }

  /* ---- WhatsApp: booking-enquiry message with the visitor's own dates (only once they picked / passed dates) ---- */
  var WA_BASE = 'https://wa.me/';
  function ddmmyyyy(v) { var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(v || ''); return m ? m[3] + '.' + m[2] + '.' + m[1] : ''; }
  function updateWaEnquiry() {
    var f = $('[data-date-from]'), tt = $('[data-date-to]');
    var a1 = f ? ddmmyyyy(f.value) : '', a2 = tt ? ddmmyyyy(tt.value) : '';
    if (!a1 || !a2) { return; }
    var sel = $('[data-car-select]'), selName = sel && sel.value ? sel.options[sel.selectedIndex].text : '';
    $$('a[data-wa-enquiry]').forEach(function (a) {
      var car = a.getAttribute('data-wa-car') || selName, dates = a1 + ' – ' + a2;
      var msg = car ? t('wa.msg_enquiry', car, dates) : t('wa.msg_enquiry_nocar', dates);
      a.href = a.href.split('?')[0] + '?text=' + encodeURIComponent(msg);
    });
  }
  if (/[?&]date_from=/.test(location.search)) { updateWaEnquiry(); }
  document.addEventListener('change', function (e) { if (e.target.closest && e.target.closest('[data-date-from],[data-date-to],[data-car-select]')) { updateWaEnquiry(); } });

  /* ---- contact click tracking (GA4) + WhatsApp lead log ---- */
  var waSid = '';
  function waSession() {   // anonymous per-tab id, sessionStorage only (no cookie, no personal data)
    if (waSid) { return waSid; }
    try { waSid = sessionStorage.getItem('nd_sid') || ''; } catch (e) {}
    if (!/^[a-f0-9]{16}$/.test(waSid)) {
      var b = new Uint8Array(8);
      if (window.crypto && crypto.getRandomValues) { crypto.getRandomValues(b); } else { for (var i = 0; i < 8; i++) { b[i] = Math.floor(Math.random() * 256); } }
      waSid = Array.prototype.map.call(b, function (x) { return ('0' + x.toString(16)).slice(-2); }).join('');
      try { sessionStorage.setItem('nd_sid', waSid); } catch (e) {}
    }
    return waSid;
  }
  function waEventId() {
    var b = new Uint8Array(12), s = '';
    if (window.crypto && crypto.getRandomValues) { crypto.getRandomValues(b); } else { for (var i = 0; i < 12; i++) { b[i] = Math.floor(Math.random() * 256); } }
    for (var j = 0; j < b.length; j++) { s += ('0' + b[j].toString(16)).slice(-2); }
    return s;
  }
  function waLocation(a) {
    var l = a.getAttribute('data-wa-loc');
    if (l) { return l; }
    return a.closest('header') ? 'header' : a.closest('footer') ? 'footer' : 'other';
  }
  function logWhatsapp(a) {
    var href = a.href, now = Date.now();
    if (a.__waAt && now - a.__waAt < 1500) { return; }   // one physical click = one event (double-tap, touch + click) — per button
    a.__waAt = now;
    var text = '';
    try { text = new URL(href).searchParams.get('text') || ''; } catch (e) {}
    var payload = JSON.stringify({
      event_id: waEventId(), event: 'whatsapp_click', session: waSession(),
      page: location.pathname + location.search, title: document.title, location: waLocation(a),
      car_id: parseInt(document.documentElement.getAttribute('data-car-id') || '0', 10) || 0,
      car: document.documentElement.getAttribute('data-car-name') || '',
      message: text, referrer: document.referrer || '', lang: document.documentElement.lang || ''
    });
    try {
      var sent = navigator.sendBeacon && navigator.sendBeacon('/api/wa-click', new Blob([payload], { type: 'text/plain;charset=UTF-8' }));
      if (!sent) { fetch('/api/wa-click', { method: 'POST', body: payload, keepalive: true, credentials: 'omit', headers: { 'Content-Type': 'text/plain;charset=UTF-8' } }).catch(function () {}); }
    } catch (err) { /* tracking must never block WhatsApp */ }
    track('whatsapp_click', { button_location: waLocation(a), car_name: document.documentElement.getAttribute('data-car-name') || '' });
  }
  document.addEventListener('click', function (e) {
    var el = e.target.closest && e.target.closest('a');
    if (!el) { return; }
    if (el.hasAttribute('data-track')) { track('contact_click', { contact_method: el.getAttribute('data-track') }); }
    if ((el.getAttribute('href') || '').indexOf(WA_BASE) === 0) { try { logWhatsapp(el); } catch (err) {} }
  });
  /* middle-click / "open in new tab" via auxclick */
  document.addEventListener('auxclick', function (e) {
    var el = e.target.closest && e.target.closest('a');
    if (e.button === 1 && el && (el.getAttribute('href') || '').indexOf(WA_BASE) === 0) { try { logWhatsapp(el); } catch (err) {} }
  });

})();
