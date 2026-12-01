<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require_admin();

$idRaw = input('id', $_SERVER['REQUEST_METHOD'] === 'POST' ? 'POST' : 'GET');
$editId = preg_match('/^\d+$/', $idRaw) ? (int)$idRaw : 0;
$existing = $editId ? get_book($editId) : null;
if ($editId && !$existing) render_error_page(404, 'Book not found', 'This book does not exist.');

$errors = [];
$old = $existing ? [
    'title' => $existing['title'], 'author' => $existing['author'], 'genres' => $existing['genres'], 'year' => (string)$existing['publish_year'],
    'country' => $existing['country'], 'pages' => (string)$existing['pages'], 'copies' => (string)((int)$existing['copies'] + held_copies((int)$existing['id'])),
    'paper' => (bool)$existing['has_paper'], 'ebook' => (bool)$existing['has_ebook'], 'audio' => (bool)$existing['has_audio'], 'description' => $existing['description'],
] : ['title' => '', 'author' => '', 'genres' => '', 'year' => '', 'country' => '', 'pages' => '', 'copies' => '1', 'paper' => true, 'ebook' => false, 'audio' => false, 'description' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach (['title', 'author', 'genres', 'year', 'country', 'pages', 'copies', 'description'] as $k) $old[$k] = input($k);
    $old['paper'] = isset($_POST['paper']);
    $old['ebook'] = isset($_POST['ebook']);
    $old['audio'] = isset($_POST['audio']);

    $genreList = array_values(array_unique(array_filter(array_map('trim', explode(',', $old['genres'])), fn($g) => $g !== '')));
    $errors = array_filter([
        'title'       => v_required($old['title'], 'Title') ?: (mb_strlen($old['title']) > 150 ? 'Title must have 150 characters or fewer.' : ''),
        'author'      => v_required($old['author'], 'Author') ?: (mb_strlen($old['author']) > 100 ? 'Author must have 100 characters or fewer.' : ''),
        'genres'      => !$genreList ? 'Enter at least one genre (separate several with commas).' : (count($genreList) > 6 ? 'Use no more than 6 genres.' : (array_filter($genreList, fn($g) => mb_strlen($g) > 40) ? 'Each genre must have 40 characters or fewer.' : '')),
        'year'        => v_int($old['year'], 'Year', 1000, (int)date('Y')),
        'country'     => v_required($old['country'], 'Country') ?: (mb_strlen($old['country']) > 60 ? 'Country must have 60 characters or fewer.' : ''),
        'pages'       => v_int($old['pages'], 'Pages', 1, 5000),
        'copies'      => v_int($old['copies'], 'Total copies', 0, 999),
        'formats'     => (!$old['paper'] && !$old['ebook']) ? 'Choose at least one format.' : '',
        'description' => v_required($old['description'], 'Description') ?: (mb_strlen($old['description']) < 20 ? 'Description must have at least 20 characters.' : (mb_strlen($old['description']) > 2000 ? 'Description must have 2000 characters or fewer.' : '')),
    ]);
    if (!$errors) {
        $res = save_book([
            'title' => $old['title'], 'author' => $old['author'], 'country' => $old['country'], 'genres' => $genreList,
            'year' => (int)$old['year'], 'pages' => (int)$old['pages'], 'copies' => $old['paper'] ? (int)$old['copies'] : 0,
            'paper' => $old['paper'] ? 1 : 0, 'ebook' => $old['ebook'] ? 1 : 0, 'audio' => $old['audio'] ? 1 : 0, 'description' => $old['description'],
        ], $existing ? (int)$existing['id'] : null);
        if ($res['ok']) {
            log_action($existing ? 'book_update' : 'book_create', 'Book #' . $res['id'] . ' "' . $old['title'] . '"');
            flash($existing ? 'Book updated' : 'Book added');
            redirect('admin.php?tab=books');
        }
        $errors[$res['field'] ?: 'title'] = $res['message'];
    }
}

page_header(($existing ? 'Edit book' : 'Add book') . ' — Online Library', '', ['body_class' => 'admin-page']);
?>
<main id="main">
  <div class="booking-wrap">
    <section class="panel booking-card" style="max-width:720px" aria-labelledby="dialog-title">
      <h1 id="dialog-title"><?= $existing ? 'Edit book' : 'Add book' ?></h1>
      <form id="book-form" method="post" action="admin_book.php<?= $existing ? '?id=' . (int)$existing['id'] : '' ?>" novalidate>
        <?= csrf_field() ?>
        <?php if ($existing): ?><input type="hidden" name="id" value="<?= (int)$existing['id'] ?>"><?php endif; ?>
        <div class="form-alert" role="alert"></div>
        <div class="<?= field_class($errors, 'title') ?>"><label for="a-title">Title <span class="req" aria-hidden="true">*</span></label><input type="text" id="a-title" name="title" value="<?= e($old['title']) ?>" aria-required="true" maxlength="150"><?= field_error($errors, 'title', 'a-title') ?></div>
        <div class="<?= field_class($errors, 'author') ?>"><label for="a-author">Author <span class="req" aria-hidden="true">*</span></label><input type="text" id="a-author" name="author" value="<?= e($old['author']) ?>" aria-required="true" maxlength="100"><?= field_error($errors, 'author', 'a-author') ?></div>
        <div class="<?= field_class($errors, 'genres') ?>"><label for="a-genres">Genres <span class="req" aria-hidden="true">*</span></label><input type="text" id="a-genres" name="genres" value="<?= e($old['genres']) ?>" aria-required="true"><p class="hint">Separate several genres with commas, e.g. Classic, Drama.</p><?= field_error($errors, 'genres', 'a-genres') ?></div>
        <div class="field-row">
          <div class="<?= field_class($errors, 'year') ?>"><label for="a-year">Year <span class="req" aria-hidden="true">*</span></label><input type="number" id="a-year" name="year" value="<?= e($old['year']) ?>" aria-required="true" min="1000" step="1"><?= field_error($errors, 'year', 'a-year') ?></div>
          <div class="<?= field_class($errors, 'country') ?>"><label for="a-country">Country <span class="req" aria-hidden="true">*</span></label><input type="text" id="a-country" name="country" value="<?= e($old['country']) ?>" aria-required="true" maxlength="60"><?= field_error($errors, 'country', 'a-country') ?></div>
        </div>
        <div class="field-row">
          <div class="<?= field_class($errors, 'pages') ?>"><label for="a-pages">Pages <span class="req" aria-hidden="true">*</span></label><input type="number" id="a-pages" name="pages" value="<?= e($old['pages']) ?>" aria-required="true" min="1" step="1"><?= field_error($errors, 'pages', 'a-pages') ?></div>
          <div class="<?= field_class($errors, 'copies') ?>"><label for="a-copies">Total paper copies <span class="req" aria-hidden="true">*</span></label><input type="number" id="a-copies" name="copies" value="<?= e($old['copies']) ?>" aria-required="true" min="0" step="1" aria-describedby="a-copies-hint"><p class="hint" id="a-copies-hint"><?= $existing ? 'Now on the shelf: ' . (int)$existing['copies'] . ', taken by readers: ' . held_copies((int)$existing['id']) . '.' : 'All copies the library owns.' ?></p><?= field_error($errors, 'copies', 'a-copies') ?></div>
        </div>
        <div class="<?= field_class($errors, 'formats') ?>" id="formats-field"><span class="label">Formats <span class="req" aria-hidden="true">*</span></span>
          <div class="check-group"><label class="check"><input type="checkbox" name="paper" value="1"<?= $old['paper'] ? ' checked' : '' ?>> Paper</label>
          <label class="check"><input type="checkbox" name="ebook" value="1"<?= $old['ebook'] ? ' checked' : '' ?>> E-book</label>
          <label class="check"><input type="checkbox" name="audio" value="1"<?= $old['audio'] ? ' checked' : '' ?>> Has audiobook</label></div>
          <?= field_error($errors, 'formats', 'formats') ?></div>
        <div class="<?= field_class($errors, 'description') ?>"><label for="a-description">Description <span class="req" aria-hidden="true">*</span></label>
          <textarea id="a-description" name="description" maxlength="2000"><?= e($old['description']) ?></textarea><?= field_error($errors, 'description', 'a-description') ?></div>
        <div class="dialog-actions"><a class="btn" href="admin.php?tab=books">CANCEL</a><button class="btn btn-primary" type="submit" style="font-size:1.05rem">SAVE</button></div>
      </form>
    </section>
  </div>
</main>
<?php page_footer('', ['admin.js']);
