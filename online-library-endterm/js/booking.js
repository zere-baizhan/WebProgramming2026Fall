/* booking.js — borrow / reserve form: type switch, dynamic return date, client-side validation. */
(function () {
  'use strict';
  var Lib = window.Lib, V = Lib.v;

  var form = document.getElementById('booking-form');
  var f = form.elements;
  var today = form.dataset.today, maxDate = form.dataset.max;
  var copies = Number(form.dataset.copies);
  var timeField = document.getElementById('time-field');
  var btnBorrow = document.getElementById('type-borrow');
  var btnReserve = document.getElementById('type-reserve');
  var returnBy = document.getElementById('return-by');
  var hint = document.getElementById('format-hint');
  var type = f.type.value === 'reserve' ? 'reserve' : 'borrow';

  function setType(t, keepDate) {
    type = t;
    f.type.value = t;
    btnBorrow.setAttribute('aria-pressed', String(t === 'borrow'));
    btnReserve.setAttribute('aria-pressed', String(t === 'reserve'));
    if (t === 'borrow') {                     // borrowing starts today
      f.date.min = today; f.date.max = today; f.date.value = today; f.date.readOnly = true;
    } else {                                  // reservation: from tomorrow, up to 30 days ahead
      f.date.readOnly = false;
      f.date.min = Lib.addDays(today, 1); f.date.max = maxDate;
      if (!keepDate || f.date.value <= today || f.date.value > maxDate) f.date.value = Lib.addDays(today, 1);
    }
    V.setError(f.date, '');
    updateSummary();
  }

  function updateFormat() {
    var isPaper = f.format.value === 'paper';
    timeField.hidden = !isPaper;
    hint.textContent = isPaper
      ? (copies > 0 ? copies + ' paper ' + (copies === 1 ? 'copy' : 'copies') + ' available.' : 'All paper copies are borrowed — you can only reserve.')
      : '';
  }

  function updateSummary() {
    returnBy.textContent = Lib.parseIso(f.date.value) ? Lib.fmtDate(Lib.addDays(f.date.value, f.days.value)) : '—';
  }

  btnBorrow.addEventListener('click', function () { setType('borrow'); });
  btnReserve.addEventListener('click', function () { setType('reserve'); });
  f.format.addEventListener('change', updateFormat);
  f.date.addEventListener('change', updateSummary);
  f.days.addEventListener('change', updateSummary);
  V.liveClear(form);

  setType(type, true);
  updateFormat();

  form.addEventListener('submit', function (e) {
    V.clearForm(form);
    var formatMsg = f.format.value ? '' : 'Please choose a format.';
    var dateMsg = '';
    var d = Lib.parseIso(f.date.value);
    if (!f.date.value) dateMsg = 'Please choose a date.';
    else if (!d) dateMsg = 'Please enter a valid date.';
    else if (f.date.value < today) dateMsg = 'The date cannot be in the past.';
    else if (type === 'reserve' && f.date.value <= today) dateMsg = 'A reservation must start from tomorrow. To take the book today, choose "Borrow".';
    else if (f.date.value > maxDate) dateMsg = 'You can reserve a book up to 30 days ahead.';
    var timeMsg = f.format.value === 'paper' && !f.time.value ? 'Please choose a pickup time.' : '';
    var noteMsg = f.note.value.length > 300 ? 'Additional information must be 300 characters or fewer.' : '';
    if (!formatMsg && type === 'borrow' && f.format.value === 'paper' && copies < 1) formatMsg = 'No paper copies are available now. Choose "Reserve" or the e-book.';

    var ok = V.apply([[f.format, formatMsg], [f.date, dateMsg], [f.days, V.integer(f.days.value, 'Loan period', 1, 30)], [f.time, timeMsg], [f.note, noteMsg]]);
    if (!ok) e.preventDefault();
  });
})();
