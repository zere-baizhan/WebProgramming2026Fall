/* admin.js — admin panel: status change by AJAX, delete confirmation, dashboard refresh, book form validation. */
(function () {
  'use strict';
  var Lib = window.Lib, V = Lib.v;

  /* ---------- bookings: change status without reloading ---------- */
  var body = document.getElementById('bookings-body');
  if (body) {
    body.addEventListener('change', function (e) {
      var sel = e.target.closest('select[data-booking]');
      if (!sel) return;
      var id = sel.dataset.booking, previous = sel.dataset.current;
      sel.disabled = true;
      Lib.postJson(Lib.root + 'api/booking_status.php', { id: id, status: sel.value }).then(function (res) {
        sel.dataset.current = res.status;
        var badge = sel.closest('td').querySelector('.status-badge');
        badge.innerHTML = '<span class="badge badge-' + Lib.esc(res.status.toLowerCase()) + '">' + Lib.esc(res.status) + '</span>';
        Lib.toast(res.message);
      }).catch(function (err) {
        sel.value = previous;                         // restore the old value when the server refuses
        Lib.toast(err.message, true);
      }).then(function () { sel.disabled = false; });
    });
  }

  /* ---------- books: delete with confirmation ---------- */
  document.addEventListener('submit', function (e) {
    var form = e.target.closest('.delete-form');
    if (!form) return;
    e.preventDefault();
    Lib.confirm('Delete book?', 'Are you sure you want to delete “' + form.dataset.title + '”? This cannot be undone.', 'DELETE').then(function (yes) {
      if (yes) form.submit();
    });
  });

  /* ---------- dashboard: refresh numbers and the chart (AJAX) ---------- */
  var statsBox = document.getElementById('stats');
  if (statsBox) {
    var chart = document.getElementById('month-chart');
    var loading = document.getElementById('stats-loading');
    var updated = document.getElementById('stats-updated');
    var btn = document.getElementById('refresh-stats');

    function drawChart(rows) {
      if (!rows.length) { chart.innerHTML = '<p class="empty-note">No bookings in the last 6 months.</p>'; return; }
      var max = Math.max.apply(null, rows.map(function (r) { return r.total; }));
      chart.innerHTML = rows.map(function (r) {
        var h = Math.max(6, Math.round(r.total / max * 100));
        return '<div class="bar-col"><span class="bar-val">' + r.total + '</span><div class="bar" style="height:' + h + '%" title="' + r.borrows + ' borrow / ' + r.reserves + ' reserve"></div><span class="bar-label">' + Lib.esc(r.month) + '</span></div>';
      }).join('');
    }

    function refresh() {
      loading.hidden = false; btn.disabled = true;
      Lib.getJson(Lib.root + 'api/stats.php').then(function (res) {
        Object.keys(res.stats).forEach(function (k) {
          var el = statsBox.querySelector('[data-stat="' + k + '"]');
          if (el) el.textContent = k === 'avg_rating' ? Number(res.stats[k]).toFixed(2) : res.stats[k];
        });
        drawChart(res.by_month);
        updated.textContent = 'Last update: ' + res.updated;
      }).catch(function (err) {
        updated.textContent = 'Could not update: ' + err.message;
      }).then(function () { loading.hidden = true; btn.disabled = false; });
    }
    btn.addEventListener('click', refresh);
    refresh();
  }

  /* ---------- add / edit book form: client-side validation ---------- */
  var form = document.getElementById('book-form');
  if (form) {
    V.liveClear(form);
    var f = form.elements;
    form.addEventListener('submit', function (e) {
      V.clearForm(form);
      var year = new Date().getFullYear();
      var genres = f.genres.value.split(',').map(function (g) { return g.trim(); }).filter(Boolean);
      var descMsg = V.required(f.description.value, 'Description');
      if (!descMsg && f.description.value.trim().length < 20) descMsg = 'Description must have at least 20 characters.';
      var ok = V.apply([
        [f.title, V.required(f.title.value, 'Title')],
        [f.author, V.required(f.author.value, 'Author')],
        [f.genres, genres.length ? '' : 'Enter at least one genre (separate several with commas).'],
        [f.year, V.integer(f.year.value, 'Year', 1000, year)],
        [f.country, V.required(f.country.value, 'Country')],
        [f.pages, V.integer(f.pages.value, 'Pages', 1, 5000)],
        [f.copies, V.integer(f.copies.value, 'Copies', 0, 999)],
        [f.paper, !f.paper.checked && !f.ebook.checked ? 'Choose at least one format.' : ''],
        [f.description, descMsg]
      ]);
      if (!ok) e.preventDefault();
    });
  }
})();
