/* validation.js — reusable form validation helpers.
   Every field sits in a ".field" wrapper that contains an ".error" paragraph. */
(function () {
  'use strict';
  var Lib = window.Lib;

  var V = Lib.v = {};

  /* ---------- checks: each returns an error message or '' ---------- */
  V.required = function (value, label) {
    return String(value || '').trim() === '' ? label + ' is required.' : '';
  };
  V.name = function (value, label) {
    var v = String(value || '').trim();
    if (v === '') return label + ' is required.';
    if (v.length < 2) return label + ' must have at least 2 characters.';
    if (v.length > 50) return label + ' must have 50 characters or fewer.';
    if (!/^[\p{L}'’\- ]+$/u.test(v)) return label + ' can contain only letters.';   // any alphabet, same rule as PHP
    return '';
  };
  V.email = function (value) {
    var v = String(value || '').trim();
    if (v === '') return 'Email is required.';
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) return 'Please enter a valid email (for example student@email.com).';
    return '';
  };
  /* Password policy (the same rules as v_password() in PHP). */
  V.passwordRules = [
    { key: 'length',  text: 'At least 8 characters',            test: function (v) { return Array.from(v).length >= 8; } },
    { key: 'upper',   text: 'One uppercase letter (A–Z)',        test: function (v) { return /\p{Lu}/u.test(v); } },
    { key: 'lower',   text: 'One lowercase letter (a–z)',        test: function (v) { return /\p{Ll}/u.test(v); } },
    { key: 'digit',   text: 'One digit (0–9)',                   test: function (v) { return /\d/.test(v); } },
    { key: 'special', text: 'One special symbol (! @ # $ % …)',  test: function (v) { return /[^\p{L}\p{N}\s]/u.test(v); } },
    { key: 'space',   text: 'No spaces',                         test: function (v) { return v !== '' && !/\s/.test(v); } }
  ];
  V.password = function (value) {
    if (!value) return 'Password is required.';
    var len = Array.from(value).length;
    if (len < 8) return 'Password is too short — use at least 8 characters.';
    if (new TextEncoder().encode(value).length > 72) return 'Password is too long (maximum 72 bytes: about 72 Latin or 36 Cyrillic characters).';
    if (/\s/.test(value)) return 'Password must not contain spaces.';
    var names = { upper: 'an uppercase letter', lower: 'a lowercase letter', digit: 'a digit', special: 'a special symbol (e.g. ! @ # $ %)' };
    var missing = V.passwordRules.filter(function (r) { return names[r.key] && !r.test(value); }).map(function (r) { return names[r.key]; });
    return missing.length ? 'Password must contain ' + missing.join(', ') + '.' : '';
  };
  /* Live checklist: every rule in the <ul> gets ticked while the user types. */
  V.bindPasswordRules = function (input, list) {
    if (!input || !list) return;
    list.innerHTML = V.passwordRules.map(function (r) { return '<li data-rule="' + r.key + '">' + r.text + '</li>'; }).join('');
    function update() {
      V.passwordRules.forEach(function (r) {
        var li = list.querySelector('[data-rule="' + r.key + '"]');
        var ok = r.test(input.value);
        li.classList.toggle('ok', ok);
        li.setAttribute('aria-label', r.text + (ok ? ' — done' : ' — missing'));
      });
    }
    input.addEventListener('input', update);
    update();
  };
  V.confirm = function (value, original) {
    if (!value) return 'Please confirm your password.';
    if (value !== original) return 'Passwords do not match.';
    return '';
  };
  V.phone = function (value) {            // optional field
    var v = String(value || '').trim();
    if (v === '') return '';
    var digits = v.replace(/\D/g, '');
    if (v.length > 25) return 'Phone number is too long (25 characters maximum).';
    if (!/^\+?[0-9\s\-()]+$/.test(v) || digits.length < 10 || digits.length > 15) return 'Please enter a valid phone number (10–15 digits).';
    return '';
  };
  V.birthDate = function (value) {        // optional field
    if (!value) return '';
    var d = Lib.parseIso(value);
    if (!d) return 'Please enter a valid date.';
    if (value > Lib.today()) return 'Date of birth cannot be in the future.';
    if (d.getFullYear() < 1900) return 'Please enter a valid date of birth.';
    return '';
  };
  V.integer = function (value, label, min, max) {
    if (String(value).trim() === '') return label + ' is required.';
    var n = Number(value);
    if (!Number.isInteger(n)) return label + ' must be a whole number.';
    if (n < min || n > max) return label + ' must be between ' + min + ' and ' + max + '.';
    return '';
  };

  /* ---------- showing errors ---------- */
  function wrapper(input) { return input.closest('.field'); }

  V.setError = function (input, message) {
    var box = wrapper(input);
    if (!box) return;
    var err = box.querySelector('.error');
    if (message) {
      box.classList.add('has-error');
      input.setAttribute('aria-invalid', 'true');
      if (err) err.textContent = message;
    } else {
      box.classList.remove('has-error');
      input.removeAttribute('aria-invalid');
      if (err) err.textContent = '';
    }
  };

  V.clearForm = function (form) {
    Array.prototype.forEach.call(form.querySelectorAll('input, select, textarea'), function (el) { V.setError(el, ''); });
    var alertBox = form.querySelector('.form-alert');
    if (alertBox) { alertBox.textContent = ''; alertBox.className = 'form-alert'; }
  };

  V.formAlert = function (form, message, ok) {
    var box = form.querySelector('.form-alert');
    if (!box) return;
    box.textContent = message;
    box.className = 'form-alert ' + (message ? (ok ? 'ok-box' : 'error-box') : '');
  };

  /* Runs a list of [input, message] pairs, shows all errors, focuses the first one.
     Returns true when everything is valid. */
  V.apply = function (checks) {
    var firstBad = null;
    checks.forEach(function (c) {
      V.setError(c[0], c[1]);
      if (c[1] && !firstBad) firstBad = c[0];
    });
    if (firstBad) firstBad.focus();
    return !firstBad;
  };

  /* Removes the error as soon as the user edits the field again. */
  V.liveClear = function (form) {
    form.addEventListener('input', function (e) {
      if (e.target.matches('input, select, textarea')) V.setError(e.target, '');
    });
    form.addEventListener('change', function (e) {
      if (e.target.matches('select, input[type="checkbox"]')) V.setError(e.target, '');
    });
  };
})();
