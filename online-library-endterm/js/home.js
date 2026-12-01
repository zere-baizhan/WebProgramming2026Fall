/* home.js — if an author photo file is missing, show the initials instead. */
(function () {
  'use strict';
  Array.prototype.forEach.call(document.querySelectorAll('#authors .avatar img'), function (img) {
    function fallback() { img.parentNode.textContent = img.parentNode.dataset.initials; }
    img.addEventListener('error', fallback);
    if (img.complete && img.naturalWidth === 0) fallback();
  });
})();
