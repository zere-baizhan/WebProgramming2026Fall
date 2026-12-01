# Security report — Online Library

## 1. Audit of the previous (midterm) version
The first version (`legacy-static/`) was a front-end-only prototype. Found problems:

| # | Problem | Risk |
|---|---------|------|
| 1 | Passwords stored as plain text in `localStorage` | Anyone with access to the browser can read all passwords |
| 2 | Authentication and roles (`admin`) checked only in JavaScript | A user can edit `localStorage` / the script and become administrator |
| 3 | All data kept in the browser; no server-side validation | Validation can be bypassed; data of one user is visible to everyone using the same browser |
| 4 | HTML was built with `innerHTML` (escaping done by hand in JS) | One missed escape = XSS |

All of them were removed by moving the logic to PHP + MySQL.

## 2. Countermeasures in the current version
| Threat | Countermeasure | Where |
|--------|----------------|-------|
| **SQL injection** | PDO with real prepared statements (`ATTR_EMULATE_PREPARES = false`); user input is never concatenated into SQL; `ORDER BY` uses a whitelist (`sort` → fixed SQL fragment); `LIKE` wildcards are escaped | `includes/queries.php`, `includes/bootstrap.php` |
| **XSS** | Every output goes through `e()` = `htmlspecialchars(ENT_QUOTES)`; JavaScript escapes with `Lib.esc()` before `innerHTML`; names are restricted to letters; `X-Content-Type-Options` header | `includes/bootstrap.php`, `js/main.js` |
| **Weak passwords storage** | `password_hash()` (bcrypt) and `password_verify()`; rehash when the algorithm changes; password policy: at least 8 characters (max 72), an uppercase and a lowercase letter, a digit, a special symbol, no spaces (checked in PHP and live in JS) | `login.php`, `register.php`, `profile.php` |
| **Session fixation / hijacking** | `session_regenerate_id(true)` on login and password change; cookie flags `HttpOnly`, `SameSite=Lax` (`Secure` on HTTPS); idle timeout 2 h; full destroy on logout | `includes/bootstrap.php` |
| **CSRF** | Random token in the session; hidden field in every POST form and `X-CSRF-Token` header for fetch(); compared with `hash_equals`; logout is a POST request | `csrf_*()` functions, all forms |
| **Broken access control** | `require_login()` / `require_admin()` at the top of every protected page and API on the **server**; role is re-read from the DB for each request | `includes/bootstrap.php` |
| **IDOR** (access to other users' data) | Booking confirmation and cancellation check `user_id` of the booking; reviews can be deleted only by the owner or admin | `booking_success.php`, `cancel_own_booking()`, `delete_review()` |
| **Brute force** | Failed logins are written to `activity_log`; 5 failures for one email (or 20 from one IP) in 5 minutes lock the login. The counter is in the database, so clearing cookies does not reset it | `login.php`, `login_locked()` |
| **Information leakage** | Exceptions are logged, visitors see a neutral message; `includes/`, `database/`, `tests/` and `config.php` are blocked by `.htaccess`; directory listing is off | `fail_with_error()`, `.htaccess` |
| **Race conditions** | Transactions with row locks (`FOR UPDATE`) for booking and status changes | `create_booking()`, `set_booking_status()` |
| **Input validation** | Server-side rules for every field (`includes/validation.php`); the same rules in `js/validation.js` for fast feedback only | all forms and APIs |

Known trade-off: the login form reports whether the email exists ("No account with this email…") because the course requirements ask to handle a
non-existing user separately. In a production system a single generic message would be better.

## 3. Security tests (executed, see `tests/run_tests.php`)
| Test | Input | Result |
|------|-------|--------|
| SQL injection in login | `' OR '1'='1` | Rejected, no session |
| SQL injection in search | `q=' OR 1=1 --`, `sort=title; DROP TABLE books` | 0 results, tables intact |
| SQL injection in `id` | `book.php?id=1 OR 1=1` | 404 |
| XSS in a name | `<script>alert(1)</script>` | Validation error |
| Stored XSS in a book title | `<script>alert("xss")</script>` | Rendered as text (`&lt;script&gt;…`) |
| CSRF | POST without token | HTTP 403 |
| Access without login | profile page, `api/books.php` | Redirect / 401 |
| Reader → admin functions | `admin.php`, `admin_book.php`, `api/booking_status.php`, delete book | HTTP 403 |
| IDOR | foreign booking confirmation / cancel | 404 / 403 |
| Logout by link | `GET logout.php` | Nothing happens |

Result: **61 of 61 automated checks passed.**
