/* catalog.js — live search, filtering, sorting and pagination WITHOUT reloading the page.
   The data comes from api/books.php (JSON). Without JavaScript the same form still works through PHP. */
(function () {
  'use strict';
  var Lib = window.Lib;

  var form = document.getElementById('filter-form');
  var list = document.getElementById('book-list');
  var info = document.getElementById('results-info');
  var pager = document.getElementById('pagination');
  var loading = document.getElementById('loading');
  var title = document.getElementById('catalog-title');
  var reset = document.getElementById('reset-filters');
  var page = Number(new URLSearchParams(window.location.search).get('page')) || 1;
  var timer, requestId = 0;

  function params(p) {
    var q = new URLSearchParams();
    ['q', 'genre', 'format', 'avail', 'sort'].forEach(function (n) {
      var v = form.elements[n].value.trim();
      if (v) q.set(n, v);
    });
    if (p > 1) q.set('page', p);
    return q;
  }

  function rowHtml(b) {
    var url = Lib.root + b.url;
    return '<li class="book-row">' +
      '<a href="' + Lib.esc(url) + '" tabindex="-1" aria-hidden="true"><img src="' + Lib.esc(Lib.root + b.cover) + '" alt="" loading="lazy"></a>' +
      '<div><h2><a href="' + Lib.esc(url) + '">' + Lib.esc(b.title) + '</a></h2>' +
      '<p class="meta">' + Lib.esc(b.author) + '</p>' +
      '<p class="meta">' + Lib.esc(b.format) + ' &nbsp; <span class="star">★</span> ' + Lib.esc(b.rating) + ' &nbsp; ' +
      '<span class="tag ' + (b.available ? 'tag-ok' : 'tag-warn') + '">' + (b.available ? 'Available' : 'Reserve only') + '</span></p>' +
      '<p class="desc">' + Lib.esc(b.description) + '</p></div>' +
      '<div class="row-action"><a class="btn" href="' + Lib.esc(url) + '">VIEW DETAILS</a></div></li>';
  }

  function pagerHtml(data) {
    if (data.pages <= 1) return '';
    var html = '<nav class="pagination" aria-label="Pages of the catalog"><ul>';
    function item(p, label, current, disabled) {
      if (disabled) return '<li><span class="page-link disabled">' + label + '</span></li>';
      return '<li><a class="page-link' + (current ? ' current' : '') + '" href="catalog.php?' + params(p).toString() + '" data-page="' + p + '"' + (current ? ' aria-current="page"' : '') + '>' + label + '</a></li>';
    }
    html += item(data.page - 1, '‹ Prev', false, data.page <= 1);
    for (var i = 1; i <= data.pages; i++) html += item(i, String(i), i === data.page, false);
    html += item(data.page + 1, 'Next ›', false, data.page >= data.pages);
    return html + '</ul></nav>';
  }

  function load(p) {
    page = p || 1;
    var my = ++requestId;                      // ignore answers of outdated requests
    loading.hidden = false;
    list.setAttribute('aria-busy', 'true');
    Lib.getJson(Lib.root + 'api/books.php?' + params(page).toString()).then(function (data) {
      if (my !== requestId) return;
      page = data.page;
      info.textContent = data.total === 1 ? '1 book found' : data.total + ' books found';
      list.innerHTML = data.items.length
        ? data.items.map(rowHtml).join('')
        : '<li class="empty-state"><h2>Nothing found</h2><p>Try a different title, author or filter.</p></li>';
      pager.innerHTML = pagerHtml(data);
      title.textContent = form.elements.format.value === 'ebook' ? 'E-books' : form.elements.format.value === 'paper' ? 'Paper books' : 'Catalog';
      var qs = params(page).toString();
      window.history.replaceState(null, '', window.location.pathname + (qs ? '?' + qs : ''));
    }).catch(function (err) {
      if (my !== requestId) return;
      list.innerHTML = '<li class="empty-state"><h2>Could not load the books</h2><p>' + Lib.esc(err.message) + '</p><button class="btn" type="button" id="retry">TRY AGAIN</button></li>';
      pager.innerHTML = '';
      info.textContent = '';
    }).then(function () {
      if (my !== requestId) return;
      loading.hidden = true;
      list.removeAttribute('aria-busy');
    });
  }

  form.addEventListener('submit', function (e) { e.preventDefault(); load(1); });
  form.addEventListener('change', function () { load(1); });
  form.elements.q.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(function () { load(1); }, 300); });
  reset.addEventListener('click', function (e) { e.preventDefault(); form.reset(); load(1); });
  pager.addEventListener('click', function (e) {
    var a = e.target.closest('a[data-page]');
    if (!a) return;
    e.preventDefault();
    load(Number(a.dataset.page));
    form.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
  list.addEventListener('click', function (e) { if (e.target.id === 'retry') load(page); });
})();
