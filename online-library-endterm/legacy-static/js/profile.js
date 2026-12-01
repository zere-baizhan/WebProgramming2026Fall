/* profile.js — personal account: user data, editing and booking history. */
(function () {
  'use strict';
  var Lib = window.Lib, V = Lib.v;

  var user = Lib.user;
  var infoBox = document.getElementById('profile-info');
  var editBtn = document.getElementById('edit-btn');
  var editForm = document.getElementById('edit-form');

  function badge(status) {
    return '<span class="badge badge-' + status.toLowerCase() + '">' + Lib.esc(status) + '</span>';
  }
  Lib.badge = badge;

  function renderInfo() {
    user = Lib.auth.current();
    Lib.user = user;
    document.getElementById('avatar').textContent = Lib.initials(user);
    document.querySelector('.user-name').textContent = user.firstName;
    infoBox.innerHTML =
      '<dt>Name:</dt><dd>' + Lib.esc(user.firstName + ' ' + user.lastName) + '</dd>' +
      '<dt>Email:</dt><dd>' + Lib.esc(user.email) + '</dd>' +
      '<dt>Phone:</dt><dd>' + (user.phone ? Lib.esc(user.phone) : '—') + '</dd>' +
      '<dt>Date of birth:</dt><dd>' + (user.dob ? Lib.fmtDate(user.dob) : '—') + '</dd>' +
      '<dt>Role:</dt><dd>' + (user.role === 'admin' ? 'Administrator' : 'Reader') + '</dd>';
  }

  function renderBookings() {
    var mine = Lib.getBookings().filter(function (b) { return b.userEmail === user.email; })
      .sort(function (a, b) { return b.id - a.id; });
    var box = document.getElementById('bookings-box');
    if (!mine.length) {
      box.innerHTML = '<p>You have no bookings yet. <a class="link" href="pages/catalog.html">Find a book</a>.</p>';
      return;
    }
    box.innerHTML = '<div class="table-wrap"><table><caption class="visually-hidden">Your bookings</caption>' +
      '<thead><tr><th scope="col">ID</th><th scope="col">Book</th><th scope="col">Format</th><th scope="col">Type</th>' +
      '<th scope="col">Date</th><th scope="col">Return by</th><th scope="col">Status</th></tr></thead><tbody>' +
      mine.map(function (b) {
        return '<tr><td>#' + b.id + '</td>' +
          '<td><a class="link" href="' + Lib.bookUrl(b.bookId) + '">' + Lib.esc(b.bookTitle) + '</a></td>' +
          '<td>' + (b.format === 'ebook' ? 'E-book' : 'Paper') + '</td>' +
          '<td>' + (b.type === 'borrow' ? 'Borrow' : 'Reserve') + '</td>' +
          '<td>' + Lib.fmtDate(b.startDate) + '</td><td>' + Lib.fmtDate(b.returnDate) + '</td>' +
          '<td>' + badge(b.status) + '</td></tr>';
      }).join('') + '</tbody></table></div>';
  }

  /* ---------- edit profile ---------- */
  V.liveClear(editForm);

  editBtn.addEventListener('click', function () {
    var open = editForm.hidden;
    editForm.hidden = !open;
    editBtn.setAttribute('aria-expanded', String(open));
    editBtn.textContent = open ? 'CANCEL EDITING' : 'EDIT PROFILE';
    if (open) {
      var f = editForm.elements;
      f.firstName.value = user.firstName; f.lastName.value = user.lastName; f.email.value = user.email;
      f.phone.value = user.phone; f.dob.value = user.dob;
      V.clearForm(editForm);
      f.firstName.focus();
    }
  });

  editForm.addEventListener('submit', function (e) {
    e.preventDefault();
    V.clearForm(editForm);
    var f = editForm.elements;
    var emailMsg = V.email(f.email.value);
    if (!emailMsg && Lib.auth.emailTaken(f.email.value, user.email)) emailMsg = 'Another account already uses this email.';
    var ok = V.apply([
      [f.firstName, V.name(f.firstName.value, 'First name')],
      [f.lastName, V.name(f.lastName.value, 'Last name')],
      [f.email, emailMsg],
      [f.phone, V.phone(f.phone.value)],
      [f.dob, V.birthDate(f.dob.value)]
    ]);
    if (!ok) return;

    var oldEmail = user.email, newEmail = f.email.value.trim().toLowerCase();
    var users = Lib.getUsers().map(function (u) {
      if (u.email !== oldEmail) return u;
      u.firstName = f.firstName.value.trim(); u.lastName = f.lastName.value.trim(); u.email = newEmail;
      u.phone = f.phone.value.trim(); u.dob = f.dob.value;
      return u;
    });
    Lib.saveUsers(users);
    if (newEmail !== oldEmail) {                       // keep history and session attached to the account
      Lib.saveBookings(Lib.getBookings().map(function (b) {
        if (b.userEmail === oldEmail) b.userEmail = newEmail;
        return b;
      }));
      Lib.store.set(Lib.KEYS.session, newEmail);
    }
    renderInfo(); renderBookings();
    editForm.hidden = true;
    editBtn.setAttribute('aria-expanded', 'false');
    editBtn.textContent = 'EDIT PROFILE';
    Lib.toast('Profile updated');
  });

  document.getElementById('profile-logout').addEventListener('click', Lib.auth.logout);

  renderInfo();
  renderBookings();
})();
