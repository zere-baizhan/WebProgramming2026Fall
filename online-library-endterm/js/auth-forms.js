/* auth-forms.js — client-side validation of login / registration / forgot-password forms.
   When everything is valid the form is sent to PHP, which validates again on the server. */
(function () {
  'use strict';
  var Lib = window.Lib, V = Lib.v;

  /* ---------- Login ---------- */
  var loginForm = document.getElementById('login-form');
  if (loginForm) {
    V.liveClear(loginForm);
    loginForm.addEventListener('submit', function (e) {
      V.clearForm(loginForm);
      var email = loginForm.elements.email, password = loginForm.elements.password;
      if (!email.value.trim() && !password.value) V.formAlert(loginForm, 'Please fill in the form before logging in.');
      var ok = V.apply([[email, V.email(email.value)], [password, password.value ? '' : 'Password is required.']]);
      if (!ok) e.preventDefault();
    });
  }

  /* ---------- Registration ---------- */
  var regForm = document.getElementById('register-form');
  if (regForm) {
    V.liveClear(regForm);
    var f = regForm.elements, timer;
    V.bindPasswordRules(f.password, document.getElementById('password-rules'));

    // live check of the email (AJAX request to api/check_email.php)
    f.email.addEventListener('input', function () {
      clearTimeout(timer);
      if (V.email(f.email.value)) return;
      timer = setTimeout(function () {
        Lib.getJson(Lib.root + 'api/check_email.php?email=' + encodeURIComponent(f.email.value.trim()))
          .then(function (res) { if (res.valid && !res.available) V.setError(f.email, res.message); })
          .catch(function () { /* the server will check again on submit */ });
      }, 400);
    });

    regForm.addEventListener('submit', function (e) {
      V.clearForm(regForm);
      var allEmpty = ['firstName', 'lastName', 'email', 'password', 'confirm'].every(function (n) { return !f[n].value.trim(); });
      if (allEmpty) V.formAlert(regForm, 'The form is empty. Please fill in the required fields.');
      var ok = V.apply([
        [f.firstName, V.name(f.firstName.value, 'First name')],
        [f.lastName, V.name(f.lastName.value, 'Last name')],
        [f.email, V.email(f.email.value)],
        [f.password, V.password(f.password.value)],
        [f.confirm, V.confirm(f.confirm.value, f.password.value)],
        [f.phone, V.phone(f.phone.value)],
        [f.dob, V.birthDate(f.dob.value)]
      ]);
      if (!ok) e.preventDefault();
    });
  }

  /* ---------- Forgot password ---------- */
  var forgotForm = document.getElementById('forgot-form');
  if (forgotForm) {
    V.liveClear(forgotForm);
    forgotForm.addEventListener('submit', function (e) {
      V.clearForm(forgotForm);
      var email = forgotForm.elements.email;
      if (!V.apply([[email, V.email(email.value)]])) e.preventDefault();
    });
  }
})();
