<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$admin = require_admin();

$tabs = ['dashboard' => 'Dashboard', 'users' => 'Users', 'books' => 'Books', 'bookings' => 'Bookings', 'reports' => 'Reports'];
$tab = input('tab', 'GET');
if (!isset($tabs[$tab])) $tab = 'dashboard';

/* ---- DELETE a book (POST + CSRF + admin check above) ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (input('action') === 'delete_book') {
        $id = (int)input('id');
        $b = get_book($id);
        $err = $b ? delete_book($id) : 'Book not found.';
        if ($err === '') { log_action('book_delete', 'Book #' . $id . ' "' . $b['title'] . '" deleted'); flash('Book deleted'); }
        else flash($err, 'error');
    }
    redirect('admin.php?tab=books');
}

$statusFilter = input('status', 'GET');
page_header('Admin panel — Online Library', '', ['body_class' => 'admin-page']);
?>
<main id="main">
  <div class="admin">
    <aside class="admin-side" aria-label="Admin menu">
      <h2>Admin panel</h2>
      <ul>
<?php foreach ($tabs as $key => $label): ?>
        <li><a href="admin.php?tab=<?= $key ?>"<?= $tab === $key ? ' aria-current="true"' : '' ?>><?= $label ?></a></li>
<?php endforeach; ?>
        <li><a href="index.php">Back to site</a></li>
        <li><form class="logout-form" method="post" action="logout.php"><?= csrf_field() ?><button type="submit">Logout</button></form></li>
      </ul>
    </aside>
    <div class="admin-main">

<?php if ($tab === 'dashboard'):
    $s = dashboard_stats(); $activity = recent_activity(8); ?>
      <section id="panel-dashboard">
        <div class="admin-toolbar"><h1>Dashboard</h1><button class="btn" type="button" id="refresh-stats">REFRESH</button></div>
        <div class="stats" id="stats" aria-live="polite">
          <div class="stat"><div class="n" data-stat="users"><?= (int)$s['users'] ?></div>Users</div>
          <div class="stat"><div class="n" data-stat="books"><?= (int)$s['books'] ?></div>Books</div>
          <div class="stat"><div class="n" data-stat="bookings"><?= (int)$s['bookings'] ?></div>Bookings</div>
          <div class="stat"><div class="n" data-stat="pending"><?= (int)$s['pending'] ?></div>Pending bookings</div>
          <div class="stat"><div class="n" data-stat="overdue"><?= (int)$s['overdue'] ?></div>Overdue loans</div>
          <div class="stat"><div class="n" data-stat="avg_rating"><?= e(number_format((float)$s['avg_rating'], 2)) ?></div>Average rating</div>
        </div>
        <p class="hint" id="stats-updated" role="status"></p>
        <div class="loading" id="stats-loading" hidden><span class="spinner" aria-hidden="true"></span> Updating…</div>
        <h2 style="margin-top:28px">Bookings per month</h2>
        <div id="month-chart" class="bar-chart" aria-live="polite"></div>
        <h2 style="margin-top:28px">Recent activity</h2>
        <div class="table-wrap"><table><caption class="visually-hidden">Recent activity</caption>
          <thead><tr><th scope="col">When</th><th scope="col">User</th><th scope="col">Action</th><th scope="col">Details</th></tr></thead><tbody>
<?php foreach ($activity as $a): ?>
          <tr><td><?= e(fmt_datetime($a['created_at'])) ?></td><td><?= e($a['user_name'] ?? '—') ?></td><td><?= e($a['action']) ?></td><td><?= e($a['details']) ?></td></tr>
<?php endforeach; ?>
          </tbody></table></div>
      </section>

<?php elseif ($tab === 'users'): $users = list_users(); ?>
      <section id="panel-users"><h1>Users</h1>
        <div class="table-wrap"><table><caption class="visually-hidden">Registered users</caption>
          <thead><tr><th scope="col">ID</th><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Phone</th><th scope="col">Role</th><th scope="col">Bookings</th><th scope="col">Registered</th></tr></thead><tbody>
<?php foreach ($users as $u): ?>
          <tr><td><?= (int)$u['id'] ?></td><td><?= e($u['first_name'] . ' ' . $u['last_name']) ?></td><td><?= e($u['email']) ?></td><td><?= $u['phone'] ? e($u['phone']) : '—' ?></td><td><?= $u['role'] === 'admin' ? 'Administrator' : 'Reader' ?></td><td><?= (int)$u['bookings_count'] ?></td><td><?= e(fmt_date($u['created_at'])) ?></td></tr>
<?php endforeach; ?>
          </tbody></table></div></section>

<?php elseif ($tab === 'books'):
    $books = search_books(['sort' => 'title'], 1, 1000)['items']; ?>
      <section id="panel-books">
        <div class="admin-toolbar"><h1>Books</h1><a class="btn btn-primary" href="admin_book.php" style="font-size:1.05rem">+ ADD BOOK</a></div>
        <div class="table-wrap"><table><caption class="visually-hidden">Books in the catalog</caption>
          <thead><tr><th scope="col">ID</th><th scope="col">Title</th><th scope="col">Author</th><th scope="col">Genres</th><th scope="col">Format</th><th scope="col">Free copies</th><th scope="col">Actions</th></tr></thead><tbody>
<?php foreach ($books as $b): ?>
          <tr><td><?= (int)$b['id'] ?></td><td><?= e($b['title']) ?></td><td><?= e($b['author']) ?></td><td><?= e($b['genres']) ?></td><td><?= e(book_format_label($b)) ?></td><td><?= $b['has_paper'] ? (int)$b['copies'] : '—' ?></td>
            <td><div class="row-actions"><a class="btn" href="admin_book.php?id=<?= (int)$b['id'] ?>">Edit</a>
              <form method="post" action="admin.php" class="delete-form" data-title="<?= e($b['title']) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="delete_book"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="btn btn-danger" type="submit">Delete</button></form></div></td></tr>
<?php endforeach; ?>
          </tbody></table></div></section>

<?php elseif ($tab === 'bookings'): $rows = all_bookings($statusFilter); ?>
      <section id="panel-bookings">
        <div class="admin-toolbar"><h1>Bookings</h1>
          <form method="get" action="admin.php" class="inline-filter"><input type="hidden" name="tab" value="bookings">
            <label for="status-filter">Show</label>
            <select id="status-filter" name="status" onchange="this.form.submit()"><option value="">All statuses</option>
<?php foreach (BOOKING_STATUSES as $st): ?><option<?= $statusFilter === $st ? ' selected' : '' ?>><?= $st ?></option><?php endforeach; ?>
            </select><noscript><button class="btn" type="submit">FILTER</button></noscript></form></div>
        <div class="table-wrap"><table><caption class="visually-hidden">All bookings</caption>
          <thead><tr><th scope="col">ID</th><th scope="col">User</th><th scope="col">Book</th><th scope="col">Format / type</th><th scope="col">Dates</th><th scope="col">Status</th></tr></thead><tbody id="bookings-body">
<?php foreach ($rows as $b): ?>
          <tr id="booking-<?= (int)$b['id'] ?>"><td>#<?= (int)$b['id'] ?></td>
            <td><?= e($b['first_name'] . ' ' . $b['last_name']) ?><br><small><?= e($b['email']) ?></small></td>
            <td><?= e($b['book_title']) ?></td>
            <td><?= $b['format'] === 'ebook' ? 'E-book' : 'Paper' ?> / <?= $b['type'] === 'borrow' ? 'Borrow' : 'Reserve' ?></td>
            <td><?= e(fmt_date($b['start_date'])) ?><br><small>until <?= e(fmt_date($b['return_date'])) ?></small></td>
            <td><span class="status-badge"><?= status_badge($b['status']) ?></span><br><label class="visually-hidden" for="st-<?= (int)$b['id'] ?>">Status of booking <?= (int)$b['id'] ?></label>
              <select class="status-select" id="st-<?= (int)$b['id'] ?>" data-booking="<?= (int)$b['id'] ?>" data-current="<?= e($b['status']) ?>">
<?php foreach (BOOKING_STATUSES as $st): ?><option<?= $st === $b['status'] ? ' selected' : '' ?>><?= $st ?></option><?php endforeach; ?>
              </select></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6">No bookings found.</td></tr><?php endif; ?>
          </tbody></table></div></section>

<?php else: /* reports */
    $r1 = report_books_popularity(); $r2 = report_genres(); $r3 = report_bookings_by_month(); $r4 = report_top_readers();
    $r5 = report_above_average_books(); $r6 = report_overdue(); $r7 = report_never_booked(); $r8 = report_status_format(); ?>
      <section id="panel-reports"><h1>Reports</h1>
        <p class="hint">Each table below is produced by a separate SQL query (JOIN, LEFT JOIN, subqueries, aggregates, GROUP BY / HAVING, date functions).</p>

        <h2>1. Books by number of bookings <small>(LEFT JOIN + GROUP BY)</small></h2>
        <div class="table-wrap"><table><thead><tr><th>Book</th><th>Author</th><th>Bookings</th><th>Days booked</th><th>Last booking</th></tr></thead><tbody>
<?php foreach ($r1 as $r): ?><tr><td><?= e($r['title']) ?></td><td><?= e($r['author']) ?></td><td><?= (int)$r['bookings_total'] ?></td><td><?= (int)$r['days_total'] ?></td><td><?= e(fmt_date($r['last_booking'])) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>

        <h2>2. Genres with at least 2 bookings <small>(4 tables, GROUP BY + HAVING)</small></h2>
        <div class="table-wrap"><table><thead><tr><th>Genre</th><th>Books booked</th><th>Bookings</th><th>Average loan, days</th></tr></thead><tbody>
<?php foreach ($r2 as $r): ?><tr><td><?= e($r['genre']) ?></td><td><?= (int)$r['books'] ?></td><td><?= (int)$r['bookings_total'] ?></td><td><?= e($r['avg_days']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>

        <h2>3. Bookings per month, last 6 months <small>(date functions + SUM)</small></h2>
        <div class="table-wrap"><table><thead><tr><th>Month</th><th>Total</th><th>Borrow</th><th>Reserve</th></tr></thead><tbody>
<?php foreach ($r3 as $r): ?><tr><td><?= e($r['month']) ?></td><td><?= (int)$r['bookings_total'] ?></td><td><?= (int)$r['borrows'] ?></td><td><?= (int)$r['reserves'] ?></td></tr><?php endforeach; ?>
<?php if (!$r3): ?><tr><td colspan="4">No bookings in this period.</td></tr><?php endif; ?>
        </tbody></table></div>

        <h2>4. Readers by activity <small>(LEFT JOIN, COUNT, SUM, MAX)</small></h2>
        <div class="table-wrap"><table><thead><tr><th>Reader</th><th>Email</th><th>Bookings</th><th>Days booked</th><th>Last booking</th></tr></thead><tbody>
<?php foreach ($r4 as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= e($r['email']) ?></td><td><?= (int)$r['bookings_total'] ?></td><td><?= (int)$r['days_total'] ?></td><td><?= e(fmt_date($r['last_booking'])) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>

        <h2>5. Books rated above the overall average <small>(subquery in HAVING + AVG)</small></h2>
        <div class="table-wrap"><table><thead><tr><th>Book</th><th>Author</th><th>Average rating</th><th>Reviews</th></tr></thead><tbody>
<?php foreach ($r5 as $r): ?><tr><td><?= e($r['title']) ?></td><td><?= e($r['author']) ?></td><td><?= e($r['avg_rating']) ?></td><td><?= (int)$r['reviews'] ?></td></tr><?php endforeach; ?>
        </tbody></table></div>

        <h2>6. Overdue loans <small>(date comparison, DATEDIFF)</small></h2>
        <div class="table-wrap"><table><thead><tr><th>Booking</th><th>Book</th><th>Reader</th><th>Due</th><th>Days overdue</th></tr></thead><tbody>
<?php foreach ($r6 as $r): ?><tr><td>#<?= (int)$r['id'] ?></td><td><?= e($r['title']) ?></td><td><?= e($r['reader']) ?><br><small><?= e($r['email']) ?></small></td><td><?= e(fmt_date($r['return_date'])) ?></td><td><?= (int)$r['days_overdue'] ?></td></tr><?php endforeach; ?>
<?php if (!$r6): ?><tr><td colspan="5">No overdue loans.</td></tr><?php endif; ?>
        </tbody></table></div>

        <h2>7. Books nobody has booked yet <small>(NOT EXISTS subquery)</small></h2>
        <div class="table-wrap"><table><thead><tr><th>Book</th><th>Author</th><th>Added</th></tr></thead><tbody>
<?php foreach ($r7 as $r): ?><tr><td><?= e($r['title']) ?></td><td><?= e($r['author']) ?></td><td><?= e(fmt_date($r['added_at'])) ?></td></tr><?php endforeach; ?>
<?php if (!$r7): ?><tr><td colspan="3">Every book has been booked at least once.</td></tr><?php endif; ?>
        </tbody></table></div>

        <h2>8. Bookings by status and format <small>(4 tables, multiple conditions, GROUP BY)</small></h2>
        <div class="table-wrap"><table><thead><tr><th>Status</th><th>Format</th><th>Bookings</th><th>Average loan, days</th><th>Latest return date</th></tr></thead><tbody>
<?php foreach ($r8 as $r): ?><tr><td><?= status_badge($r['status']) ?></td><td><?= e($r['format']) ?></td><td><?= (int)$r['bookings_total'] ?></td><td><?= e($r['avg_days']) ?></td><td><?= e(fmt_date($r['latest_return'])) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
      </section>
<?php endif; ?>
    </div>
  </div>
</main>
<dialog id="confirm-dialog" aria-labelledby="confirm-title">
  <h2 id="confirm-title">Confirm</h2>
  <p id="confirm-text"></p>
  <div class="dialog-actions"><button class="btn" type="button" id="confirm-no">CANCEL</button><button class="btn btn-danger" type="button" id="confirm-yes">DELETE</button></div>
</dialog>
<?php page_footer('', ['admin.js']);
