<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
$user = require_login('../');

$idRaw = input('id', 'GET');
$bk = preg_match('/^\d+$/', $idRaw) ? get_booking((int)$idRaw) : null;
// a reader can see only his own confirmation (administrators can see any)
if (!$bk || ((int)$bk['user_id'] !== (int)$user['id'] && $user['role'] !== 'admin')) {
    render_error_page(404, 'Booking not found', 'This booking does not exist or does not belong to you.', '../');
}

$rows = [
    ['Booking ID', '#' . $bk['id']],
    ['Book', $bk['book_title']],
    ['Type', $bk['type'] === 'borrow' ? 'Borrow' : 'Reserve'],
    ['Format', $bk['format'] === 'ebook' ? 'E-book' : 'Paper book'],
    [$bk['type'] === 'borrow' ? 'Date' : 'Pickup date', fmt_date($bk['start_date'])],
];
if ($bk['pickup_time']) $rows[] = ['Time', substr($bk['pickup_time'], 0, 5)];
$rows[] = ['Return by', fmt_date($bk['return_date'])];
$rows[] = ['Status', $bk['status'] === 'Pending' ? 'Pending confirmation' : $bk['status']];

page_header('Booking confirmed — Online Library', '../');
?>
<main id="main">
  <div class="booking-wrap">
    <section class="panel booking-card success-card" id="booking-card">
      <div class="success-icon" aria-hidden="true">✓</div>
      <h1>Success</h1><p role="status" style="font-size:1.25rem">Your booking is confirmed!</p>
      <dl class="success-details">
<?php foreach ($rows as [$k, $v]): ?>
        <dt><?= e($k) ?></dt><dd><?= e($v) ?></dd>
<?php endforeach; ?>
      </dl>
      <p><a class="btn btn-primary btn-block" href="../profile.php#bookings">VIEW MY BOOKINGS</a></p>
      <p style="margin:0"><a class="link" href="catalog.php">Back to catalog</a></p>
    </section>
  </div>
</main>
<?php page_footer('../');
