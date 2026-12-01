/* profile.js — edit profile / change password forms and cancelling a booking without reloading the page. */
(function () {
  'use strict';
  var Lib = window.Lib, V = Lib.v;

  function bind(buttonId, formId, openLabel, closeLabel, other) {
    var btn = document.getElementById(buttonId), form = document.getElementById(formId);
    V.liveClear(form);
    btn.addEventListener('click', function () {
      var open = form.hidden;
      if (open && other) { other.form.hidden = true; other.btn.setAttribute('aria-expanded', 'false'); other.btn.textContent = other.label; }
      form.hidden = !open;
      btn.setAttribute('aria-expanded', String(open));
      btn.textContent = open ? closeLabel : openLabel;
      if (open) { V.clearForm(form); var first = form.querySelector('input:not([type=hidden])'); if (first) first.focus(); }
    });
    return { btn: btn, form: form, label: openLabel };
  }
  var editBtn = document.getElementById('edit-btn'), passBtn = document.getElementById('pass-btn');
  var editForm = document.getElementById('edit-form'), passForm = document.getElementById('password-form');
  var a = bind('edit-btn', 'edit-form', 'EDIT PROFILE', 'CANCEL EDITING', { btn: passBtn, form: passForm, label: 'CHANGE PASSWORD' });
  bind('pass-btn', 'password-form', 'CHANGE PASSWORD', 'CANCEL', { btn: editBtn, form: editForm, label: 'EDIT PROFILE' });

  editForm.addEventListener('submit', function (e) {
    V.clearForm(editForm);
    var f = editForm.elements;
    var ok = V.apply([
      [f.firstName, V.name(f.firstName.value, 'First name')],
      [f.lastName, V.name(f.lastName.value, 'Last name')],
      [f.email, V.email(f.email.value)],
      [f.phone, V.phone(f.phone.value)],
      [f.dob, V.birthDate(f.dob.value)]
    ]);
    if (!ok) e.preventDefault();
  });

  V.bindPasswordRules(passForm.elements.new, document.getElementById('new-password-rules'));
  passForm.addEventListener('submit', function (e) {
    V.clearForm(passForm);
    var f = passForm.elements;
    var ok = V.apply([
      [f.current, f.current.value ? '' : 'Current password is required.'],
      [f.new, V.password(f.new.value)],
      [f.confirm, V.confirm(f.confirm.value, f.new.value)]
    ]);
    if (!ok) e.preventDefault();
  });

  /* ---------- cancel a booking: confirmation dialog + AJAX, the table row is updated in place ---------- */
  document.addEventListener('submit', function (e) {
    var form = e.target.closest('.cancel-form');
    if (!form) return;
    e.preventDefault();
    var id = form.elements.id.value, btn = form.querySelector('button');
    Lib.confirm('Cancel booking?', 'Cancel booking #' + id + ' for “' + form.dataset.title + '”?', 'YES, CANCEL').then(function (yes) {
      if (!yes) return;
      btn.disabled = true;
      Lib.postJson(Lib.root + 'api/booking_cancel.php', { id: id }).then(function (res) {
        var row = document.getElementById('booking-' + id);
        row.querySelector('.status-cell').innerHTML = '<span class="badge badge-cancelled">Cancelled</span>';
        row.querySelector('.action-cell').textContent = '—';
        Lib.toast(res.message);
      }).catch(function (err) {
        btn.disabled = false;
        Lib.toast(err.message, true);
      });
    });
  });
})();
