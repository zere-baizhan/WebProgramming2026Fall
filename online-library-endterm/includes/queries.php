<?php
/* queries.php — all database operations (prepared statements only).
   SELECT / INSERT / UPDATE / DELETE, JOIN, LEFT JOIN, subqueries, aggregates, GROUP BY / HAVING and transactions. */

const BOOKING_STATUSES = ['Pending', 'Confirmed', 'Borrowed', 'Returned', 'Cancelled'];
const BOOKS_PER_PAGE = 5;

/* =====================================================================
   BOOKS
   ===================================================================== */

/* Base SELECT: book + author (JOIN) + genres (subquery) + average rating (LEFT JOIN on an aggregate). */
function book_select_sql(): string
{
    return "SELECT b.id, b.title, b.publish_year, b.pages, b.description, b.cover, b.has_paper, b.has_ebook, b.has_audio,
                   b.copies, b.added_at, a.id AS author_id, a.name AS author, a.country,
                   (SELECT GROUP_CONCAT(g.name ORDER BY g.name SEPARATOR ', ')
                      FROM book_genres bg JOIN genres g ON g.id = bg.genre_id WHERE bg.book_id = b.id) AS genres,
                   COALESCE(r.avg_rating, 0) AS rating, COALESCE(r.cnt, 0) AS reviews_count
            FROM books b
            JOIN authors a ON a.id = b.author_id
            LEFT JOIN (SELECT book_id, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS cnt FROM reviews GROUP BY book_id) r
                   ON r.book_id = b.id";
}

function like_escape(string $s): string
{
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $s);
}

/** Search + filter + sort + pagination. $f keys: q, genre, format, avail, sort. */
function search_books(array $f, int $page = 1, int $perPage = BOOKS_PER_PAGE): array
{
    $where = [];
    $params = [];
    $q = trim((string)($f['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . like_escape($q) . '%';
        $where[] = "(b.title LIKE ? OR a.name LIKE ? OR EXISTS (SELECT 1 FROM book_genres bg2 JOIN genres g2 ON g2.id = bg2.genre_id
                      WHERE bg2.book_id = b.id AND g2.name LIKE ?))";
        array_push($params, $like, $like, $like);
    }
    $genre = trim((string)($f['genre'] ?? ''));
    if ($genre !== '') {
        $where[] = "EXISTS (SELECT 1 FROM book_genres bg3 JOIN genres g3 ON g3.id = bg3.genre_id WHERE bg3.book_id = b.id AND g3.name = ?)";
        $params[] = $genre;
    }
    $format = (string)($f['format'] ?? '');
    if ($format === 'ebook') $where[] = 'b.has_ebook = 1';
    if ($format === 'paper') $where[] = 'b.has_paper = 1';
    if (($f['avail'] ?? '') === 'available') $where[] = '(b.has_ebook = 1 OR (b.has_paper = 1 AND b.copies > 0))';

    $sorts = [
        'rating' => 'rating DESC, b.title ASC',
        'title'  => 'b.title ASC',
        'year'   => 'b.publish_year DESC, b.title ASC',
        'newest' => 'b.added_at DESC, b.id DESC',
    ];
    $order = $sorts[$f['sort'] ?? ''] ?? $sorts['rating'];
    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    $count = db()->prepare("SELECT COUNT(*) FROM books b JOIN authors a ON a.id = b.author_id" . $whereSql);
    $count->execute($params);
    $total = (int)$count->fetchColumn();

    $pages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    $offset = ($page - 1) * $perPage;

    $st = db()->prepare(book_select_sql() . $whereSql . " ORDER BY $order LIMIT " . (int)$perPage . ' OFFSET ' . (int)$offset);
    $st->execute($params);
    return ['items' => $st->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage];
}

function get_book(int $id): ?array
{
    $st = db()->prepare(book_select_sql() . ' WHERE b.id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function all_genres(): array
{
    return db()->query('SELECT name FROM genres ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
}

function popular_books(int $limit = 5): array
{
    $st = db()->prepare(book_select_sql() . ' ORDER BY rating DESC, reviews_count DESC, b.title LIMIT ' . (int)$limit);
    $st->execute();
    return $st->fetchAll();
}

function newest_book(): ?array
{
    $st = db()->query(book_select_sql() . ' ORDER BY b.added_at DESC, b.id DESC LIMIT 1');
    return $st->fetch() ?: null;
}

/** Authors of the best-rated books (JOIN + GROUP BY + AVG). */
function popular_authors(int $limit = 5): array
{
    $st = db()->prepare("SELECT a.name, ROUND(AVG(r.rating), 2) AS avg_rating, COUNT(r.id) AS reviews
                         FROM authors a
                         JOIN books b ON b.author_id = a.id
                         JOIN reviews r ON r.book_id = b.id
                         GROUP BY a.id, a.name
                         ORDER BY avg_rating DESC, reviews DESC, a.name
                         LIMIT " . (int)$limit);
    $st->execute();
    return $st->fetchAll();
}

/** Books that share at least one genre with the given book (subquery). */
function similar_books(int $bookId, int $limit = 6): array
{
    $st = db()->prepare(book_select_sql() . " WHERE b.id <> ?
                         AND b.id IN (SELECT bg.book_id FROM book_genres bg
                                      WHERE bg.genre_id IN (SELECT genre_id FROM book_genres WHERE book_id = ?))
                         ORDER BY rating DESC, b.title LIMIT " . (int)$limit);
    $st->execute([$bookId, $bookId]);
    return $st->fetchAll();
}

function book_genre_names(int $bookId): array
{
    $st = db()->prepare('SELECT g.name FROM book_genres bg JOIN genres g ON g.id = bg.genre_id WHERE bg.book_id = ? ORDER BY g.name');
    $st->execute([$bookId]);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

function book_is_available(array $b): bool
{
    return (int)$b['has_ebook'] === 1 || ((int)$b['has_paper'] === 1 && (int)$b['copies'] > 0);
}

function book_format_label(array $b): string
{
    $p = [];
    if ((int)$b['has_paper']) $p[] = 'Paper';
    if ((int)$b['has_ebook']) $p[] = 'E-book';
    return implode(' + ', $p);
}

function rating_text($rating, $count = 1): string
{
    return ((int)$count > 0 && (float)$rating > 0) ? number_format((float)$rating, 1) : 'New';
}

/** Paper copies that are taken right now (held by Pending / Confirmed / Borrowed paper bookings). */
function held_copies(int $bookId): int
{
    $st = db()->prepare("SELECT COUNT(*) FROM bookings WHERE book_id = ? AND format = 'paper' AND copy_held = 1");
    $st->execute([$bookId]);
    return (int)$st->fetchColumn();
}

/** Active (Pending / Confirmed / Borrowed) bookings of a book in one format. */
function active_bookings_count(int $bookId, string $format): int
{
    $st = db()->prepare("SELECT COUNT(*) FROM bookings bk JOIN booking_statuses s ON s.id = bk.status_id
                         WHERE bk.book_id = ? AND bk.format = ? AND s.name IN ('Pending','Confirmed','Borrowed')");
    $st->execute([$bookId, $format]);
    return (int)$st->fetchColumn();
}

/**
 * CREATE or UPDATE a book (with its genres) inside one transaction. $d: validated data.
 * $d['copies'] is the TOTAL number of paper copies the library owns. The free copies are recalculated
 * inside the transaction (total − copies held by bookings), with the book row locked, so a booking made
 * while the admin had the form open can never be overwritten by a stale number.
 * Returns ['ok'=>true,'id'=>N] or ['ok'=>false,'field'=>..,'message'=>..].
 */
function save_book(array $d, ?int $id): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $free = $d['copies'];
        if ($id) {
            $lock = $pdo->prepare('SELECT id FROM books WHERE id = ? FOR UPDATE');
            $lock->execute([$id]);
            if (!$lock->fetchColumn()) { $pdo->rollBack(); return ['ok' => false, 'field' => '', 'message' => 'This book no longer exists.']; }
            if (!$d['paper'] && active_bookings_count($id, 'paper') > 0) {
                $pdo->rollBack();
                return ['ok' => false, 'field' => 'formats', 'message' => 'This book has active paper bookings. Finish or cancel them before removing the paper format.'];
            }
            if (!$d['ebook'] && active_bookings_count($id, 'ebook') > 0) {
                $pdo->rollBack();
                return ['ok' => false, 'field' => 'formats', 'message' => 'This book has active e-book bookings. Finish or cancel them before removing the e-book format.'];
            }
            $held = held_copies($id);
            if ($d['paper'] && $d['copies'] < $held) {
                $pdo->rollBack();
                return ['ok' => false, 'field' => 'copies', 'message' => "$held copies are taken by readers right now, so the total cannot be lower than $held."];
            }
            $free = $d['paper'] ? $d['copies'] - $held : 0;
        }
        $st = $pdo->prepare('SELECT id FROM authors WHERE name = ?');
        $st->execute([$d['author']]);
        $authorId = $st->fetchColumn();
        if (!$authorId) {
            $pdo->prepare('INSERT INTO authors (name, country) VALUES (?, ?)')->execute([$d['author'], $d['country']]);
            $authorId = (int)$pdo->lastInsertId();
        } else {
            $pdo->prepare('UPDATE authors SET country = ? WHERE id = ?')->execute([$d['country'], $authorId]);
        }
        if ($id) {
            $pdo->prepare('UPDATE books SET author_id=?, title=?, publish_year=?, pages=?, description=?, has_paper=?, has_ebook=?, has_audio=?, copies=? WHERE id=?')
                ->execute([$authorId, $d['title'], $d['year'], $d['pages'], $d['description'], $d['paper'], $d['ebook'], $d['audio'], $free, $id]);
        } else {
            $pdo->prepare('INSERT INTO books (author_id, title, publish_year, pages, description, cover, has_paper, has_ebook, has_audio, copies, added_at)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE())')
                ->execute([$authorId, $d['title'], $d['year'], $d['pages'], $d['description'], 'default.svg', $d['paper'], $d['ebook'], $d['audio'], $free]);
            $id = (int)$pdo->lastInsertId();
        }
        $pdo->prepare('DELETE FROM book_genres WHERE book_id = ?')->execute([$id]);
        foreach ($d['genres'] as $g) {
            $pdo->prepare('INSERT IGNORE INTO genres (name) VALUES (?)')->execute([$g]);
            $gs = $pdo->prepare('SELECT id FROM genres WHERE name = ?');
            $gs->execute([$g]);
            $pdo->prepare('INSERT IGNORE INTO book_genres (book_id, genre_id) VALUES (?, ?)')->execute([$id, (int)$gs->fetchColumn()]);
        }
        $pdo->commit();
        return ['ok' => true, 'id' => $id];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/** DELETE a book. Refused while somebody holds an active booking for it. Returns an error message or ''. */
function delete_book(int $id): string
{
    $st = db()->prepare("SELECT COUNT(*) FROM bookings bk JOIN booking_statuses s ON s.id = bk.status_id
                         WHERE bk.book_id = ? AND s.name IN ('Pending','Confirmed','Borrowed')");
    $st->execute([$id]);
    if ((int)$st->fetchColumn() > 0) return 'This book has active bookings. Finish or cancel them first.';
    $del = db()->prepare('DELETE FROM books WHERE id = ?');
    $del->execute([$id]);
    return $del->rowCount() ? '' : 'Book not found.';
}

/* =====================================================================
   USERS
   ===================================================================== */

/** Brute-force protection: too many failed logins for this email (or from this IP) in the last 5 minutes.
    Counted from activity_log, so clearing cookies or opening a new browser does not reset it. */
const LOGIN_MAX_FAILS_PER_EMAIL = 5;
const LOGIN_MAX_FAILS_PER_IP = 20;
function login_locked(string $email, string $ip): bool
{
    $st = db()->prepare("SELECT
            SUM(details = ?) AS by_email,
            SUM(ip = ?)      AS by_ip
        FROM activity_log
        WHERE action = 'login_failed' AND created_at > NOW() - INTERVAL 5 MINUTE");
    $st->execute(['Failed login for ' . strtolower(trim($email)), $ip]);
    $r = $st->fetch();
    return (int)$r['by_email'] >= LOGIN_MAX_FAILS_PER_EMAIL || (int)$r['by_ip'] >= LOGIN_MAX_FAILS_PER_IP;
}

function find_user_by_email(string $email): ?array
{
    $st = db()->prepare('SELECT u.*, r.name AS role FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = ?');
    $st->execute([strtolower(trim($email))]);
    return $st->fetch() ?: null;
}

function email_taken(string $email, int $exceptUserId = 0): bool
{
    $st = db()->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?');
    $st->execute([strtolower(trim($email)), $exceptUserId]);
    return (int)$st->fetchColumn() > 0;
}

function create_user(array $d): int
{
    db()->prepare('INSERT INTO users (role_id, first_name, last_name, email, password_hash, phone, dob)
                   VALUES (2, ?, ?, ?, ?, ?, ?)')
        ->execute([$d['first'], $d['last'], strtolower($d['email']), password_hash($d['password'], PASSWORD_DEFAULT),
                   $d['phone'] !== '' ? $d['phone'] : null, $d['dob'] !== '' ? $d['dob'] : null]);
    return (int)db()->lastInsertId();
}

function update_user(int $id, array $d): void
{
    db()->prepare('UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?, dob = ? WHERE id = ?')
        ->execute([$d['first'], $d['last'], strtolower($d['email']), $d['phone'] !== '' ? $d['phone'] : null, $d['dob'] !== '' ? $d['dob'] : null, $id]);
}

function list_users(): array
{
    return db()->query("SELECT u.id, u.first_name, u.last_name, u.email, u.phone, r.name AS role, u.created_at,
                               (SELECT COUNT(*) FROM bookings bk WHERE bk.user_id = u.id) AS bookings_count
                        FROM users u JOIN roles r ON r.id = u.role_id ORDER BY u.id")->fetchAll();
}

/* =====================================================================
   BOOKINGS
   ===================================================================== */

function booking_select_sql(): string
{
    return "SELECT bk.id, bk.user_id, bk.book_id, bk.format, bk.type, bk.start_date, bk.days, bk.return_date, bk.pickup_time, bk.note,
                   bk.copy_held, bk.created_at, s.name AS status, b.title AS book_title,
                   u.first_name, u.last_name, u.email
            FROM bookings bk
            JOIN booking_statuses s ON s.id = bk.status_id
            JOIN books b ON b.id = bk.book_id
            JOIN users u ON u.id = bk.user_id";
}

function user_bookings(int $userId): array
{
    $st = db()->prepare(booking_select_sql() . ' WHERE bk.user_id = ? ORDER BY bk.id DESC');
    $st->execute([$userId]);
    return $st->fetchAll();
}

function all_bookings(string $status = ''): array
{
    if ($status !== '' && in_array($status, BOOKING_STATUSES, true)) {
        $st = db()->prepare(booking_select_sql() . ' WHERE s.name = ? ORDER BY bk.id DESC');
        $st->execute([$status]);
    } else {
        $st = db()->query(booking_select_sql() . ' ORDER BY bk.id DESC');
    }
    return $st->fetchAll();
}

function get_booking(int $id): ?array
{
    $st = db()->prepare(booking_select_sql() . ' WHERE bk.id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function status_id(string $name): int
{
    $st = db()->prepare('SELECT id FROM booking_statuses WHERE name = ?');
    $st->execute([$name]);
    return (int)$st->fetchColumn();
}

/**
 * Creates a booking in ONE TRANSACTION: the book row is locked (SELECT ... FOR UPDATE),
 * the business rules are checked, the free paper copy is taken and the booking is inserted.
 * Two users can never take the last copy at the same time.
 * Returns ['ok'=>true,'id'=>N] or ['ok'=>false,'field'=>..,'message'=>..].
 */
function create_booking(int $userId, int $bookId, array $d): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM books WHERE id = ? FOR UPDATE');
        $st->execute([$bookId]);
        $book = $st->fetch();
        if (!$book) { $pdo->rollBack(); return ['ok' => false, 'field' => '', 'message' => 'This book no longer exists.']; }

        if (($d['format'] === 'paper' && !$book['has_paper']) || ($d['format'] === 'ebook' && !$book['has_ebook'])) {
            $pdo->rollBack();
            return ['ok' => false, 'field' => 'format', 'message' => 'This format is not available for the selected book.'];
        }
        if ($d['format'] === 'paper' && $d['type'] === 'borrow' && (int)$book['copies'] < 1) {
            $pdo->rollBack();
            return ['ok' => false, 'field' => 'format', 'message' => 'No paper copies are available now. Choose "Reserve" or the e-book.'];
        }
        $dup = $pdo->prepare("SELECT COUNT(*) FROM bookings bk JOIN booking_statuses s ON s.id = bk.status_id
                              WHERE bk.user_id = ? AND bk.book_id = ? AND s.name IN ('Pending','Confirmed','Borrowed')");
        $dup->execute([$userId, $bookId]);
        if ((int)$dup->fetchColumn() > 0) {
            $pdo->rollBack();
            return ['ok' => false, 'field' => '', 'message' => 'You already have an active booking for this book. See "My bookings" in your profile.'];
        }

        $held = 0;
        if ($d['format'] === 'paper' && (int)$book['copies'] > 0) {
            $pdo->prepare('UPDATE books SET copies = copies - 1 WHERE id = ?')->execute([$bookId]);
            $held = 1;
        }
        $pdo->prepare('INSERT INTO bookings (user_id, book_id, status_id, format, type, start_date, days, return_date, pickup_time, note, copy_held)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$userId, $bookId, status_id('Pending'), $d['format'], $d['type'], $d['date'], $d['days'], add_days($d['date'], $d['days']),
                       $d['format'] === 'paper' ? $d['time'] . ':00' : null, $d['note'], $held]);
        $id = (int)$pdo->lastInsertId();
        $pdo->commit();
        return ['ok' => true, 'id' => $id];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/**
 * Changes a booking status in ONE TRANSACTION and keeps the paper copies consistent:
 * Pending / Confirmed / Borrowed hold a copy; Returned / Cancelled give it back.
 */
function set_booking_status(int $bookingId, string $status): array
{
    if (!in_array($status, BOOKING_STATUSES, true)) return ['ok' => false, 'message' => 'Unknown status.'];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT bk.*, s.name AS status FROM bookings bk JOIN booking_statuses s ON s.id = bk.status_id WHERE bk.id = ? FOR UPDATE');
        $st->execute([$bookingId]);
        $bk = $st->fetch();
        if (!$bk) { $pdo->rollBack(); return ['ok' => false, 'message' => 'Booking not found.']; }

        $held = (int)$bk['copy_held'];
        if ($bk['format'] === 'paper') {
            $holds = in_array($status, ['Pending', 'Confirmed', 'Borrowed'], true);
            $bs = $pdo->prepare('SELECT title, copies FROM books WHERE id = ? FOR UPDATE');
            $bs->execute([$bk['book_id']]);
            $book = $bs->fetch();
            if ($holds && !$held) {
                if (!$book || (int)$book['copies'] < 1) {
                    $pdo->rollBack();
                    return ['ok' => false, 'message' => 'No free paper copies of "' . ($book['title'] ?? '?') . '". Increase the number of copies first.'];
                }
                $pdo->prepare('UPDATE books SET copies = copies - 1 WHERE id = ?')->execute([$bk['book_id']]);
                $held = 1;
            } elseif (!$holds && $held) {
                $pdo->prepare('UPDATE books SET copies = copies + 1 WHERE id = ?')->execute([$bk['book_id']]);
                $held = 0;
            }
        }
        $pdo->prepare('UPDATE bookings SET status_id = ?, copy_held = ? WHERE id = ?')->execute([status_id($status), $held, $bookingId]);
        $pdo->commit();
        return ['ok' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/** A reader may cancel only his own booking, and only while it is Pending or Confirmed. */
function cancel_own_booking(int $bookingId, int $userId): array
{
    $bk = get_booking($bookingId);
    if (!$bk || (int)$bk['user_id'] !== $userId) return ['ok' => false, 'message' => 'Booking not found.'];
    if (!in_array($bk['status'], ['Pending', 'Confirmed'], true)) return ['ok' => false, 'message' => 'Only pending or confirmed bookings can be cancelled.'];
    return set_booking_status($bookingId, 'Cancelled');
}

/* =====================================================================
   REVIEWS
   ===================================================================== */

function book_reviews(int $bookId, int $limit = 50, int $offset = 0): array
{
    $st = db()->prepare("SELECT r.id, r.rating, r.comment, r.created_at, r.user_id, u.first_name, u.last_name
                         FROM reviews r JOIN users u ON u.id = r.user_id
                         WHERE r.book_id = ? ORDER BY r.created_at DESC, r.id DESC LIMIT " . (int)$limit . ' OFFSET ' . (int)$offset);
    $st->execute([$bookId]);
    return $st->fetchAll();
}

function book_rating_summary(int $bookId): array
{
    $st = db()->prepare('SELECT COUNT(*) AS cnt, COALESCE(ROUND(AVG(rating), 1), 0) AS avg FROM reviews WHERE book_id = ?');
    $st->execute([$bookId]);
    return $st->fetch();
}

/** INSERT a review, or UPDATE it when the user has already reviewed this book. */
function save_review(int $bookId, int $userId, int $rating, string $comment): void
{
    db()->prepare('INSERT INTO reviews (book_id, user_id, rating, comment) VALUES (?, ?, ?, ?)
                   ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), created_at = CURRENT_TIMESTAMP')
        ->execute([$bookId, $userId, $rating, $comment]);
}

function delete_review(int $reviewId, int $userId, bool $isAdmin): bool
{
    if ($isAdmin) {
        $st = db()->prepare('DELETE FROM reviews WHERE id = ?');
        $st->execute([$reviewId]);
    } else {
        $st = db()->prepare('DELETE FROM reviews WHERE id = ? AND user_id = ?');
        $st->execute([$reviewId, $userId]);
    }
    return $st->rowCount() > 0;
}

/* =====================================================================
   STATISTICS AND REPORTS (admin dashboard / reports tab)
   ===================================================================== */

function dashboard_stats(): array
{
    // one row of aggregate sub-selects
    return db()->query("SELECT
        (SELECT COUNT(*) FROM users) AS users,
        (SELECT COUNT(*) FROM books) AS books,
        (SELECT COUNT(*) FROM bookings) AS bookings,
        (SELECT COUNT(*) FROM bookings bk JOIN booking_statuses s ON s.id = bk.status_id WHERE s.name = 'Pending') AS pending,
        (SELECT COUNT(*) FROM bookings bk JOIN booking_statuses s ON s.id = bk.status_id WHERE s.name = 'Borrowed' AND bk.return_date < CURDATE()) AS overdue,
        (SELECT COALESCE(ROUND(AVG(rating), 2), 0) FROM reviews) AS avg_rating")->fetch();
}

/** Report 1 — LEFT JOIN + GROUP BY: every book with the number of bookings (also books never booked). */
function report_books_popularity(): array
{
    return db()->query("SELECT b.id, b.title, a.name AS author, COUNT(bk.id) AS bookings_total,
                               COALESCE(SUM(bk.days), 0) AS days_total, MAX(bk.start_date) AS last_booking
                        FROM books b
                        JOIN authors a ON a.id = b.author_id
                        LEFT JOIN bookings bk ON bk.book_id = b.id
                        GROUP BY b.id, b.title, a.name
                        ORDER BY bookings_total DESC, b.title")->fetchAll();
}

/** Report 2 — 4 tables + GROUP BY + HAVING: genres with at least 2 bookings. */
function report_genres(): array
{
    return db()->query("SELECT g.name AS genre, COUNT(DISTINCT b.id) AS books, COUNT(bk.id) AS bookings_total,
                               ROUND(AVG(bk.days), 1) AS avg_days
                        FROM genres g
                        JOIN book_genres bg ON bg.genre_id = g.id
                        JOIN books b ON b.id = bg.book_id
                        JOIN bookings bk ON bk.book_id = b.id
                        GROUP BY g.id, g.name
                        HAVING COUNT(bk.id) >= 2
                        ORDER BY bookings_total DESC, g.name")->fetchAll();
}

/** Report 3 — date-based statistics: bookings per month for the last 6 months. */
function report_bookings_by_month(): array
{
    return db()->query("SELECT DATE_FORMAT(start_date, '%Y-%m') AS month, COUNT(*) AS bookings_total,
                               SUM(type = 'borrow') AS borrows, SUM(type = 'reserve') AS reserves
                        FROM bookings
                        WHERE start_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                        GROUP BY DATE_FORMAT(start_date, '%Y-%m')
                        ORDER BY month")->fetchAll();
}

/** Report 4 — LEFT JOIN: the most active readers (also readers without bookings). */
function report_top_readers(): array
{
    return db()->query("SELECT u.id, CONCAT(u.first_name, ' ', u.last_name) AS name, u.email,
                               COUNT(bk.id) AS bookings_total, MAX(bk.start_date) AS last_booking,
                               COALESCE(SUM(bk.days), 0) AS days_total
                        FROM users u
                        LEFT JOIN bookings bk ON bk.user_id = u.id
                        WHERE u.role_id = 2
                        GROUP BY u.id, u.first_name, u.last_name, u.email
                        ORDER BY bookings_total DESC, name")->fetchAll();
}

/** Report 5 — subquery: books with a rating above the average rating of all reviews. */
function report_above_average_books(): array
{
    return db()->query("SELECT b.title, a.name AS author, ROUND(AVG(r.rating), 2) AS avg_rating, COUNT(r.id) AS reviews
                        FROM books b
                        JOIN authors a ON a.id = b.author_id
                        JOIN reviews r ON r.book_id = b.id
                        GROUP BY b.id, b.title, a.name
                        HAVING AVG(r.rating) > (SELECT AVG(rating) FROM reviews)
                        ORDER BY avg_rating DESC, b.title")->fetchAll();
}

/** Report 6 — date-based: overdue loans (Borrowed and the return date has passed). */
function report_overdue(): array
{
    return db()->query("SELECT bk.id, b.title, CONCAT(u.first_name, ' ', u.last_name) AS reader, u.email,
                               bk.return_date, DATEDIFF(CURDATE(), bk.return_date) AS days_overdue
                        FROM bookings bk
                        JOIN booking_statuses s ON s.id = bk.status_id
                        JOIN books b ON b.id = bk.book_id
                        JOIN users u ON u.id = bk.user_id
                        WHERE s.name = 'Borrowed' AND bk.return_date < CURDATE()
                        ORDER BY days_overdue DESC, bk.id")->fetchAll();
}

/** Report 7 — subquery (NOT EXISTS): books nobody has ever booked. */
function report_never_booked(): array
{
    return db()->query("SELECT b.id, b.title, a.name AS author, b.added_at
                        FROM books b JOIN authors a ON a.id = b.author_id
                        WHERE NOT EXISTS (SELECT 1 FROM bookings bk WHERE bk.book_id = b.id)
                        ORDER BY b.added_at DESC")->fetchAll();
}

/** Report 8 — multi-table + aggregate + multiple filters: bookings by status and format. */
function report_status_format(): array
{
    return db()->query("SELECT s.name AS status, bk.format, COUNT(*) AS bookings_total, ROUND(AVG(bk.days), 1) AS avg_days, MAX(bk.return_date) AS latest_return
                        FROM bookings bk
                        JOIN booking_statuses s ON s.id = bk.status_id
                        JOIN books b ON b.id = bk.book_id
                        WHERE b.publish_year > 1800 AND bk.days >= 7
                        GROUP BY s.id, s.name, bk.format
                        ORDER BY s.id, bk.format")->fetchAll();
}

function recent_activity(int $limit = 8): array
{
    $st = db()->prepare("SELECT l.id, l.action, l.details, l.created_at, CONCAT(u.first_name, ' ', u.last_name) AS user_name
                         FROM activity_log l LEFT JOIN users u ON u.id = l.user_id
                         ORDER BY l.id DESC LIMIT " . (int)$limit);
    $st->execute();
    return $st->fetchAll();
}

/** Latest reader reviews for the home page (JOIN of 3 tables). */
function latest_reviews(int $limit = 2): array
{
    $st = db()->prepare("SELECT r.rating, r.comment, r.created_at, b.id AS book_id, b.title, u.first_name, u.last_name
                         FROM reviews r JOIN books b ON b.id = r.book_id JOIN users u ON u.id = r.user_id
                         ORDER BY r.created_at DESC, r.id DESC LIMIT " . (int)$limit);
    $st->execute();
    return $st->fetchAll();
}
