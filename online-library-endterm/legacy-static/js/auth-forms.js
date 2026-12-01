/* auth-forms.js — handlers for the login, registration and "forgot password" forms. */
(function () {
  'use strict';
  var Lib = window.Lib, V = Lib.v;

  /* ---------- Login ---------- */
  var loginForm = document.getElementById('login-form');
  if (loginForm) {
    V.liveClear(loginForm);
    loginForm.addEventListener('submit', function (e) {
      e.preventDefault();
      V.clearForm(loginForm);
      var email = loginForm.elements.email, password = loginForm.elements.password;

      // 1) empty / malformed input
      var emailMsg = V.email(email.value);
      var passMsg = password.value ? '' : 'Password is required.';
      if (!email.value.trim() && !password.value) {
        V.formAlert(loginForm, 'Please fill in the form before logging in.');
      }
      if (!V.apply([[email, emailMsg], [password, passMsg]])) return;

      // 2) wrong email / wrong password
      var result = Lib.auth.login(email.value, password.value);
      if (!result.ok) {
        V.setError(loginForm.elements[result.field], result.message);
        loginForm.elements[result.field].focus();
        return;
      }
      window.location.href = Lib.root + 'index.html';
    });
  }

  /* ---------- Registration ---------- */
  var regForm = document.getElementById('register-form');
  if (regForm) {
    V.liveClear(regForm);
    regForm.addEventListener('submit', function (e) {
      e.preventDefault();
      V.clearForm(regForm);
      var f = regForm.elements;

      var emailMsg = V.email(f.email.value);
      if (!emailMsg && Lib.auth.emailTaken(f.email.value)) emailMsg = 'An account with this email already exists.';

      var allEmpty = ['firstName', 'lastName', 'email', 'password', 'confirm'].every(function (n) { return !f[n].value.trim(); });
      if (allEmpty) V.formAlert(regForm, 'The form is empty. Please fill in the required fields.');

      var ok = V.apply([
        [f.firstName, V.name(f.firstName.value, 'First name')],
        [f.lastName, V.name(f.lastName.value, 'Last name')],
        [f.email, emailMsg],
        [f.password, V.password(f.password.value)],
        [f.confirm, V.confirm(f.confirm.value, f.password.value)],
        [f.phone, V.phone(f.phone.value)],
        [f.dob, V.birthDate(f.dob.value)]
      ]);
      if (!ok) return;

      Lib.auth.register({
        firstName: f.firstName.value, lastName: f.lastName.value, email: f.email.value,
        password: f.password.value, phone: f.phone.value, dob: f.dob.value
      });
      window.location.href = Lib.root + 'index.html';
    });
  }

  /* ---------- Forgot password (demo: no email is really sent) ---------- */
  var forgotForm = document.getElementById('forgot-form');
  if (forgotForm) {
    V.liveClear(forgotForm);
    forgotForm.addEventListener('submit', function (e) {
      e.preventDefault();
      V.clearForm(forgotForm);
      var email = forgotForm.elements.email;
      if (!V.apply([[email, V.email(email.value)]])) return;
      V.formAlert(forgotForm, 'If an account exists for ' + email.value.trim() + ', password reset instructions have been sent (demo — no email is actually sent).', true);
    });
  }
})();
