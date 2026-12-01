<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
$user = require_login('../');

$idRaw = input('id', 'GET');
$book = preg_match('/^\d+$/', $idRaw) ? get_book((int)$idRaw) : null;

if (!$book) {
    http_response_code(404);
    page_header('Book not found — Online Library', '../');
    echo '<main id="main"><div class="container"><div class="empty-state" style="margin:40px 0"><h1>Book not found</h1>'
       . '<p>This book does not exist or was removed from the catalog.</p>'
       . '<a class="btn btn-primary" href="catalog.php">BACK TO CATALOG</a></div></div></main>';
    page_footer('../');
    exit;
}

$genres = book_genre_names((int)$book['id']);
$similar = similar_books((int)$book['id']);
$canBorrow = book_is_available($book);
$bid = (int)$book['id'];

page_header($book['title'] . ' — Online Library', '../', ['description' => mb_substr($book['description'], 0, 150)]);
?>
<main id="main">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb"><ol>
      <li><a href="../index.php">Home</a></li>
<?php if ($genres): ?><li><a href="catalog.php?genre=<?= e(rawurlencode($genres[0])) ?>"><?= e($genres[0]) ?></a></li><?php endif; ?>
      <li><a href="catalog.php?q=<?= e(rawurlencode($book['author'])) ?>"><?= e($book['author']) ?></a></li>
      <li aria-current="page"><?= e($book['title']) ?></li>
    </ol></nav>
  </div>
  <div id="book-root" data-book-id="<?= $bid ?>">
    <div class="book-hero" style="--cover:url('<?= e(cover_url($book, '../')) ?>')"><img src="<?= e(cover_url($book, '../')) ?>" alt="Cover of <?= e($book['title']) ?>"></div>
    <div class="container">
      <div class="book-main">
        <p class="format-line"><?= e(book_format_label($book)) ?> | <span class="star">★</span> <span id="rating-text"><?= e(rating_text($book['rating'], $book['reviews_count'])) ?></span> <small>(<span id="rating-count"><?= (int)$book['reviews_count'] ?></span> reviews)</small></p>
        <h1><?= e($book['title']) ?></h1>
        <p class="by-author"><?= e($book['author']) ?></p>
        <div class="availability">
<?php if ($book['has_ebook']): ?><span class="tag tag-ok">✓ E-book: available</span><?php endif; ?>
<?php if ($book['has_paper']): ?>
          <?php if ((int)$book['copies'] > 0): ?><span class="tag tag-ok">✓ Paper: <?= (int)$book['copies'] ?> <?= (int)$book['copies'] === 1 ? 'copy' : 'copies' ?> available</span>
          <?php else: ?><span class="tag tag-warn">✕ Paper: all copies borrowed</span><?php endif; ?>
<?php endif; ?>
        </div>
      </div>
<?php if ($canBorrow): ?>
      <div class="book-actions"><a class="btn btn-primary" href="booking.php?id=<?= $bid ?>&amp;type=borrow">BORROW NOW</a><a class="btn" href="booking.php?id=<?= $bid ?>&amp;type=reserve">RESERVE FOR LATER</a></div>
<?php else: ?>
      <div class="book-actions single"><a class="btn btn-primary" href="booking.php?id=<?= $bid ?>&amp;type=reserve">RESERVE</a></div>
<?php endif; ?>

      <section class="about-book" aria-labelledby="about-h"><h2 id="about-h">About book</h2>
        <p><?= e($book['description']) ?></p>
        <div class="expand-box"><div class="extra-info" id="extra-info" hidden>
          <p>Some additional info:</p><dl>
          <dt>Date:</dt><dd><?= (int)$book['publish_year'] ?></dd>
          <dt>Country:</dt><dd><?= e($book['country']) ?></dd>
          <dt>Pages:</dt><dd><?= (int)$book['pages'] ?></dd>
          <dt>Audiobook:</dt><dd><?= $book['has_audio'] ? 'Yes' : 'No' ?></dd></dl></div>
          <button class="expand-toggle" type="button" aria-expanded="false" aria-controls="extra-info" aria-label="Show more information"><span></span></button>
        </div>
      </section>

      <section style="margin-top:28px" aria-labelledby="genres-h"><h2 id="genres-h" style="font-size:1.6rem">Genres</h2>
        <ul class="chips"><?php foreach ($genres as $g): ?><li><a class="chip" href="catalog.php?genre=<?= e(rawurlencode($g)) ?>"><?= e($g) ?></a></li><?php endforeach; ?></ul></section>
      <hr class="divider">

<?php if ($similar): ?>
      <section aria-labelledby="similar-h"><h2 id="similar-h" style="font-size:1.6rem">Similar Books</h2>
        <div class="scroll-row"><?php foreach ($similar as $s) echo render_book_card($s, '../'); ?></div></section>
<?php endif; ?>

      <section style="margin:28px 0 56px" aria-labelledby="fb-h"><h2 id="fb-h" style="font-size:1.6rem">Feedbacks of the Book</h2>
        <form id="review-form" class="review-form" novalidate>
          <h3>Leave your feedback</h3>
          <div class="form-alert" role="alert"></div>
          <div class="field"><label for="rv-rating">Rating <span class="req" aria-hidden="true">*</span></label>
            <select id="rv-rating" name="rating" aria-required="true"><option value="">Choose…</option><option value="5">5 — excellent</option><option value="4">4 — good</option><option value="3">3 — fine</option><option value="2">2 — weak</option><option value="1">1 — bad</option></select><p class="error" id="rv-rating-error" role="alert"></p></div>
          <div class="field"><label for="rv-comment">Comment <span class="req" aria-hidden="true">*</span></label>
            <textarea id="rv-comment" name="comment" maxlength="500" placeholder="What did you think about this book? (5–500 characters)"></textarea><p class="error" id="rv-comment-error" role="alert"></p></div>
          <button class="btn btn-primary" type="submit">SEND FEEDBACK</button>
        </form>
        <div class="loading" id="fb-loading" role="status"><span class="spinner" aria-hidden="true"></span> Loading feedbacks…</div>
        <div id="feedbacks" aria-live="polite"></div>
        <button class="btn btn-block" type="button" id="more-fb" hidden>More Feedbacks</button></section>
    </div>
  </div>
</main>
<script>window.OL = { userId: <?= (int)$user['id'] ?>, isAdmin: <?= $user['role'] === 'admin' ? 'true' : 'false' ?> };</script>
<?php page_footer('../', ['book.js']);
