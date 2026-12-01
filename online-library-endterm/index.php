<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$user = require_login();

$popular = popular_books(5);
$newest = newest_book();
$authors = popular_authors(5);
$reviews = latest_reviews(2);

page_header('Home — Online Library');
?>
<main id="main">
  <section class="hero" aria-labelledby="hero-h">
    <div class="hero-inner">
      <div>
        <p class="hero-greeting" id="greeting">Welcome back, <?= e($user['first_name']) ?>!</p>
        <h1 id="hero-h">Online Library</h1>
        <p class="lead">Browse the catalog, search by title, author or genre, and borrow or reserve paper books and e-books in a few clicks.</p>
        <form class="search-form" id="home-search" role="search" method="get" action="pages/catalog.php">
          <label class="visually-hidden" for="home-q">Search books</label>
          <input type="search" id="home-q" name="q" placeholder="Search by title, author or genre…">
          <button class="btn" type="submit">SEARCH</button>
        </form>
        <div class="hero-actions"><a class="btn btn-primary" href="pages/catalog.php">GET STARTED</a></div>
      </div>
      <div class="hero-covers" aria-hidden="true"><div class="col"><img src="images/books/book-1.svg" alt=""><img src="images/books/book-4.svg" alt=""><img src="images/books/book-7.svg" alt=""></div><div class="col"><img src="images/books/book-2.svg" alt=""><img src="images/books/book-5.svg" alt=""><img src="images/books/book-8.svg" alt=""></div></div>
    </div>
  </section>

  <section class="section" aria-labelledby="feat-h">
    <div class="container">
      <h2 id="feat-h" class="visually-hidden">Features</h2>
      <ul class="features">
        <li class="feature"><span class="num">1</span><h3>Search the catalog</h3><p>Find a book by title, author, genre or format.</p></li>
        <li class="feature"><span class="num">2</span><h3>Borrow or reserve</h3><p>Take a book today or reserve it for a later date.</p></li>
        <li class="feature"><span class="num">3</span><h3>Follow your bookings</h3><p>See the status and the return date in your profile.</p></li>
      </ul>
    </div>
  </section>

  <section class="section" style="background:var(--bg)" aria-labelledby="pop-h">
    <div class="container">
      <div class="section-head"><h2 id="pop-h">POPULAR BOOKS</h2><a class="btn btn-small" href="pages/catalog.php">see all</a></div>
      <div class="card-grid" id="popular">
<?php foreach ($popular as $b) echo render_book_card($b, ''), "\n"; ?>
      </div>
    </div>
  </section>

<?php if ($newest): ?>
  <section class="section section-light" aria-labelledby="new-h">
    <div class="container">
      <div class="section-head"><h2 id="new-h">NEW ARRIVAL</h2><a class="btn btn-small" href="<?= e(book_url((int)$newest['id'], '')) ?>">see more</a></div>
      <div class="feature-book" id="new-release">
        <a href="<?= e(book_url((int)$newest['id'], '')) ?>"><img src="<?= e(cover_url($newest, '')) ?>" alt="Cover of <?= e($newest['title']) ?>"></a>
        <div><h3><?= e($newest['title']) ?></h3><p class="by">by <?= e($newest['author']) ?></p>
          <p><?= e($newest['description']) ?></p>
          <p><a class="btn" href="<?= e(book_url((int)$newest['id'], '')) ?>">VIEW DETAILS</a></p></div>
      </div>
    </div>
  </section>
<?php endif; ?>

  <section class="section section-tan" aria-labelledby="auth-h">
    <div class="container">
      <div class="section-head"><h2 id="auth-h">POPULAR AUTHORS</h2><a class="btn btn-small" href="pages/catalog.php">see all</a></div>
      <ul class="authors" id="authors">
<?php foreach ($authors as $a):
        $ini = implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(explode(' ', $a['name']), 0, 2))); ?>
        <li class="author"><a href="pages/catalog.php?q=<?= e(rawurlencode($a['name'])) ?>">
          <div class="avatar" data-initials="<?= e($ini) ?>" aria-hidden="true"><img src="images/autors/<?= e(rawurlencode($a['name'])) ?>.jpg" alt=""></div>
          <span class="name"><?= e($a['name']) ?></span></a></li>
<?php endforeach; ?>
      </ul>
    </div>
  </section>

  <section class="section" aria-labelledby="rev-h">
    <div class="container">
      <h2 id="rev-h">READERS ABOUT BOOKS</h2>
      <div class="review-list">
<?php foreach ($reviews as $i => $r): ?>
        <article class="review-item<?= $i % 2 ? ' reverse' : '' ?>"><div class="avatar" aria-hidden="true"><?= USER_ICON ?></div>
          <div><h3><?= e($r['first_name'] . ' ' . mb_substr($r['last_name'], 0, 1) . '.') ?></h3><p class="about">About: <a class="link" href="<?= e(book_url((int)$r['book_id'], '')) ?>"><?= e($r['title']) ?></a> · <span class="star"><?= str_repeat('★', (int)$r['rating']) ?></span></p>
          <p><?= e($r['comment']) ?></p></div></article>
<?php endforeach; ?>
<?php if (!$reviews): ?><p>No reviews yet. Be the first to review a book.</p><?php endif; ?>
      </div>
    </div>
  </section>
</main>
<?php page_footer('', ['home.js']);
