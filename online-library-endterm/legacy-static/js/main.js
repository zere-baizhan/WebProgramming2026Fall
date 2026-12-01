/* main.js — code shared by all pages: access check, navigation, helpers, book cards. */
(function () {
  'use strict';
  var Lib = window.Lib;
  var body = document.body;

  /* ---------- helpers ---------- */
  Lib.esc = function (s) {
    return String(s === undefined || s === null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  };
  Lib.coverUrl = function (b) { return Lib.root + 'images/books/' + (b.cover || 'default.svg'); };
  Lib.bookUrl = function (id) { return Lib.root + 'pages/book.html?id=' + id; };
  Lib.initials = function (u) { return ((u.firstName || '?').charAt(0) + (u.lastName || '').charAt(0)).toUpperCase(); };

  var toastTimer;
  Lib.toast = function (message) {
    var el = document.getElementById('toast');
    if (!el) {
      el = document.createElement('div');
      el.id = 'toast'; el.className = 'toast'; el.setAttribute('role', 'status');
      document.body.appendChild(el);
    }
    el.textContent = message;
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { el.classList.remove('show'); }, 2600);
  };

  /* ---------- book markup (used on several pages) ---------- */
  Lib.bookCard = function (b) {
    var ok = Lib.isAvailable(b);
    return '<article class="book-card">' +
      '<a href="' + Lib.bookUrl(b.id) + '" aria-label="' + Lib.esc(b.title) + ' — view details">' +
      '<img class="cover" src="' + Lib.coverUrl(b) + '" alt="Cover of ' + Lib.esc(b.title) + '" loading="lazy"></a>' +
      '<div class="info"><h3>' + Lib.esc(b.title) + '</h3>' +
      '<span class="meta">' + Lib.esc(b.author) + '<br>' + Lib.formatLabel(b) + '</span>' +
      '<span class="rating"><span class="star">★</span> ' + Lib.ratingText(b) + '</span>' +
      '<div class="card-foot"><span class="tag ' + (ok ? 'tag-ok' : 'tag-warn') + '">' + (ok ? 'Available' : 'Reserve only') + '</span>' +
      '<a class="btn btn-small" href="' + Lib.bookUrl(b.id) + '">details</a></div></div></article>';
  };

  Lib.bookRow = function (b) {
    var ok = Lib.isAvailable(b);
    return '<li class="book-row">' +
      '<a href="' + Lib.bookUrl(b.id) + '" tabindex="-1" aria-hidden="true"><img src="' + Lib.coverUrl(b) + '" alt="" loading="lazy"></a>' +
      '<div><h2><a href="' + Lib.bookUrl(b.id) + '">' + Lib.esc(b.title) + '</a></h2>' +
      '<p class="meta">' + Lib.esc(b.author) + '</p>' +
      '<p class="meta">' + Lib.formatLabel(b) + ' &nbsp; <span class="star">★</span> ' + Lib.ratingText(b) +
      ' &nbsp; <span class="tag ' + (ok ? 'tag-ok' : 'tag-warn') + '">' + (ok ? 'Available' : 'Reserve only') + '</span></p>' +
      '<p class="desc">' + Lib.esc(b.description) + '</p></div>' +
      '<div class="row-action"><a class="btn" href="' + Lib.bookUrl(b.id) + '">VIEW DETAILS</a></div></li>';
  };

  /* ---------- navigation ---------- */
  function markActive() {
    var params = new URLSearchParams(window.location.search);
    var here = window.location.pathname.split('/').pop() || 'index.html';
    var fmt = params.get('format') || '';
    var links = document.querySelectorAll('.site-nav ul a');
    Array.prototype.forEach.call(links, function (a) {
      var url = new URL(a.getAttribute('href'), window.location.href);
      var file = url.pathname.split('/').pop();
      var linkFmt = url.searchParams.get('format') || '';
      var active = file === here && (here !== 'catalog.html' || linkFmt === fmt);
      if (active) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
    });
  }
  Lib.markActive = markActive;

  function setupNav() {
    var toggle = document.querySelector('.nav-toggle');
    var nav = document.getElementById('site-nav');
    if (toggle && nav) {
      toggle.addEventListener('click', function () {
        var open = nav.classList.toggle('open');
        toggle.setAttribute('aria-expanded', String(open));
      });
    }

    var user = Lib.auth.current();
    var nameEl = document.querySelector('.user-name');
    if (user && nameEl) nameEl.textContent = user.firstName;
    var adminItem = document.querySelector('.admin-only');
    if (adminItem && user && user.role === 'admin') adminItem.hidden = false;

    var logout = document.querySelector('.btn-logout');
    if (logout) logout.addEventListener('click', Lib.auth.logout);
    markActive();
  }

  /* ---------- start ---------- */
  var mode = body.dataset.auth;
  if (mode && mode !== 'public') {
    if (!Lib.auth.guard(mode)) return;      // redirecting
  }
  setupNav();
  body.classList.add('ready');
  Lib.user = Lib.auth.current();
})();
