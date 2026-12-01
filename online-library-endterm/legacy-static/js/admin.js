/* admin.js — administrator panel: dashboard, users, books (CRUD) and bookings. */
(function () {
  'use strict';
  var Lib = window.Lib, V = Lib.v;

  var panels = { dashboard: 'panel-dashboard', users: 'panel-users', books: 'panel-books', bookings: 'panel-bookings' };
  var tabs = document.querySelectorAll('.admin-side [data-tab]');

  function badge(status) { return '<span class="badge badge-' + status.toLowerCase() + '">' + Lib.esc(status) + '</span>'; }

  /* ---------- tabs ---------- */
  function show(name) {
    if (!panels[name]) name = 'dashboard';
    Object.keys(panels).forEach(function (key) { document.getElementById(panels[key]).hidden = key !== name; });
    Array.prototype.forEach.call(tabs, function (t) { t.setAttribute('aria-current', String(t.dataset.tab === name)); });
    if (window.location.hash !== '#' + name) window.history.replaceState(null, '', '#' + name);
  }
  Array.prototype.forEach.call(tabs, function (t) { t.addEventListener('click', function () { show(t.dataset.tab); }); });

  /* ---------- dashboard ---------- */
  function renderDashboard() {
    var bookings = Lib.getBookings();
    var items = [
      ['Users', Lib.getUsers().length],
      ['Books', Lib.getBooks().length],
      ['Bookings', bookings.length],
      ['Pending bookings', bookings.filter(function (b) { return b.status === 'Pending'; }).length]
    ];
    document.getElementById('stats').innerHTML = items.map(function (i) {
      return '<div class="stat"><div class="n">' + i[1] + '</div>' + i[0] + '</div>';
    }).join('');
  }

  /* ---------- users (read only) ---------- */
  function renderUsers() {
    document.getElementById('users-body').innerHTML = Lib.getUsers().map(function (u) {
      return '<tr><td>' + u.id + '</td><td>' + Lib.esc(u.firstName + ' ' + u.lastName) + '</td><td>' + Lib.esc(u.email) + '</td>' +
        '<td>' + (u.phone ? Lib.esc(u.phone) : '—') + '</td><td>' + (u.role === 'admin' ? 'Administrator' : 'Reader') + '</td>' +
        '<td>' + Lib.fmtDate(u.created) + '</td></tr>';
    }).join('');
  }

  /* ---------- books: read ---------- */
  function renderBooks() {
    document.getElementById('books-body').innerHTML = Lib.getBooks().map(function (b) {
      return '<tr><td>' + b.id + '</td><td>' + Lib.esc(b.title) + '</td><td>' + Lib.esc(b.author) + '</td>' +
        '<td>' + Lib.esc(b.genres.join(', ')) + '</td><td>' + Lib.formatLabel(b) + '</td><td>' + (Lib.hasFormat(b, 'paper') ? b.copies : '—') + '</td>' +
        '<td><div class="row-actions"><button class="btn" type="button" data-edit="' + b.id + '">Edit</button>' +
        '<button class="btn btn-danger" type="button" data-delete="' + b.id + '">Delete</button></div></td></tr>';
    }).join('');
  }

  /* ---------- books: create / update ---------- */
  var dlg = document.getElementById('book-dialog');
  var form = document.getElementById('book-form');
  var f = form.elements;
  V.liveClear(form);

  function openBookForm(book) {
    V.clearForm(form);
    form.reset();
    document.getElementById('dialog-title').textContent = book ? 'Edit book' : 'Add book';
    f.id.value = book ? book.id : '';
    if (book) {
      f.title.value = book.title; f.author.value = book.author; f.genres.value = book.genres.join(', ');
      f.year.value = book.year; f.country.value = book.country; f.pages.value = book.pages;
      f.paper.checked = Lib.hasFormat(book, 'paper'); f.ebook.checked = Lib.hasFormat(book, 'ebook');
      f.copies.value = book.copies; f.rating.value = book.rating; f.audio.checked = book.audio;
      f.description.value = book.description;
    } else {
      f.copies.value = 1; f.rating.value = 0; f.paper.checked = true;
    }
    dlg.showModal();
    f.title.focus();
  }

  document.getElementById('add-book').addEventListener('click', function () { openBookForm(null); });
  document.getElementById('cancel-book').addEventListener('click', function () { dlg.close(); });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    V.clearForm(form);
    var year = new Date().getFullYear();
    var genres = f.genres.value.split(',').map(function (g) { return g.trim(); }).filter(Boolean);
    var ratingMsg = '';
    if (f.rating.value === '' || isNaN(Number(f.rating.value))) ratingMsg = 'Rating is required (use 0 for a new book).';
    else if (Number(f.rating.value) < 0 || Number(f.rating.value) > 5) ratingMsg = 'Rating must be between 0 and 5.';

    var formatBox = document.getElementById('formats-field');
    var formatInput = f.paper;                                   // error is shown under the checkbox group
    var formatMsg = !f.paper.checked && !f.ebook.checked ? 'Choose at least one format.' : '';
    var descMsg = V.required(f.description.value, 'Description');
    if (!descMsg && f.description.value.trim().length < 20) descMsg = 'Description must have at least 20 characters.';

    var ok = V.apply([
      [f.title, V.required(f.title.value, 'Title')],
      [f.author, V.required(f.author.value, 'Author')],
      [f.genres, genres.length ? '' : 'Enter at least one genre (separate several with commas).'],
      [f.year, V.integer(f.year.value, 'Year', 1000, year)],
      [f.country, V.required(f.country.value, 'Country')],
      [f.pages, V.integer(f.pages.value, 'Pages', 1, 5000)],
      [formatInput, formatMsg],
      [f.copies, V.integer(f.copies.value, 'Copies', 0, 999)],
      [f.rating, ratingMsg],
      [f.description, descMsg]
    ]);
    if (!ok) return;

    var formats = [];
    if (f.paper.checked) formats.push('paper');
    if (f.ebook.checked) formats.push('ebook');
    var data = {
      title: f.title.value.trim(), author: f.author.value.trim(), genres: genres,
      year: Number(f.year.value), country: f.country.value.trim(), pages: Number(f.pages.value),
      formats: formats, copies: Number(f.copies.value), audio: f.audio.checked,
      rating: Number(f.rating.value), description: f.description.value.trim()
    };

    var books = Lib.getBooks();
    if (f.id.value) {                                              // UPDATE
      var id = Number(f.id.value);
      books = books.map(function (b) { return b.id === id ? Object.assign({}, b, data) : b; });
      Lib.toast('Book updated');
    } else {                                                       // CREATE
      data.id = Lib.nextId(books);
      data.cover = 'default.svg';
      data.added = Lib.today();
      books.push(data);
      Lib.toast('Book added');
    }
    Lib.saveBooks(books);
    dlg.close();
    renderBooks(); renderDashboard();
  });

  /* ---------- books: delete ---------- */
  var delDlg = document.getElementById('delete-dialog');
  var deleteId = null;
  document.getElementById('books-body').addEventListener('click', function (e) {
    var edit = e.target.closest('[data-edit]');
    var del = e.target.closest('[data-delete]');
    if (edit) openBookForm(Lib.getBook(edit.dataset.edit));
    if (del) {
      var b = Lib.getBook(del.dataset.delete);
      deleteId = b.id;
      document.getElementById('delete-name').textContent = b.title;
      delDlg.showModal();
    }
  });
  document.getElementById('delete-no').addEventListener('click', function () { delDlg.close(); });
  document.getElementById('delete-yes').addEventListener('click', function () {
    Lib.saveBooks(Lib.getBooks().filter(function (b) { return b.id !== deleteId; }));
    delDlg.close();
    renderBooks(); renderDashboard();
    Lib.toast('Book deleted');
  });

  /* ---------- bookings: read + change status ---------- */
  function renderBookings() {
    var users = Lib.getUsers();
    var rows = Lib.getBookings().sort(function (a, b) { return b.id - a.id; });
    document.getElementById('bookings-body').innerHTML = rows.length ? rows.map(function (b) {
      var u = users.filter(function (x) { return x.email === b.userEmail; })[0];
      return '<tr><td>#' + b.id + '</td><td>' + Lib.esc(u ? u.firstName + ' ' + u.lastName : b.userEmail) + '<br><small>' + Lib.esc(b.userEmail) + '</small></td>' +
        '<td>' + Lib.esc(b.bookTitle) + '</td><td>' + (b.format === 'ebook' ? 'E-book' : 'Paper') + ' / ' + (b.type === 'borrow' ? 'Borrow' : 'Reserve') + '</td>' +
        '<td>' + Lib.fmtDate(b.startDate) + '<br><small>until ' + Lib.fmtDate(b.returnDate) + '</small></td>' +
        '<td>' + badge(b.status) + '<br><label class="visually-hidden" for="st-' + b.id + '">Status of booking ' + b.id + '</label>' +
        '<select class="status-select" id="st-' + b.id + '" data-booking="' + b.id + '">' +
        Lib.STATUSES.map(function (s) { return '<option' + (s === b.status ? ' selected' : '') + '>' + s + '</option>'; }).join('') +
        '</select></td></tr>';
    }).join('') : '<tr><td colspan="6">No bookings yet.</td></tr>';
  }

  document.getElementById('bookings-body').addEventListener('change', function (e) {
    if (!e.target.matches('[data-booking]')) return;
    var id = Number(e.target.dataset.booking);
    var result = Lib.setBookingStatus(id, e.target.value);   // also updates the paper copies
    renderBookings(); renderDashboard(); renderBooks();
    Lib.toast(result.ok ? 'Status of #' + id + ' changed to ' + e.target.value : result.message);
  });

  document.getElementById('admin-logout').addEventListener('click', Lib.auth.logout);

  renderDashboard(); renderUsers(); renderBooks(); renderBookings();
  show(window.location.hash.replace('#', '') || 'dashboard');
})();
