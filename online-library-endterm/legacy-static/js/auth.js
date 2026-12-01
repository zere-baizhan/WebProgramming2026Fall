/* auth.js — registration, login, logout and page protection. */
(function () {
  'use strict';
  var Lib = window.Lib;

  var norm = function (email) { return String(email || '').trim().toLowerCase(); };

  Lib.auth = {
    current: function () {
      var email = Lib.store.get(Lib.KEYS.session);
      if (!email) return null;
      return Lib.getUsers().filter(function (u) { return u.email === email; })[0] || null;
    },

    /* returns { ok:true } or { ok:false, field:'email'|'password', message } */
    login: function (email, password) {
      var user = Lib.getUsers().filter(function (u) { return u.email === norm(email); })[0];
      if (!user) return { ok: false, field: 'email', message: 'No account with this email was found. Please register first.' };
      if (user.password !== password) return { ok: false, field: 'password', message: 'Incorrect password. Please try again.' };
      Lib.store.set(Lib.KEYS.session, user.email);
      return { ok: true, user: user };
    },

    emailTaken: function (email, exceptEmail) {
      return Lib.getUsers().some(function (u) { return u.email === norm(email) && u.email !== exceptEmail; });
    },

    register: function (data) {
      var users = Lib.getUsers();
      var user = {
        id: Lib.nextId(users),
        firstName: data.firstName.trim(),
        lastName: data.lastName.trim(),
        email: norm(data.email),
        password: data.password,
        phone: (data.phone || '').trim(),
        dob: data.dob || '',
        role: 'user',
        created: Lib.today()
      };
      users.push(user);
      Lib.saveUsers(users);
      Lib.store.set(Lib.KEYS.session, user.email);
      return user;
    },

    logout: function () {
      Lib.store.remove(Lib.KEYS.session);
      window.location.href = Lib.root + 'login.html';
    },

    /* mode: 'user' (must be logged in), 'admin' (must be admin), 'guest' (must be logged out) */
    guard: function (mode) {
      var user = Lib.auth.current();
      if (mode === 'guest') {
        if (user) { window.location.replace(Lib.root + 'index.html'); return false; }
        return true;
      }
      if (!user) { window.location.replace(Lib.root + 'login.html'); return false; }
      if (mode === 'admin' && user.role !== 'admin') { window.location.replace(Lib.root + 'index.html'); return false; }
      return true;
    }
  };
})();
