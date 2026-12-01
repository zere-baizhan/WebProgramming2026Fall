/* main.js — code shared by all pages: helpers, AJAX wrappers, toasts, confirm dialog, mobile menu. */
(function () {
  'use strict';
  var Lib = window.Lib = window.Lib || {};
  Lib.root = document.body.dataset.root || '';

  /* ---------- helpers ---------- */
  Lib.esc = function (s) {
    return String(s === undefined || s === null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  };

  function pad(n) { return (n < 10 ? '0' : '') + n; }
  Lib.toIso = function (d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); };
  Lib.parseIso = function (iso) {
    var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
    if (!m) return null;
    var d = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
    return d.getMonth() === Number(m[2]) - 1 && d.getDate() === Number(m[3]) ? d : null;   // rejects 2026-02-31
  };
  Lib.today = function () { return Lib.toIso(new Date()); };
  Lib.addDays = function (iso, n) { var d = Lib.parseIso(iso); d.setDate(d.getDate() + Number(n)); return Lib.toIso(d); };
  Lib.fmtDate = function (iso) { var d = Lib.parseIso(iso); return d ? pad(d.getDate()) + '.' + pad(d.getMonth() + 1) + '.' + d.getFullYear() : '—'; };

  /* ---------- toast message ---------- */
  var toastTimer;
  Lib.toast = function (message, isError) {
    var el = document.getElementById('toast');
    if (!el) {
      el = document.createElement('div');
      el.id = 'toast'; el.className = 'toast'; el.setAttribute('role', 'status');
      document.body.appendChild(el);
    }
    el.textContent = message;
    el.classList.toggle('toast-error', !!isError);
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { el.classList.remove('show'); }, 3200);
  };

  /* ---------- AJAX (Fetch API + JSON) ----------
     Both helpers return a Promise that resolves with the parsed JSON ({ok:true,...})
     or rejects with an Error whose message can be shown to the user. */
  function csrf() {
    var m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.content : '';
  }
  function handle(response) {
    return response.text().then(function (text) {
      var data = null;
      try { data = JSON.parse(text); } catch (e) { /* not JSON */ }
      if (!data) throw new Error('The server returned an unexpected answer (HTTP ' + response.status + ').');
      if (response.status === 401) { window.location.href = Lib.root + 'login.php'; throw new Error('Please log in first.'); }
      if (!response.ok || data.ok === false) {
        var err = new Error(data.error || 'Request failed (HTTP ' + response.status + ').');
        err.data = data;
        throw err;
      }
      return data;
    });
  }
  function networkError(e) {
    if (e && e.data !== undefined) throw e;               // already a server message
    if (e instanceof TypeError) throw new Error('Cannot reach the server. Check your connection and try again.');
    throw e;
  }
  Lib.getJson = function (url) {
    return fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } }).then(handle).catch(networkError);
  };
  Lib.postJson = function (url, fields) {
    var body = new URLSearchParams();
    Object.keys(fields || {}).forEach(function (k) { body.append(k, fields[k]); });
    return fetch(url, {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-CSRF-Token': csrf(), 'Content-Type': 'application/x-www-form-urlencoded' },
      body: body.toString()
    }).then(handle).catch(networkError);
  };

  /* ---------- confirmation dialog (returns a Promise<boolean>) ---------- */
  Lib.confirm = function (title, text, yesLabel) {
    var dlg = document.getElementById('confirm-dialog');
    if (!dlg || typeof dlg.showModal !== 'function') return Promise.resolve(window.confirm(text));
    document.getElementById('confirm-title').textContent = title;
    document.getElementById('confirm-text').textContent = text;
    if (yesLabel) document.getElementById('confirm-yes').textContent = yesLabel;
    return new Promise(function (resolve) {
      var yes = document.getElementById('confirm-yes'), no = document.getElementById('confirm-no');
      function done(v) { yes.removeEventListener('click', onYes); no.removeEventListener('click', onNo); dlg.removeEventListener('cancel', onNo); dlg.close(); resolve(v); }
      function onYes() { done(true); }
      function onNo() { done(false); }
      yes.addEventListener('click', onYes); no.addEventListener('click', onNo); dlg.addEventListener('cancel', onNo);
      dlg.showModal();
      no.focus();
    });
  };

  /* ---------- mobile menu ---------- */
  var toggle = document.querySelector('.nav-toggle');
  var nav = document.getElementById('site-nav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', String(open));
    });
  }

  /* ---------- flash banner can be closed by a click ---------- */
  var flash = document.querySelector('.flash');
  if (flash) flash.addEventListener('click', function () { flash.hidden = true; });
})();
