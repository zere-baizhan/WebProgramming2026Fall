/* catalog.js — search and filtering of the book list. */
(function () {
  'use strict';
  var Lib = window.Lib;

  var form = document.getElementById('filter-form');
  var list = document.getElementById('book-list');
  var info = document.getElementById('results-info');
  var title = document.getElementById('catalog-title');
  var books = Lib.getBooks();

  // fill the genre select from the data
  var genres = [];
  books.forEach(function (b) { b.genres.forEach(function (g) { if (genres.indexOf(g) === -1) genres.push(g); }); });
  genres.sort();
  genres.forEach(function (g) {
    var o = document.createElement('option');
    o.value = g; o.textContent = g;
    form.elements.genre.appendChild(o);
  });

  // initial values from the URL (?q=, ?genre=, ?format=)
  var params = new URLSearchParams(window.location.search);
  form.elements.q.value = params.get('q') || '';
  setSelect(form.elements.genre, params.get('genre'));
  setSelect(form.elements.format, params.get('format'));
  setSelect(form.elements.avail, params.get('avail'));

  function setSelect(select, value) {
    if (value && Array.prototype.some.call(select.options, function (o) { return o.value === value; })) select.value = value;
  }

  function matches(b, q, genre, format, avail) {
    if (q) {
      var hay = (b.title + ' ' + b.author + ' ' + b.genres.join(' ')).toLowerCase();
      if (hay.indexOf(q) === -1) return false;
    }
    if (genre && b.genres.indexOf(genre) === -1) return false;
    if (format && !Lib.hasFormat(b, format)) return false;
    if (avail === 'available' && !Lib.isAvailable(b)) return false;
    return true;
  }

  function render() {
    var f = form.elements;
    var q = f.q.value.trim().toLowerCase();
    var result = books.filter(function (b) { return matches(b, q, f.genre.value, f.format.value, f.avail.value); });

    title.textContent = f.format.value === 'ebook' ? 'E-books' : f.format.value === 'paper' ? 'Paper books' : 'Catalog';
    info.textContent = result.length === 1 ? '1 book found' : result.length + ' books found';
    list.innerHTML = result.length
      ? result.map(Lib.bookRow).join('')
      : '<li class="empty-state"><h2>Nothing found</h2><p>Try a different title, author or filter.</p></li>';

    // keep the URL in sync so the page can be shared and the menu highlights the right item
    var p = new URLSearchParams();
    if (f.q.value.trim()) p.set('q', f.q.value.trim());
    if (f.genre.value) p.set('genre', f.genre.value);
    if (f.format.value) p.set('format', f.format.value);
    if (f.avail.value) p.set('avail', f.avail.value);
    var qs = p.toString();
    window.history.replaceState(null, '', window.location.pathname + (qs ? '?' + qs : ''));
    Lib.markActive();
  }

  form.addEventListener('submit', function (e) { e.preventDefault(); render(); });
  form.addEventListener('input', render);
  form.addEventListener('change', render);
  document.getElementById('reset-filters').addEventListener('click', function () {
    form.reset();
    render();
  });

  render();
})();
