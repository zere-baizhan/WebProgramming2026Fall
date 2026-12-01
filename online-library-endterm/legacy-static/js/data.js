/* data.js — "database" of the project.
   There is no server, so users, books and bookings are kept in localStorage.
   Sample data is written on the first visit. */
(function () {
  'use strict';

  var Lib = window.Lib = window.Lib || {};
  Lib.root = document.body.dataset.root || '';

  var KEYS = { users: 'lib_users', books: 'lib_books', bookings: 'lib_bookings', session: 'lib_session', seed: 'lib_seed_version' };
  var SEED_VERSION = '1';

  /* ---------- safe storage (falls back to memory if localStorage is blocked) ---------- */
  var memory = {};
  var store = {
    get: function (key) {
      try { return window.localStorage.getItem(key); } catch (e) { return memory[key] || null; }
    },
    set: function (key, value) {
      try { window.localStorage.setItem(key, value); } catch (e) { memory[key] = value; }
    },
    remove: function (key) {
      try { window.localStorage.removeItem(key); } catch (e) { delete memory[key]; }
    }
  };
  function read(key, fallback) {
    var raw = store.get(key);
    if (raw === null || raw === undefined) return fallback;
    try { return JSON.parse(raw); } catch (e) { return fallback; }
  }
  function write(key, value) { store.set(key, JSON.stringify(value)); }
  Lib.store = store;
  Lib.KEYS = KEYS;

  /* ---------- sample data ---------- */
  var SEED_BOOKS = [
    { id: 1, title: 'Pride and Prejudice', author: 'Jane Austen', genres: ['Classic', 'Romance'], year: 1813, country: 'United Kingdom', pages: 432, formats: ['paper', 'ebook'], copies: 3, audio: true, rating: 4.5, cover: 'book-1.svg', added: '2026-08-12',
      description: 'Elizabeth Bennet has to deal with family pressure, social expectations and her complicated feelings for the proud Mr. Darcy.' },
    { id: 2, title: 'Dracula', author: 'Bram Stoker', genres: ['Classic', 'Horror'], year: 1897, country: 'Ireland', pages: 418, formats: ['paper', 'ebook'], copies: 2, audio: true, rating: 4.2, cover: 'book-2.svg', added: '2026-08-20',
      description: 'Told through letters and diary entries, the story follows a group of friends who face Count Dracula as he moves from Transylvania to England.' },
    { id: 3, title: 'Frankenstein', author: 'Mary Shelley', genres: ['Classic', 'Horror', 'Sci-Fi'], year: 1818, country: 'United Kingdom', pages: 280, formats: ['ebook'], copies: 0, audio: false, rating: 4.1, cover: 'book-3.svg', added: '2026-08-25',
      description: 'A young scientist brings a living creature to life and then has to face the consequences of his ambition.' },
    { id: 4, title: 'The Adventures of Sherlock Holmes', author: 'Arthur Conan Doyle', genres: ['Detective', 'Classic'], year: 1892, country: 'United Kingdom', pages: 307, formats: ['paper', 'ebook'], copies: 4, audio: true, rating: 4.6, cover: 'book-4.svg', added: '2026-09-01',
      description: 'Twelve short stories in which the detective Sherlock Holmes and Dr. Watson solve puzzling cases in London and beyond.' },
    { id: 5, title: 'Great Expectations', author: 'Charles Dickens', genres: ['Classic', 'Drama'], year: 1861, country: 'United Kingdom', pages: 544, formats: ['paper'], copies: 0, audio: false, rating: 4.0, cover: 'book-5.svg', added: '2026-09-05',
      description: 'The orphan Pip receives a mysterious fortune and learns what ambition, loyalty and social class really cost.' },
    { id: 6, title: 'Crime and Punishment', author: 'Fyodor Dostoevsky', genres: ['Classic', 'Drama', 'Crime'], year: 1866, country: 'Russia', pages: 551, formats: ['paper', 'ebook'], copies: 2, audio: true, rating: 4.7, cover: 'book-6.svg', added: '2026-09-10',
      description: 'A poor student in St. Petersburg commits a crime and is tormented by guilt while an investigator slowly closes in.' },
    { id: 7, title: 'Anna Karenina', author: 'Leo Tolstoy', genres: ['Classic', 'Romance', 'Drama'], year: 1878, country: 'Russia', pages: 864, formats: ['paper', 'ebook'], copies: 1, audio: true, rating: 4.4, cover: 'book-7.svg', added: '2026-09-14',
      description: 'A married woman falls in love with Count Vronsky, while the landowner Levin looks for the meaning of life on his estate.' },
    { id: 8, title: 'The Picture of Dorian Gray', author: 'Oscar Wilde', genres: ['Classic', 'Horror', 'Drama'], year: 1891, country: 'Ireland', pages: 254, formats: ['ebook'], copies: 0, audio: true, rating: 4.3, cover: 'book-8.svg', added: '2026-09-18',
      description: 'A beautiful young man stays unchanged while his portrait absorbs the marks of every choice he makes.' },
    { id: 9, title: 'Jane Eyre', author: 'Charlotte Brontë', genres: ['Classic', 'Romance', 'Drama'], year: 1847, country: 'United Kingdom', pages: 500, formats: ['paper', 'ebook'], copies: 2, audio: false, rating: 4.4, cover: 'book-9.svg', added: '2026-09-22',
      description: 'An orphaned governess takes a job at Thornfield Hall and has to decide what independence and love mean to her.' },
    { id: 10, title: 'Treasure Island', author: 'Robert Louis Stevenson', genres: ['Classic', 'Adventure'], year: 1883, country: 'United Kingdom', pages: 292, formats: ['paper', 'ebook'], copies: 3, audio: true, rating: 4.3, cover: 'book-10.svg', added: '2026-10-02',
      description: 'Young Jim Hawkins joins a sea voyage to find buried pirate treasure and meets the cunning Long John Silver.' }
  ];

  // NOTE: demo accounts. Passwords are stored as plain text only because this is a front-end student project.
  var SEED_USERS = [
    { id: 1, firstName: 'Admin', lastName: 'Librarian', email: 'admin@library.kz', password: 'admin123', phone: '', dob: '', role: 'admin', created: '2026-09-01' },
    { id: 2, firstName: 'Demo', lastName: 'Reader', email: 'demo@library.kz', password: 'demo1234', phone: '+7 700 000 00 00', dob: '2004-05-17', role: 'user', created: '2026-09-15' }
  ];

  var SEED_BOOKINGS = [
    { id: 10234, userEmail: 'demo@library.kz', bookId: 1, bookTitle: 'Pride and Prejudice', format: 'paper', type: 'borrow', startDate: '2026-10-05', days: 14, returnDate: '2026-10-19', note: '', status: 'Borrowed', created: '2026-10-05' },
    { id: 10235, userEmail: 'demo@library.kz', bookId: 4, bookTitle: 'The Adventures of Sherlock Holmes', format: 'ebook', type: 'reserve', startDate: '2026-10-12', days: 14, returnDate: '2026-10-26', note: '', status: 'Pending', created: '2026-10-07' }
  ];

  Lib.STATUSES = ['Pending', 'Confirmed', 'Borrowed', 'Returned', 'Cancelled'];

  Lib.seed = function () {
    if (store.get(KEYS.seed) === SEED_VERSION && store.get(KEYS.books)) return;
    write(KEYS.books, SEED_BOOKS);
    write(KEYS.users, SEED_USERS);
    write(KEYS.bookings, SEED_BOOKINGS);
    store.set(KEYS.seed, SEED_VERSION);
  };

  /* ---------- tables ---------- */
  Lib.getUsers = function () { return read(KEYS.users, []); };
  Lib.saveUsers = function (list) { write(KEYS.users, list); };
  Lib.getBooks = function () { return read(KEYS.books, []); };
  Lib.saveBooks = function (list) { write(KEYS.books, list); };
  Lib.getBookings = function () { return read(KEYS.bookings, []); };
  Lib.saveBookings = function (list) { write(KEYS.bookings, list); };
  Lib.getBook = function (id) {
    id = Number(id);
    return Lib.getBooks().filter(function (b) { return b.id === id; })[0] || null;
  };
  Lib.nextId = function (list, start) {
    return list.reduce(function (max, item) { return Math.max(max, item.id); }, start || 0) + 1;
  };

  /* ---------- dates (all dates are stored as YYYY-MM-DD) ---------- */
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  Lib.toIso = function (d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); };
  Lib.parseIso = function (iso) {
    var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
    if (!m) return null;
    var d = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
    // reject things like 2026-02-31
    return d.getMonth() === Number(m[2]) - 1 && d.getDate() === Number(m[3]) ? d : null;
  };
  Lib.today = function () { return Lib.toIso(new Date()); };
  Lib.addDays = function (iso, n) {
    var d = Lib.parseIso(iso);
    d.setDate(d.getDate() + Number(n));
    return Lib.toIso(d);
  };
  Lib.fmtDate = function (iso) {
    var d = Lib.parseIso(iso);
    return d ? pad(d.getDate()) + '.' + pad(d.getMonth() + 1) + '.' + d.getFullYear() : '—';
  };

  /* ---------- book helpers ---------- */
  Lib.hasFormat = function (b, f) { return b.formats.indexOf(f) !== -1; };
  Lib.formatLabel = function (b) {
    return b.formats.map(function (f) { return f === 'ebook' ? 'E-book' : 'Paper'; }).join(' + ');
  };
  Lib.isAvailable = function (b) { return Lib.hasFormat(b, 'ebook') || (Lib.hasFormat(b, 'paper') && b.copies > 0); };
  Lib.availabilityParts = function (b) {
    var parts = [];
    if (Lib.hasFormat(b, 'ebook')) parts.push({ ok: true, text: 'E-book: available' });
    if (Lib.hasFormat(b, 'paper')) {
      parts.push(b.copies > 0
        ? { ok: true, text: 'Paper: ' + b.copies + (b.copies === 1 ? ' copy' : ' copies') + ' available' }
        : { ok: false, text: 'Paper: all copies borrowed' });
    }
    return parts;
  };
  Lib.ratingText = function (b) { return b.rating > 0 ? Number(b.rating).toFixed(2).replace(/0$/, '') : 'New'; };

  /* ---------- automatic accounting of paper copies ----------
     A paper booking that is Pending, Confirmed or Borrowed holds one copy (book.copies - 1).
     When it becomes Returned or Cancelled the copy is given back (book.copies + 1).
     booking.copyHeld remembers whether the booking currently holds a copy.
     The administrator can still edit "copies" manually in the Books section. */
  var HOLDING = ['Pending', 'Confirmed', 'Borrowed'];

  // called when a new booking is created; fills booking.copyHeld and updates the book
  Lib.holdCopyForNewBooking = function (booking) {
    booking.copyHeld = false;
    if (booking.format !== 'paper') return;
    var books = Lib.getBooks();
    var book = books.filter(function (b) { return b.id === booking.bookId; })[0];
    if (book && book.copies > 0) {          // a reservation with no free copies just waits in the queue
      book.copies -= 1;
      booking.copyHeld = true;
      Lib.saveBooks(books);
    }
  };

  // changes the status of a booking and updates the copies; returns { ok, message }
  Lib.setBookingStatus = function (id, status) {
    var bookings = Lib.getBookings();
    var booking = bookings.filter(function (b) { return b.id === id; })[0];
    if (!booking) return { ok: false, message: 'Booking not found.' };

    if (booking.format === 'paper') {
      var books = Lib.getBooks();
      var book = books.filter(function (b) { return b.id === booking.bookId; })[0];
      var holding = HOLDING.indexOf(status) !== -1;
      if (holding && !booking.copyHeld) {
        if (!book || book.copies < 1) {
          return { ok: false, message: 'No free paper copies of "' + booking.bookTitle + '". Increase the number of copies first.' };
        }
        book.copies -= 1; booking.copyHeld = true; Lib.saveBooks(books);
      } else if (!holding && booking.copyHeld) {
        if (book) { book.copies += 1; Lib.saveBooks(books); }
        booking.copyHeld = false;
      }
    }
    booking.status = status;
    Lib.saveBookings(bookings);
    return { ok: true };
  };

  // one-time step for data created before copies were counted automatically
  function migrateCopies() {
    if (store.get('lib_copy_accounting') === '1') return;
    var books = Lib.getBooks();
    var bookings = Lib.getBookings();
    bookings.forEach(function (bk) {
      if (bk.copyHeld !== undefined) return;
      bk.copyHeld = false;
      if (bk.format === 'paper' && HOLDING.indexOf(bk.status) !== -1) {
        var book = books.filter(function (b) { return b.id === bk.bookId; })[0];
        if (book && book.copies > 0) { book.copies -= 1; bk.copyHeld = true; }
      }
    });
    Lib.saveBooks(books);
    Lib.saveBookings(bookings);
    store.set('lib_copy_accounting', '1');
  }

  Lib.seed();
  migrateCopies();
})();
