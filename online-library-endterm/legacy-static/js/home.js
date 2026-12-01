/* home.js — dynamic blocks of the home page. */
(function () {
  'use strict';
  var Lib = window.Lib;
  var books = Lib.getBooks();

  var user = Lib.user;
  var greet = document.getElementById('greeting');
  if (greet && user) greet.textContent = 'Welcome back, ' + user.firstName + '!';

  // search box -> catalog
  var form = document.getElementById('home-search');
  if (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var q = form.elements.q.value.trim();
      window.location.href = Lib.root + 'pages/catalog.html' + (q ? '?q=' + encodeURIComponent(q) : '');
    });
  }

  // popular books: top 5 by rating
  var popular = books.slice().sort(function (a, b) { return b.rating - a.rating; }).slice(0, 5);
  document.getElementById('popular').innerHTML = popular.map(Lib.bookCard).join('');

  // newest book
  var newest = books.slice().sort(function (a, b) { return a.added < b.added ? 1 : -1; })[0];
  var box = document.getElementById('new-release');
  if (newest && box) {
    box.innerHTML = '<a href="' + Lib.bookUrl(newest.id) + '"><img src="' + Lib.coverUrl(newest) + '" alt="Cover of ' + Lib.esc(newest.title) + '"></a>' +
      '<div><h3>' + Lib.esc(newest.title) + '</h3><p class="by">by ' + Lib.esc(newest.author) + '</p>' +
      '<p>' + Lib.esc(newest.description) + '</p>' +
      '<p><a class="btn" href="' + Lib.bookUrl(newest.id) + '">VIEW DETAILS</a></p></div>';
    document.getElementById('new-more').href = Lib.bookUrl(newest.id);
  }

  // authors of the top-rated books
  var seen = {}, authors = [];
  popular.concat(books).forEach(function (b) {
    if (!seen[b.author] && authors.length < 5) { seen[b.author] = true; authors.push(b.author); }
  });
  var authorsBox = document.getElementById('authors');
  authorsBox.innerHTML = authors.map(function (name) {
    var ini = name.split(' ').map(function (w) { return w.charAt(0); }).slice(0, 2).join('');
    var photo = Lib.root + 'images/autors/' + encodeURIComponent(name) + '.jpg';
    return '<li class="author"><a href="' + Lib.root + 'pages/catalog.html?q=' + encodeURIComponent(name) + '">' +
      '<div class="avatar" data-initials="' + Lib.esc(ini) + '" aria-hidden="true"><img src="' + photo + '" alt=""></div>' +
      '<span class="name">' + Lib.esc(name) + '</span></a></li>';
  }).join('');

  // if a photo file is missing, show the initials instead
  Array.prototype.forEach.call(authorsBox.querySelectorAll('.avatar img'), function (img) {
    img.addEventListener('error', function () { img.parentNode.textContent = img.parentNode.dataset.initials; });
  });
})();
