<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
require_login('../');

$filters = [
    'q'      => input('q', 'GET'),
    'genre'  => input('genre', 'GET'),
    'format' => in_array(input('format', 'GET'), ['ebook', 'paper'], true) ? input('format', 'GET') : '',
    'avail'  => input('avail', 'GET') === 'available' ? 'available' : '',
    'sort'   => in_array(input('sort', 'GET'), ['rating', 'title', 'year', 'newest'], true) ? input('sort', 'GET') : 'rating',
];
$page = max(1, (int)input('page', 'GET'));
$result = search_books($filters, $page);
$genres = all_genres();
$title = $filters['format'] === 'ebook' ? 'E-books' : ($filters['format'] === 'paper' ? 'Paper books' : 'Catalog');

page_header($title . ' — Online Library', '../');
?>
<main id="main">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb"><ol><li><a href="../index.php">Home</a></li><li aria-current="page">Catalog</li></ol></nav>
    <h1 class="page-title" id="catalog-title"><?= e($title) ?></h1>
    <form class="filters" id="filter-form" role="search" method="get" action="catalog.php">
      <div class="search-form">
        <label class="visually-hidden" for="q">Search books</label>
        <input type="search" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Title, author or genre…" maxlength="100">
        <button class="btn" type="submit">SEARCH</button>
      </div>
      <div class="filter-row">
        <div class="field"><label for="genre">Genre</label><select id="genre" name="genre"><option value="">All</option>
<?php foreach ($genres as $g): ?>
          <option value="<?= e($g) ?>"<?= $filters['genre'] === $g ? ' selected' : '' ?>><?= e($g) ?></option>
<?php endforeach; ?>
        </select></div>
        <div class="field"><label for="format">Format</label><select id="format" name="format">
          <option value="">All</option>
          <option value="ebook"<?= $filters['format'] === 'ebook' ? ' selected' : '' ?>>E-book</option>
          <option value="paper"<?= $filters['format'] === 'paper' ? ' selected' : '' ?>>Paper book</option></select></div>
        <div class="field"><label for="avail">Availability</label><select id="avail" name="avail">
          <option value="">All</option>
          <option value="available"<?= $filters['avail'] === 'available' ? ' selected' : '' ?>>Available now</option></select></div>
        <div class="field"><label for="sort">Sort by</label><select id="sort" name="sort">
          <option value="rating"<?= $filters['sort'] === 'rating' ? ' selected' : '' ?>>Rating (best first)</option>
          <option value="title"<?= $filters['sort'] === 'title' ? ' selected' : '' ?>>Title (A–Z)</option>
          <option value="year"<?= $filters['sort'] === 'year' ? ' selected' : '' ?>>Year (newest first)</option>
          <option value="newest"<?= $filters['sort'] === 'newest' ? ' selected' : '' ?>>Recently added</option></select></div>
        <a class="btn" href="catalog.php" id="reset-filters">RESET</a>
      </div>
    </form>
    <p class="results-info" id="results-info" role="status" aria-live="polite"><?= $result['total'] === 1 ? '1 book found' : (int)$result['total'] . ' books found' ?></p>
    <div class="loading" id="loading" role="status" hidden><span class="spinner" aria-hidden="true"></span> Loading…</div>
    <ul class="book-list" id="book-list">
<?php if ($result['items']):
        foreach ($result['items'] as $b) echo render_book_row($b, '../'), "\n";
      else: ?>
      <li class="empty-state"><h2>Nothing found</h2><p>Try a different title, author or filter.</p></li>
<?php endif; ?>
    </ul>
    <div id="pagination"><?= render_pagination($result['page'], $result['pages'], $filters, 'catalog.php') ?></div>
  </div>
</main>
<?php page_footer('../', ['catalog.js']);
