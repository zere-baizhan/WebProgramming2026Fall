/* book.js — details page: expandable info block and AJAX feedbacks (load, add, delete) without reloading the page. */
(function () {
  'use strict';
  var Lib = window.Lib, V = Lib.v;
  var root = document.getElementById('book-root');
  var bookId = root.dataset.bookId;

  /* ---------- expandable "About book" block ---------- */
  var toggle = root.querySelector('.expand-toggle');
  var extra = document.getElementById('extra-info');
  toggle.addEventListener('click', function () {
    var open = toggle.getAttribute('aria-expanded') === 'true';
    toggle.setAttribute('aria-expanded', String(!open));
    toggle.setAttribute('aria-label', open ? 'Show more information' : 'Hide additional information');
    extra.hidden = open;
  });

  /* ---------- feedbacks ---------- */
  var box = document.getElementById('feedbacks');
  var loading = document.getElementById('fb-loading');
  var moreBtn = document.getElementById('more-fb');
  var form = document.getElementById('review-form');
  var all = [], shown = 0;

  function card(r) {
    var mine = r.mine || (window.OL && window.OL.isAdmin);
    return '<article class="feedback-card" data-id="' + r.id + '"><div class="feedback-head"><span class="ava" aria-hidden="true"></span>' + Lib.esc(r.author) + (r.mine ? ' <small>(you)</small>' : '') + '</div>' +
      '<div class="stars star" aria-label="' + r.rating + ' out of 5">' + '★★★★★'.slice(0, r.rating) + '<span style="opacity:.3">' + '★★★★★'.slice(r.rating) + '</span></div>' +
      '<p class="text">' + Lib.esc(r.comment) + '</p>' +
      '<div class="feedback-foot"><span>' + Lib.esc(r.date) + '</span><span>' +
      (mine ? '<button type="button" class="share" data-delete="' + r.id + '">Delete</button> ' : '') +
      '<button type="button" class="share" data-share="1">Share</button></span></div></article>';
  }

  function render() {
    if (!all.length) {
      box.innerHTML = '<p class="empty-note">No feedbacks yet. Be the first to share your opinion.</p>';
      moreBtn.hidden = true;
      return;
    }
    box.innerHTML = all.slice(0, shown).map(card).join('');
    moreBtn.hidden = shown >= all.length;
  }

  function updateSummary(s) {
    document.getElementById('rating-text').textContent = s.count > 0 ? Number(s.avg).toFixed(1) : 'New';
    document.getElementById('rating-count').textContent = s.count;
  }

  function load() {
    loading.hidden = false;
    Lib.getJson(Lib.root + 'api/reviews.php?book_id=' + encodeURIComponent(bookId)).then(function (data) {
      all = data.reviews; shown = Math.min(1, all.length);
      updateSummary(data.summary);
      render();
    }).catch(function (err) {
      box.innerHTML = '<p class="error-note" role="alert">Could not load the feedbacks: ' + Lib.esc(err.message) + ' <button class="btn btn-small" type="button" id="fb-retry">TRY AGAIN</button></p>';
    }).then(function () { loading.hidden = true; });
  }

  moreBtn.addEventListener('click', function () { shown = all.length; render(); });

  box.addEventListener('click', function (e) {
    if (e.target.id === 'fb-retry') { load(); return; }
    if (e.target.dataset.share) {
      var url = window.location.href;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(function () { Lib.toast('Link copied'); }, function () { Lib.toast('Could not copy the link', true); });
      } else Lib.toast('Could not copy the link', true);
    }
    if (e.target.dataset.delete) {
      var id = e.target.dataset.delete;
      Lib.confirm('Delete feedback?', 'Do you really want to delete this feedback?', 'DELETE').then(function (yes) {
        if (!yes) return;
        Lib.postJson(Lib.root + 'api/reviews.php', { action: 'delete', id: id }).then(function () {
          Lib.toast('Feedback deleted');
          load();
        }).catch(function (err) { Lib.toast(err.message, true); });
      });
    }
  });

  /* ---------- add / update a feedback (AJAX POST) ---------- */
  V.liveClear(form);
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    V.clearForm(form);
    var f = form.elements;
    var commentMsg = f.comment.value.trim() === '' ? 'Comment is required.' : f.comment.value.trim().length < 5 ? 'Comment must have at least 5 characters.' : '';
    var ok = V.apply([[f.rating, f.rating.value ? '' : 'Please choose a rating.'], [f.comment, commentMsg]]);
    if (!ok) return;

    var btn = form.querySelector('button[type="submit"]');
    btn.disabled = true; btn.textContent = 'SENDING…';
    Lib.postJson(Lib.root + 'api/reviews.php', { book_id: bookId, rating: f.rating.value, comment: f.comment.value.trim() }).then(function (res) {
      form.reset();
      V.formAlert(form, res.message, true);
      Lib.toast(res.message);
      updateSummary(res.summary);
      load();
    }).catch(function (err) {
      if (err.data && err.data.errors) {
        var el = { rating: f.rating, comment: f.comment };
        Object.keys(err.data.errors).forEach(function (k) { if (el[k]) V.setError(el[k], err.data.errors[k]); });
      }
      V.formAlert(form, err.message);
    }).then(function () { btn.disabled = false; btn.textContent = 'SEND FEEDBACK'; });
  });

  load();
})();
