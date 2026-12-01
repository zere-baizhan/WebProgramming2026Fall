/* booking.js — borrow / reserve form and confirmation (page: pages/booking.html?id=N&type=borrow|reserve). */
(function () {
  'use strict';
  var Lib = window.Lib, V = Lib.v;

  var params = new URLSearchParams(window.location.search);
  var book = Lib.getBook(params.get('id'));
  var card = document.getElementById('booking-card');

  if (!book) {
    card.innerHTML = '<h1>Book not found</h1><p>Please choose a book from the catalog first.</p>' +
      '<a class="btn btn-primary" href="catalog.html">GO TO CATALOG</a>';
    return;
  }

  var user = Lib.user;
  var type = params.get('type') === 'reserve' ? 'reserve' : 'borrow';
  var MAX_ADVANCE_DAYS = 30;     // a reservation can be made up to 30 days ahead
  var TIMES = ['10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00'];

  // cover + title + format
  document.getElementById('b-cover').src = Lib.coverUrl(book);
  document.getElementById('b-cover').alt = 'Cover of ' + book.title;
  document.getElementById('b-title').textContent = book.title;
  document.getElementById('b-author').textContent = book.author;

  var form = document.getElementById('booking-form');
  var f = form.elements;
  var formatField = document.getElementById('format-field');
  var timeField = document.getElementById('time-field');
  var btnBorrow = document.getElementById('type-borrow');
  var btnReserve = document.getElementById('type-reserve');
  var returnBy = document.getElementById('return-by');

  // format select (only formats the book really has)
  book.formats.forEach(function (fmt) {
    var o = document.createElement('option');
    o.value = fmt; o.textContent = fmt === 'ebook' ? 'E-book (online)' : 'Paper book (pick up at the library)';
    f.format.appendChild(o);
  });
  if (book.formats.length === 1) f.format.value = book.formats[0];
  document.getElementById('b-format').textContent = Lib.formatLabel(book);

  TIMES.forEach(function (t) {
    var o = document.createElement('option'); o.value = t; o.textContent = t; f.time.appendChild(o);
  });

  function paperOutOfStock() { return f.format.value === 'paper' && book.copies < 1; }

  function setType(t) {
    type = t;
    btnBorrow.setAttribute('aria-pressed', String(t === 'borrow'));
    btnReserve.setAttribute('aria-pressed', String(t === 'reserve'));
    var today = Lib.today();
    if (t === 'borrow') {                       // borrowing starts today
      f.date.min = today; f.date.max = today; f.date.value = today; f.date.readOnly = true;
    } else {                                    // reservation: from tomorrow, up to 30 days ahead
      f.date.readOnly = false;
      f.date.min = Lib.addDays(today, 1); f.date.max = Lib.addDays(today, MAX_ADVANCE_DAYS);
      if (f.date.value <= today || f.date.value > f.date.max) f.date.value = Lib.addDays(today, 1);
    }
    V.setError(f.date, '');
    updateSummary();
  }

  function updateFormat() {
    var isPaper = f.format.value === 'paper';
    timeField.hidden = !isPaper;
    document.getElementById('format-hint').textContent = isPaper
      ? (book.copies > 0 ? book.copies + ' paper ' + (book.copies === 1 ? 'copy' : 'copies') + ' available.' : 'All paper copies are borrowed — you can only reserve.')
      : '';
    updateSummary();
  }

  function updateSummary() {
    var start = Lib.parseIso(f.date.value) ? f.date.value : '';
    returnBy.textContent = start ? Lib.fmtDate(Lib.addDays(start, f.days.value)) : '—';
  }

  btnBorrow.addEventListener('click', function () { setType('borrow'); });
  btnReserve.addEventListener('click', function () { setType('reserve'); });
  f.format.addEventListener('change', updateFormat);
  f.date.addEventListener('change', updateSummary);
  f.days.addEventListener('change', updateSummary);
  V.liveClear(form);

  setType(type);
  updateFormat();

  /* ---------- submit ---------- */
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    V.clearForm(form);

    var formatMsg = f.format.value ? '' : 'Please choose a format.';
    var dateMsg = '';
    var d = Lib.parseIso(f.date.value);
    if (!f.date.value) dateMsg = 'Please choose a date.';
    else if (!d) dateMsg = 'Please enter a valid date.';
    else if (f.date.value < Lib.today()) dateMsg = 'The date cannot be in the past.';
    else if (type === 'reserve' && f.date.value <= Lib.today()) dateMsg = 'A reservation must start from tomorrow. To take the book today, choose "Borrow".';
    else if (f.date.value > Lib.addDays(Lib.today(), MAX_ADVANCE_DAYS)) dateMsg = 'You can reserve a book up to ' + MAX_ADVANCE_DAYS + ' days ahead.';

    var daysMsg = V.integer(f.days.value, 'Loan period', 1, 30);
    var timeMsg = f.format.value === 'paper' && !f.time.value ? 'Please choose a pickup time.' : '';
    var noteMsg = f.note.value.length > 300 ? 'Additional information must be 300 characters or fewer.' : '';

    // business rules
    if (!formatMsg && type === 'borrow' && paperOutOfStock()) formatMsg = 'No paper copies are available now. Choose "Reserve" or the e-book.';
    var active = Lib.getBookings().some(function (b) {
      return b.userEmail === user.email && b.bookId === book.id && (b.status === 'Pending' || b.status === 'Confirmed' || b.status === 'Borrowed');
    });
    var alertMsg = active ? 'You already have an active booking for this book. See "My bookings" in your profile.' : '';
    if (alertMsg) V.formAlert(form, alertMsg);

    var ok = V.apply([[f.format, formatMsg], [f.date, dateMsg], [f.days, daysMsg], [f.time, timeMsg], [f.note, noteMsg]]);
    if (!ok || active) return;

    var bookings = Lib.getBookings();
    var booking = {
      id: Lib.nextId(bookings, 10451),
      userEmail: user.email,
      bookId: book.id,
      bookTitle: book.title,
      format: f.format.value,
      type: type,
      startDate: f.date.value,
      days: Number(f.days.value),
      returnDate: Lib.addDays(f.date.value, f.days.value),
      time: f.format.value === 'paper' ? f.time.value : '',
      note: f.note.value.trim(),
      status: 'Pending',
      created: Lib.today()
    };
    Lib.holdCopyForNewBooking(booking);       // paper book: takes one free copy
    bookings.push(booking);
    Lib.saveBookings(bookings);
    showConfirmation(booking);
  });

  function showConfirmation(b) {
    var rows = [
      ['Booking ID', '#' + b.id],
      ['Book', Lib.esc(b.bookTitle)],
      ['Type', b.type === 'borrow' ? 'Borrow' : 'Reserve'],
      ['Format', b.format === 'ebook' ? 'E-book' : 'Paper book'],
      [b.type === 'borrow' ? 'Date' : 'Pickup date', Lib.fmtDate(b.startDate)]
    ];
    if (b.time) rows.push(['Time', b.time]);
    rows.push(['Return by', Lib.fmtDate(b.returnDate)], ['Status', 'Pending confirmation']);

    document.title = 'Booking confirmed — Online Library';
    card.className = 'panel booking-card success-card';
    card.innerHTML = '<div class="success-icon" aria-hidden="true">✓</div>' +
      '<h1>Success</h1><p role="status" style="font-size:1.25rem">Your booking is confirmed!</p>' +
      '<dl class="success-details">' + rows.map(function (r) { return '<dt>' + r[0] + '</dt><dd>' + r[1] + '</dd>'; }).join('') + '</dl>' +
      '<p><a class="btn btn-primary btn-block" href="../profile.html#bookings">VIEW MY BOOKINGS</a></p>' +
      '<p style="margin:0"><a class="link" href="catalog.html">Back to catalog</a></p>';
    card.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
})();
