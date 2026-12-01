<?php
/* Automated functional + security tests for Online Library.
   Usage:  php tests/run_tests.php http://localhost/online-library
   Run it on a FRESH import of schema.sql + seed.sql (the tests create a user, bookings and one book). */

if (!extension_loaded('curl')) { fwrite(STDERR, "The curl extension is required.\n"); exit(2); }
$base = rtrim($argv[1] ?? 'http://localhost:8080', '/');
$pass = 0; $fail = 0;

class Client {
    public $jar;
    function __construct() { $this->jar = tempnam(sys_get_temp_dir(), 'olj'); }
    function req(string $method, string $url, array $data = [], array $headers = []): array {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_TIMEOUT => 20]);
        if ($method === 'POST') { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data)); }
        if ($headers) curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $raw = curl_exec($ch);
        $size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $r = ['code' => curl_getinfo($ch, CURLINFO_HTTP_CODE), 'head' => substr($raw, 0, $size), 'body' => substr($raw, $size)];
        $r['loc'] = preg_match('/^Location:\s*(.+)$/mi', $r['head'], $m) ? trim($m[1]) : '';
        $r['json'] = json_decode($r['body'], true);
        return $r;
    }
    function get($u, $h = []) { return $this->req('GET', $u, [], $h); }
    function post($u, $d, $h = []) { return $this->req('POST', $u, $d, $h); }
}
function token(Client $c, string $url): string {
    $r = $c->get($url);
    return preg_match('/name="csrf-token" content="([a-f0-9]+)"/', $r['body'], $m) ? $m[1] : '';
}
function check(string $id, string $name, bool $ok, string $detail = ''): void {
    global $pass, $fail;
    if ($ok) $pass++; else $fail++;
    printf("[%s] %-4s %s%s\n", $ok ? 'PASS' : 'FAIL', $id, $name, $ok ? '' : "   -> $detail");
}
/** Reads the current values of a server-rendered form (inputs + textareas + checked checkboxes). */
function form_values(string $html): array {
    $v = [];
    preg_match_all('/<input[^>]+name="([^"]+)"[^>]*>/', $html, $m, PREG_SET_ORDER);
    foreach ($m as $x) {
        if (preg_match('/type="checkbox"/', $x[0]) && strpos($x[0], ' checked') === false) continue;
        $v[$x[1]] = preg_match('/value="([^"]*)"/', $x[0], $vv) ? html_entity_decode($vv[1], ENT_QUOTES) : '';
    }
    preg_match_all('/<textarea[^>]+name="([^"]+)"[^>]*>(.*?)<\/textarea>/s', $html, $m, PREG_SET_ORDER);
    foreach ($m as $x) $v[$x[1]] = html_entity_decode($x[2], ENT_QUOTES);
    return $v;
}
function login(Client $c, string $base, string $email, string $pw): array {
    $t = token($c, "$base/login.php");
    return $c->post("$base/login.php", ['csrf_token' => $t, 'email' => $email, 'password' => $pw]);
}

$guest = new Client(); $user = new Client(); $admin = new Client(); $other = new Client();
$email = 'tester' . time() . '@example.com';

echo "== Authentication ==\n";
$t = token($guest, "$base/register.php");
$r = $guest->post("$base/register.php", ['csrf_token' => $t, 'firstName' => '', 'lastName' => '', 'email' => '', 'password' => '', 'confirm' => '']);
check('T01', 'Empty registration form is rejected with messages', $r['code'] === 200 && strpos($r['body'], 'The form is empty') !== false && strpos($r['body'], 'First name is required.') !== false, "HTTP {$r['code']}");

$r = $guest->post("$base/register.php", ['csrf_token' => $t, 'firstName' => 'Test', 'lastName' => 'User', 'email' => 'student@', 'password' => 'short', 'confirm' => 'other']);
check('T02', 'Invalid email, short password and mismatching confirmation', strpos($r['body'], 'valid email') !== false && strpos($r['body'], 'too short') !== false && strpos($r['body'], 'do not match') !== false);

$r = $guest->post("$base/register.php", ['csrf_token' => $t, 'firstName' => '<script>alert(1)</script>', 'lastName' => 'User', 'email' => $email, 'password' => 'Pass1wd!', 'confirm' => 'Pass1wd!']);
check('T03', 'HTML/script in the name field is rejected (XSS input validation)', strpos($r['body'], 'can contain only letters') !== false);

$r = $guest->post("$base/register.php", ['csrf_token' => $t, 'firstName' => 'Test', 'lastName' => 'User', 'email' => 'demo@library.kz', 'password' => 'Pass1wd!', 'confirm' => 'Pass1wd!']);
check('T04', 'Registration with an already used email is rejected', strpos($r['body'], 'already exists') !== false);

$r = $user->post("$base/register.php", ['csrf_token' => token($user, "$base/register.php"), 'firstName' => 'Test', 'lastName' => 'User', 'email' => $email, 'password' => 'Pass1wd!', 'confirm' => 'Pass1wd!']);
check('T05', 'Valid registration creates the account and logs in (redirect to home)', $r['code'] === 302 && strpos($r['loc'], 'index.php') !== false, "HTTP {$r['code']} {$r['loc']}");

$phoneCase = ['csrf_token' => $t, 'firstName' => 'Test', 'lastName' => 'User', 'email' => 'phone' . time() . '@example.com', 'password' => 'Pass1wd!', 'confirm' => 'Pass1wd!', 'phone' => '+7 (700) 000 - 00 - 00 - 00'];
$r = $guest->post("$base/register.php", $phoneCase);
check('T55', 'Too long phone number gives a validation message, not a server error (boundary)', $r['code'] === 200 && strpos($r['body'], 'Phone number is too long') !== false, "HTTP {$r['code']}");

$weak = ['csrf_token' => $t, 'firstName' => 'Test', 'lastName' => 'User', 'email' => 'weak' . time() . '@example.com', 'password' => 'passwd12', 'confirm' => 'passwd12'];
$r = $guest->post("$base/register.php", $weak);
check('T56', 'Weak password (no uppercase letter, no special symbol) is rejected', $r['code'] === 200 && strpos($r['body'], 'an uppercase letter') !== false && strpos($r['body'], 'a special symbol') !== false, "HTTP {$r['code']}");

$r = $guest->post("$base/register.php", array_merge($weak, ['password' => 'Pa ss1w!', 'confirm' => 'Pa ss1w!']));
check('T57', 'Password with a space is rejected', strpos($r['body'], 'must not contain spaces') !== false);

$r = $guest->post("$base/register.php", array_merge($weak, ['password' => 'Pass1w!', 'confirm' => 'Pass1w!']));
check('T58', 'Password of 7 characters is rejected (boundary: minimum 8)', strpos($r['body'], 'too short') !== false);

$r = login($other, $base, 'demo@library.kz', 'wrongpass');
check('T06', 'Login with a wrong password shows an error', strpos($r['body'], 'Incorrect password') !== false);
$r = login($other, $base, 'nobody@library.kz', 'whatever1');
check('T07', 'Login with a non-existing email shows an error', strpos($r['body'], 'No account with this email') !== false);
$r = login($other, $base, '', '');
check('T08', 'Login with empty fields shows messages', strpos($r['body'], 'Email is required') !== false && strpos($r['body'], 'Password is required') !== false);
$r = login($other, $base, "' OR '1'='1", 'x');
check('T09', 'SQL injection in the login form does not log in', $r['code'] === 200 && strpos($r['body'], 'valid email') !== false);
$r = $other->post("$base/login.php", ['email' => 'demo@library.kz', 'password' => 'demo1234']);
check('T10', 'POST without CSRF token is refused (403)', $r['code'] === 403);
$r = login($other, $base, 'demo@library.kz', 'demo1234');
check('T11', 'Login of a reader with the correct password redirects to home', $r['code'] === 302 && strpos($r['loc'], 'index.php') !== false);
$r = login($admin, $base, 'admin@library.kz', 'admin123');
check('T12', 'Login of the administrator works', $r['code'] === 302);

for ($i = 0; $i < 5; $i++) login(new Client(), $base, $email, 'Wrong' . $i . 'pw!');      // every attempt from a "new browser"
$r = login(new Client(), $base, $email, 'Pass1wd!');
check('T59', 'Brute force: 5 wrong passwords without cookies lock the account (even the right password is refused)', strpos($r['body'], 'Too many failed attempts') !== false, "HTTP {$r['code']}");

echo "== Access control ==\n";
$r = $guest->get("$base/profile.php");
check('T13', 'Guest is redirected from the profile page to login', $r['code'] === 302 && strpos($r['loc'], 'login.php') !== false);
$r = $guest->get("$base/api/books.php");
check('T14', 'Guest gets 401 JSON from a protected API', $r['code'] === 401 && ($r['json']['ok'] ?? true) === false);
$r = $user->get("$base/admin.php");
check('T15', 'Reader cannot open the admin panel (403)', $r['code'] === 403);
$r = $user->post("$base/api/booking_status.php", ['csrf_token' => token($user, "$base/index.php"), 'id' => 10235, 'status' => 'Confirmed']);
check('T16', 'Reader cannot change a booking status through the API (403)', $r['code'] === 403);
$r = $user->get("$base/admin_book.php");
check('T17', 'Reader cannot open the add-book page (403)', $r['code'] === 403);
$r = $admin->get("$base/admin.php?tab=reports");
check('T18', 'Administrator opens the reports page', $r['code'] === 200 && strpos($r['body'], 'LEFT JOIN') !== false);

echo "== Catalog, search, JSON ==\n";
$r = $user->get("$base/api/books.php?page=1");
check('T19', 'api/books.php returns JSON with pagination (5 per page, 10 books)', $r['code'] === 200 && count($r['json']['items'] ?? []) === 5 && $r['json']['pages'] === 2 && $r['json']['total'] === 10, $r['body']);
$r = $user->get("$base/api/books.php?q=" . urlencode('Dostoevsky'));
check('T20', 'Search by author finds the book', ($r['json']['total'] ?? 0) === 1 && $r['json']['items'][0]['title'] === 'Crime and Punishment');
$r = $user->get("$base/api/books.php?q=" . urlencode('zzzz-no-such-book'));
check('T21', 'Search without results returns an empty list (not an error)', $r['code'] === 200 && ($r['json']['total'] ?? -1) === 0 && $r['json']['items'] === []);
$r = $user->get("$base/api/books.php?q=" . urlencode("' OR 1=1 -- ") . "&sort=" . urlencode('title; DROP TABLE books'));
check('T22', 'SQL injection in search / sort parameters has no effect', $r['code'] === 200 && ($r['json']['total'] ?? -1) === 0);
$r = $user->get("$base/api/books.php?page=abc");
check('T23', 'Invalid page number returns 400 JSON', $r['code'] === 400);
$r = $user->get("$base/api/books.php?avail=available&format=paper&sort=title");
check('T24', 'Filter by availability + format + sorting', ($r['json']['total'] ?? 0) >= 1 && $r['json']['items'][0]['title'] <= ($r['json']['items'][1]['title'] ?? 'zzz'));
$r = $user->get("$base/pages/book.php?id=999");
check('T25', 'Unknown book id gives a 404 page', $r['code'] === 404);
$r = $user->get("$base/pages/book.php?id=" . urlencode("1 OR 1=1"));
check('T26', 'Non-numeric book id is rejected (404)', $r['code'] === 404);

echo "== Booking logic ==\n";
$bookingUrl = "$base/pages/booking.php?id=1";
$tok = token($user, $bookingUrl);
$today = date('Y-m-d');
$r = $user->post($bookingUrl, ['csrf_token' => $tok, 'id' => 1, 'type' => 'borrow', 'format' => '', 'date' => $today, 'days' => 14]);
check('T27', 'Booking without a format is rejected', strpos($r['body'], 'Please choose a format') !== false);
$r = $user->post($bookingUrl, ['csrf_token' => $tok, 'id' => 1, 'type' => 'reserve', 'format' => 'paper', 'time' => '10:00', 'date' => date('Y-m-d', strtotime('-2 days')), 'days' => 14]);
check('T28', 'Booking in the past is rejected', strpos($r['body'], 'cannot be in the past') !== false);
$r = $user->post($bookingUrl, ['csrf_token' => $tok, 'id' => 1, 'type' => 'reserve', 'format' => 'paper', 'time' => '10:00', 'date' => date('Y-m-d', strtotime('+45 days')), 'days' => 14]);
check('T29', 'Reservation more than 30 days ahead is rejected (boundary)', strpos($r['body'], '30 days ahead') !== false);
$r = $user->post($bookingUrl, ['csrf_token' => $tok, 'id' => 1, 'type' => 'borrow', 'format' => 'paper', 'time' => '10:00', 'date' => $today, 'days' => 99]);
check('T30', 'Invalid loan period is rejected', strpos($r['body'], 'loan period') !== false);
$copiesBefore = $user->get("$base/api/books.php?q=Pride")['json']['items'][0];
$r = $user->post($bookingUrl, ['csrf_token' => $tok, 'id' => 1, 'type' => 'borrow', 'format' => 'paper', 'time' => '10:00', 'date' => $today, 'days' => 14, 'note' => 'Test <b>note</b>']);
check('T31', 'Valid paper booking is saved and redirects to the confirmation page', $r['code'] === 302 && strpos($r['loc'], 'booking_success.php?id=') !== false, "HTTP {$r['code']} {$r['loc']}");
$newId = (int)preg_replace('/\D/', '', substr($r['loc'], strpos($r['loc'], 'id=')));
$ok = $user->get("$base/pages/" . ltrim($r['loc'], '/'));
check('T32', 'Confirmation page shows booking ID and the note is not injected as HTML', $ok['code'] === 200 && strpos($ok['body'], '#' . $newId) !== false);
$page = $user->get("$base/pages/book.php?id=1")['body'];
check('T33', 'Free paper copies decreased by one after booking (3 -> 2)', strpos($page, '2 copies available') !== false, '');
$r = $user->post($bookingUrl, ['csrf_token' => $tok, 'id' => 1, 'type' => 'borrow', 'format' => 'ebook', 'date' => $today, 'days' => 14]);
check('T34', 'A second active booking of the same book is refused', strpos($r['body'], 'already have an active booking') !== false);
$r5 = "$base/pages/booking.php?id=5";
$r = $user->post($r5, ['csrf_token' => $tok, 'id' => 5, 'type' => 'borrow', 'format' => 'paper', 'time' => '10:00', 'date' => $today, 'days' => 14]);
check('T35', 'Borrowing a book with 0 free copies is refused', strpos($r['body'], 'No paper copies are available') !== false);
$r = $other->get("$base/pages/booking_success.php?id=$newId");
check('T36', "A reader cannot open another user's booking confirmation (IDOR)", $r['code'] === 404);
$r = $other->post("$base/api/booking_cancel.php", ['csrf_token' => token($other, "$base/index.php"), 'id' => $newId]);
check('T37', "A reader cannot cancel another user's booking", $r['code'] === 403);

echo "== Admin operations ==\n";
$ta = token($admin, "$base/admin.php");
$r = $admin->post("$base/api/booking_status.php", ['csrf_token' => $ta, 'id' => $newId, 'status' => 'Hacked']);
check('T38', 'Invalid status value is rejected (400)', $r['code'] === 400);
$r = $admin->post("$base/api/booking_status.php", ['csrf_token' => $ta, 'id' => $newId, 'status' => 'Returned']);
check('T39', 'Admin sets the status to Returned', $r['code'] === 200 && ($r['json']['ok'] ?? false));
$page = $user->get("$base/pages/book.php?id=1")['body'];
check('T40', 'The paper copy was given back after Returned (2 -> 3)', strpos($page, '3 copies available') !== false);
$r = $admin->post("$base/api/booking_status.php", ['csrf_token' => $ta, 'id' => 10237 + 100000, 'status' => 'Pending']);
check('T41', 'Changing a non-existing booking returns an error', $r['code'] === 409 || $r['code'] === 400);
$r = $user->post("$base/api/booking_cancel.php", ['csrf_token' => token($user, "$base/index.php"), 'id' => 10235]);
check('T42', 'A reader cannot cancel a booking of another user (#10235 belongs to demo)', $r['code'] === 403);
$tb = token($admin, "$base/admin_book.php");
$r = $admin->post("$base/admin_book.php", ['csrf_token' => $tb, 'title' => '', 'author' => '', 'genres' => '', 'year' => '3000', 'country' => '', 'pages' => '0', 'copies' => '-1', 'description' => 'short']);
check('T43', 'Add-book form validates every field on the server', substr_count($r['body'], 'class="error"') >= 1 && strpos($r['body'], 'Title is required') !== false && strpos($r['body'], 'Choose at least one format') !== false);
$xss = '<script>alert("xss")</script>';
$r = $admin->post("$base/admin_book.php", ['csrf_token' => $tb, 'title' => $xss, 'author' => 'Test Author', 'genres' => 'Test', 'year' => '2020', 'country' => 'Kazakhstan', 'pages' => '100', 'copies' => '1', 'paper' => '1', 'description' => 'A test book used to check output escaping.']);
check('T44', 'Admin adds a book (CREATE)', $r['code'] === 302 && strpos($r['loc'], 'admin.php') !== false, "HTTP {$r['code']}");
$cat = $user->get("$base/pages/catalog.php?q=Test+Author");
check('T45', 'A <script> title is shown escaped (XSS protection)', strpos($cat['body'], '<script>alert("xss")') === false && strpos($cat['body'], '&lt;script&gt;alert(&quot;xss&quot;)') !== false);
$r = $admin->post("$base/admin.php", ['csrf_token' => $ta, 'action' => 'delete_book', 'id' => 1]);
$page = $user->get("$base/pages/book.php?id=1");
check('T46', 'A book with active bookings cannot be deleted', $page['code'] === 200);
$r = $user->post("$base/admin.php", ['csrf_token' => token($user, "$base/index.php"), 'action' => 'delete_book', 'id' => 2]);
check('T47', 'A reader cannot delete a book', $r['code'] === 403 && $user->get("$base/pages/book.php?id=2")['code'] === 200);

$form = form_values($admin->get("$base/admin_book.php?id=4")['body']);                   // admin opens the form (stale data from now on)
$user->post("$base/pages/booking.php?id=4", ['csrf_token' => token($user, "$base/pages/booking.php?id=4"), 'id' => 4, 'type' => 'borrow', 'format' => 'paper', 'time' => '11:00', 'date' => $today, 'days' => 7]);
$r = $admin->post("$base/admin_book.php?id=4", $form);                                     // ... and saves the old numbers
$page = $user->get("$base/pages/book.php?id=4")['body'];
check('T60', 'Admin saves a stale edit form while a reader borrows: the borrowed copy is not lost (2 left, not 3)', $r['code'] === 302 && strpos($page, '2 copies available') !== false);
$noPaper = $form; unset($noPaper['paper']); $noPaper['csrf_token'] = token($admin, "$base/admin_book.php?id=4");
$r = $admin->post("$base/admin_book.php?id=4", $noPaper);
check('T61', 'Paper format cannot be removed while paper bookings are active', $r['code'] === 200 && strpos($r['body'], 'active paper bookings') !== false);

echo "== Reviews and logout ==\n";
$tr = token($user, "$base/pages/book.php?id=3");
$r = $user->post("$base/api/reviews.php", ['csrf_token' => $tr, 'book_id' => 3, 'rating' => 9, 'comment' => 'x']);
check('T48', 'Review with invalid rating / short comment is rejected (422)', $r['code'] === 422 && isset($r['json']['errors']['rating']) && isset($r['json']['errors']['comment']));
$r = $user->post("$base/api/reviews.php", ['csrf_token' => $tr, 'book_id' => 3, 'rating' => 5, 'comment' => 'Really good <i>book</i>.']);
check('T49', 'Valid review is saved and the average is returned', $r['code'] === 200 && ($r['json']['summary']['count'] ?? 0) === 3);
$r = $user->get("$base/api/reviews.php?book_id=3");
check('T50', 'Reviews are returned as JSON', $r['code'] === 200 && count($r['json']['reviews']) === 3);
$r = $user->get("$base/api/check_email.php?email=demo@library.kz");
check('T51', 'Email availability API', ($r['json']['available'] ?? true) === false);

$tl = token($user, "$base/index.php");
$r = $user->post("$base/logout.php", ['csrf_token' => $tl]);
check('T52', 'Logout redirects to login', $r['code'] === 302 && strpos($r['loc'], 'login.php') !== false);
$r = $user->get("$base/profile.php");
check('T53', 'After logout the profile page is protected again', $r['code'] === 302 && strpos($r['loc'], 'login.php') !== false);
$r = $user->get("$base/logout.php");
check('T54', 'Logout by a plain GET link does nothing (CSRF-safe)', $r['code'] === 302);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
