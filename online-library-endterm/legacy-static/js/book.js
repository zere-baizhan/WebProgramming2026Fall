/* book.js — details page of one book (page: pages/book.html?id=N). */
(function () {
  'use strict';
  var Lib = window.Lib;

  var root = document.getElementById('book-root');
  var id = new URLSearchParams(window.location.search).get('id');
  var book = Lib.getBook(id);

  if (!book) {
    document.title = 'Book not found — Online Library';
    root.innerHTML = '<div class="container"><div class="empty-state" style="margin:40px 0"><h1>Book not found</h1>' +
      '<p>This book does not exist or was removed from the catalog.</p>' +
      '<a class="btn btn-primary" href="catalog.html">BACK TO CATALOG</a></div></div>';
    return;
  }
  document.title = book.title + ' — Online Library';

  var mainGenre = book.genres[0] || '';
  var parts = Lib.availabilityParts(book);
  var canBorrow = Lib.isAvailable(book);

  // sample feedback (placeholder content; the project has no review form)
  var feedbacks = [
    { nick: 'Nickname_01', stars: 4, date: '2026-09-28', text: 'Easy to find in the catalog and quick to reserve. I picked the book up on the day I chose.' },
    { nick: 'BookLover', stars: 5, date: '2026-09-17', text: 'Great edition. The loan period of two weeks was enough for me to finish it.' },
    { nick: 'NightReader', stars: 3, date: '2026-09-02', text: 'Good story, but the paper copy had to be reserved a few days in advance.' }
  ];

  var similar = Lib.getBooks().filter(function (b) {
    return b.id !== book.id && b.genres.some(function (g) { return book.genres.indexOf(g) !== -1; });
  }).slice(0, 6);

  function stars(n) { return '★★★★★'.slice(0, n) + '<span style="opacity:.3">' + '★★★★★'.slice(n) + '</span>'; }

  var actions = canBorrow
    ? '<div class="book-actions"><a class="btn btn-primary" href="booking.html?id=' + book.id + '&type=borrow">BORROW NOW</a>' +
      '<a class="btn" href="booking.html?id=' + book.id + '&type=reserve">RESERVE FOR LATER</a></div>'
    : '<div class="book-actions single"><a class="btn btn-primary" href="booking.html?id=' + book.id + '&type=reserve">RESERVE</a></div>';

  root.innerHTML =
    '<div class="book-hero" style="--cover:url(\'' + Lib.coverUrl(book) + '\')"><img src="' + Lib.coverUrl(book) + '" alt="Cover of ' + Lib.esc(book.title) + '"></div>' +
    '<div class="container">' +
      '<div class="book-main">' +
        '<p class="format-line">' + Lib.formatLabel(book) + ' | <span class="star">★</span> ' + Lib.ratingText(book) + '</p>' +
        '<h1>' + Lib.esc(book.title) + '</h1>' +
        '<p class="by-author">' + Lib.esc(book.author) + '</p>' +
        '<div class="availability">' + parts.map(function (p) {
          return '<span class="tag ' + (p.ok ? 'tag-ok' : 'tag-warn') + '">' + (p.ok ? '✓ ' : '✕ ') + Lib.esc(p.text) + '</span>';
        }).join('') + '</div>' +
      '</div>' +
      actions +

      '<section class="about-book" aria-labelledby="about-h"><h2 id="about-h">About book</h2>' +
        '<p>' + Lib.esc(book.description) + '</p>' +
        '<div class="expand-box"><div class="extra-info" id="extra-info" hidden>' +
          '<p>Some additional info:</p><dl>' +
          '<dt>Date:</dt><dd>' + book.year + '</dd>' +
          '<dt>Country:</dt><dd>' + Lib.esc(book.country) + '</dd>' +
          '<dt>Pages:</dt><dd>' + book.pages + '</dd>' +
          '<dt>Audiobook:</dt><dd>' + (book.audio ? 'Yes' : 'No') + '</dd></dl></div>' +
          '<button class="expand-toggle" type="button" aria-expanded="false" aria-controls="extra-info" aria-label="Show more information"><span></span></button>' +
        '</div>' +
      '</section>' +

      '<section style="margin-top:28px" aria-labelledby="genres-h"><h2 id="genres-h" style="font-size:1.6rem">Genres</h2>' +
        '<ul class="chips">' + book.genres.map(function (g) {
          return '<li><a class="chip" href="catalog.html?genre=' + encodeURIComponent(g) + '">' + Lib.esc(g) + '</a></li>';
        }).join('') + '</ul></section>' +
      '<hr class="divider">' +

      (similar.length ? '<section aria-labelledby="similar-h"><h2 id="similar-h" style="font-size:1.6rem">Similar Books</h2>' +
        '<div class="scroll-row">' + similar.map(Lib.bookCard).join('') + '</div></section>' : '') +

      '<section style="margin:28px 0 56px" aria-labelledby="fb-h"><h2 id="fb-h" style="font-size:1.6rem">Feedbacks of the Book</h2>' +
        '<div id="feedbacks"></div>' +
        '<button class="btn btn-block" type="button" id="more-fb">More Feedbacks</button></section>' +
    '</div>';

  /* crumbs */
  document.getElementById('crumb-genre').innerHTML = '<a href="catalog.html?genre=' + encodeURIComponent(mainGenre) + '">' + Lib.esc(mainGenre || 'Genre') + '</a>';
  document.getElementById('crumb-author').innerHTML = '<a href="catalog.html?q=' + encodeURIComponent(book.author) + '">' + Lib.esc(book.author) + '</a>';
  document.getElementById('crumb-book').textContent = book.title;

  /* expandable "About book" block */
  var toggle = root.querySelector('.expand-toggle');
  var extra = document.getElementById('extra-info');
  toggle.addEventListener('click', function () {
    var open = toggle.getAttribute('aria-expanded') === 'true';
    toggle.setAttribute('aria-expanded', String(!open));
    toggle.setAttribute('aria-label', open ? 'Show more information' : 'Hide additional information');
    extra.hidden = open;
  });

  /* feedbacks: first one, the rest after the button */
  var fbBox = document.getElementById('feedbacks');
  var shown = 0;
  function showMore(count) {
    feedbacks.slice(shown, shown + count).forEach(function (f) {
      var el = document.createElement('article');
      el.className = 'feedback-card';
      el.innerHTML = '<div class="feedback-head"><span class="ava" aria-hidden="true"></span>' + Lib.esc(f.nick) + '</div>' +
        '<div class="stars star" aria-label="' + f.stars + ' out of 5">' + stars(f.stars) + '</div>' +
        '<p class="text">' + Lib.esc(f.text) + '</p>' +
        '<div class="feedback-foot"><span>' + Lib.fmtDate(f.date) + '</span><button type="button" class="share">Share</button></div>';
      fbBox.appendChild(el);
    });
    shown = Math.min(feedbacks.length, shown + count);
    if (shown >= feedbacks.length) document.getElementById('more-fb').hidden = true;
  }
  showMore(1);
  document.getElementById('more-fb').addEventListener('click', function () { showMore(feedbacks.length); });
  fbBox.addEventListener('click', function (e) {
    if (!e.target.classList.contains('share')) return;
    var url = window.location.href;
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(url).then(function () { Lib.toast('Link copied'); }, function () { Lib.toast('Could not copy the link'); });
    } else {
      Lib.toast('Could not copy the link');
    }
  });
})();
