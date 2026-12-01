<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
$user = require_login('../');

const MAX_ADVANCE_DAYS = 30;
const LOAN_PERIODS = [7, 14, 21, 28];
const PICKUP_TIMES = ['10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00'];

$idRaw = input('id', $_SERVER['REQUEST_METHOD'] === 'POST' ? 'POST' : 'GET');
$book = preg_match('/^\d+$/', $idRaw) ? get_book((int)$idRaw) : null;
if (!$book) {
    http_response_code(404);
    page_header('Book not found — Online Library', '../');
    echo '<main id="main"><div class="booking-wrap"><section class="panel booking-card"><h1>Book not found</h1><p>Please choose a book from the catalog first.</p>'
       . '<a class="btn btn-primary" href="catalog.php">GO TO CATALOG</a></section></div></main>';
    page_footer('../');
    exit;
}

$errors = [];
$alert = '';
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$src = $isPost ? 'POST' : 'GET';
$type = input('type', $src) === 'reserve' ? 'reserve' : 'borrow';
$only = ($book['has_paper'] xor $book['has_ebook']) ? ($book['has_paper'] ? 'paper' : 'ebook') : '';
$old = [
    'format' => $isPost ? input('format') : $only,
    'date'   => $isPost ? input('date') : ($type === 'borrow' ? today() : add_days(today(), 1)),
    'days'   => $isPost ? input('days') : '14',
    'time'   => $isPost ? input('time') : '',
    'note'   => $isPost ? input('note') : '',
];

if ($isPost) {
    require_csrf();
    // 1) validation of every field
    if (!in_array($old['format'], ['paper', 'ebook'], true)) $errors['format'] = 'Please choose a format.';
    elseif (($old['format'] === 'paper' && !$book['has_paper']) || ($old['format'] === 'ebook' && !$book['has_ebook'])) $errors['format'] = 'This format is not available for the selected book.';

    if ($old['date'] === '') $errors['date'] = 'Please choose a date.';
    elseif (!is_valid_date($old['date'])) $errors['date'] = 'Please enter a valid date.';
    elseif ($old['date'] < today()) $errors['date'] = 'The date cannot be in the past.';
    elseif ($type === 'reserve' && $old['date'] <= today()) $errors['date'] = 'A reservation must start from tomorrow. To take the book today, choose "Borrow".';
    elseif ($type === 'borrow' && $old['date'] !== today()) $errors['date'] = 'Borrowing starts today. To pick another day, choose "Reserve".';
    elseif ($old['date'] > add_days(today(), MAX_ADVANCE_DAYS)) $errors['date'] = 'You can reserve a book up to ' . MAX_ADVANCE_DAYS . ' days ahead.';

    if (!in_array((int)$old['days'], LOAN_PERIODS, true) || !preg_match('/^\d+$/', $old['days'])) $errors['days'] = 'Please choose a loan period (7, 14, 21 or 28 days).';
    if ($old['format'] === 'paper' && !in_array($old['time'], PICKUP_TIMES, true)) $errors['time'] = 'Please choose a pickup time.';
    if (mb_strlen($old['note']) > 300) $errors['note'] = 'Additional information must be 300 characters or fewer.';

    // 2) business rules + transaction
    if (!$errors) {
        $res = create_booking((int)$user['id'], (int)$book['id'], [
            'format' => $old['format'], 'type' => $type, 'date' => $old['date'], 'days' => (int)$old['days'],
            'time' => $old['time'], 'note' => $old['note'],
        ]);
        if ($res['ok']) {
            log_action('booking_create', 'Booking #' . $res['id'] . ' for book #' . $book['id']);
            redirect('booking_success.php?id=' . $res['id']);
        }
        if ($res['field']) $errors[$res['field']] = $res['message']; else $alert = $res['message'];
        $book = get_book((int)$book['id']);        // refresh the copies counter
    }
}

$isPaper = $old['format'] === 'paper';
page_header('Borrow or reserve — ' . $book['title'], '../');
?>
<main id="main">
  <div class="booking-wrap">
    <section class="panel booking-card" id="booking-card" aria-labelledby="b-title">
      <div class="booking-head">
        <img id="b-cover" src="<?= e(cover_url($book, '../')) ?>" alt="Cover of <?= e($book['title']) ?>">
        <div><h1 id="b-title"><?= e($book['title']) ?></h1><p class="line" id="b-author"><?= e($book['author']) ?></p><p class="line">Format: <span id="b-format"><?= e(book_format_label($book)) ?></span></p></div>
      </div>
      <form id="booking-form" method="post" action="booking.php?id=<?= (int)$book['id'] ?>" novalidate
            data-copies="<?= (int)$book['copies'] ?>" data-has-paper="<?= (int)$book['has_paper'] ?>" data-has-ebook="<?= (int)$book['has_ebook'] ?>" data-today="<?= e(today()) ?>" data-max="<?= e(add_days(today(), MAX_ADVANCE_DAYS)) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$book['id'] ?>">
        <input type="hidden" name="type" id="type" value="<?= e($type) ?>">
        <div class="form-alert <?= $alert ? 'error-box' : '' ?>" role="alert"><?= e($alert) ?></div>
        <p class="label" style="margin-bottom:4px">Request type</p>
        <div class="toggle-group">
          <button type="button" class="toggle" id="type-borrow" aria-pressed="<?= $type === 'borrow' ? 'true' : 'false' ?>">Borrow</button>
          <button type="button" class="toggle" id="type-reserve" aria-pressed="<?= $type === 'reserve' ? 'true' : 'false' ?>">Reserve</button>
        </div>
        <div class="<?= field_class($errors, 'format') ?>" id="format-field"><label for="format">Format <span class="req" aria-hidden="true">*</span></label>
          <select id="format" name="format" aria-required="true"><option value="">Choose a format</option>
<?php if ($book['has_ebook']): ?><option value="ebook"<?= $old['format'] === 'ebook' ? ' selected' : '' ?>>E-book (online)</option><?php endif; ?>
<?php if ($book['has_paper']): ?><option value="paper"<?= $old['format'] === 'paper' ? ' selected' : '' ?>>Paper book (pick up at the library)</option><?php endif; ?>
          </select>
          <p class="hint" id="format-hint"><?php if ($isPaper) echo (int)$book['copies'] > 0 ? (int)$book['copies'] . ' paper ' . ((int)$book['copies'] === 1 ? 'copy' : 'copies') . ' available.' : 'All paper copies are borrowed — you can only reserve.'; ?></p><?= field_error($errors, 'format') ?></div>
        <div class="field-row">
          <div class="<?= field_class($errors, 'date') ?>"><label for="date">Date <span class="req" aria-hidden="true">*</span></label>
            <input type="date" id="date" name="date" value="<?= e($old['date']) ?>" aria-required="true"><?= field_error($errors, 'date') ?></div>
          <div class="<?= field_class($errors, 'days') ?>"><label for="days">Loan period <span class="req" aria-hidden="true">*</span></label>
            <select id="days" name="days"><?php foreach (LOAN_PERIODS as $d): ?><option value="<?= $d ?>"<?= (string)$d === $old['days'] ? ' selected' : '' ?>><?= $d ?> days</option><?php endforeach; ?></select>
            <?= field_error($errors, 'days') ?></div>
        </div>
        <div class="<?= field_class($errors, 'time') ?>" id="time-field"<?= $isPaper ? '' : ' hidden' ?>><label for="time">Pickup time <span class="req" aria-hidden="true">*</span></label>
          <select id="time" name="time"><option value="">Choose time</option><?php foreach (PICKUP_TIMES as $t): ?><option value="<?= $t ?>"<?= $old['time'] === $t ? ' selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select><?= field_error($errors, 'time') ?></div>
        <div class="<?= field_class($errors, 'note') ?>"><label for="note">Additional information</label>
          <textarea id="note" name="note" maxlength="400" placeholder="Optional (up to 300 characters)"><?= e($old['note']) ?></textarea><?= field_error($errors, 'note') ?></div>
        <div class="rule-row">Return by: <strong id="return-by"><?= is_valid_date($old['date']) && ctype_digit($old['days']) ? e(fmt_date(add_days($old['date'], (int)$old['days']))) : '—' ?></strong></div>
        <button class="btn btn-primary btn-block" type="submit">CONFIRM</button>
      </form>
    </section>
  </div>
</main>
<?php page_footer('../', ['booking.js']);
