# Online Library — End-term project (Web Programming)

A multi-page library website: catalog of books, search / filter / sort / pagination, borrow & reserve (paper books and e-books),
reviews, user profile, and an administrator panel with CRUD and SQL reports.
Stack: **PHP 7.4+ (PDO) · MySQL / MariaDB · HTML5 · CSS3 · JavaScript (Fetch API, JSON)**.

## 1. How to run (XAMPP / OpenServer)
1. Copy the folder `online-library` into `C:\xampp\htdocs\` (so the project is `C:\xampp\htdocs\online-library\`).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open <http://localhost/phpmyadmin> → **Import** → choose `database/schema.sql` → *Go*. Then import `database/seed.sql` the same way
   (this creates the database `online_library`, 10 tables and realistic test data).
4. Check `config.php` — by default it uses user `root` with an empty password (XAMPP default). Change it if your MySQL is different.
5. Open <http://localhost/online-library/> — you will be redirected to the login page.

Without XAMPP: `php -S localhost:8000` inside the project folder also works (PHP with `pdo_mysql` and `mbstring` enabled + a running MySQL).

## 2. Test accounts
| Role | Email | Password |
|------|-------|----------|
| Administrator | admin@library.kz | admin123 |
| Reader | demo@library.kz | demo1234 |
| Other readers | aigerim@, bekzat@, dana@, aidar@library.kz | demo1234 |

Passwords are stored only as bcrypt hashes (`password_hash`) in the database.

## 3. Pages and sections (14)
| Page | Purpose |
|------|---------|
| `login.php`, `register.php`, `forgot.php`, `logout.php` | Authentication |
| `index.php` | Home: popular books, new arrival, authors, latest reviews (all from the DB) |
| `pages/catalog.php` | Catalog: search, filters (genre / format / availability), sorting, pagination — also E-books / Paper books |
| `pages/book.php?id=N` | Book details, similar books, reviews (AJAX), add / delete a review |
| `pages/booking.php?id=N&type=borrow\|reserve` | Borrow / reserve form with validation |
| `pages/booking_success.php?id=N` | Confirmation of a booking |
| `profile.php` | Profile, edit data, change password, booking history, cancel a booking |
| `admin.php?tab=dashboard\|users\|books\|bookings\|reports` | Admin panel (5 sections) |
| `admin_book.php` | Add / edit a book |
| `pages/about.php` | About, how it works, FAQ, contacts |

## 4. Where each end-term criterion is implemented
| Criterion | Implementation |
|-----------|----------------|
| Website structure | 14 connected pages, one header/nav/footer from `includes/layout.php`, one stylesheet `css/style.css`, responsive (media queries at 1000 / 860 / 640 px) |
| HTML & CSS | Semantic tags (`header, nav, main, section, article, aside, footer`), labelled forms, `aria-*`, skip link, alt texts, tables with `caption/scope`; Flexbox + Grid, hover/focus states, transitions |
| PHP | Registration, login, logout, profile + password change (`register.php`, `login.php`, `profile.php`); sessions + roles (`includes/bootstrap.php`); full CRUD of books (admin), bookings (create / status / cancel), reviews (create / update / delete); server-side validation (`includes/validation.php`); error pages (403 / 404 / 500) |
| Database | `database/schema.sql` — **10 tables**: roles, users, authors, genres, books, book_genres, booking_statuses, bookings, reviews, activity_log; PK, FK, UNIQUE, CHECK; `database/seed.sql` — test data |
| Advanced SQL | `includes/queries.php`: JOIN, LEFT JOIN, subqueries (`IN`, `NOT EXISTS`, scalar in `HAVING`), `COUNT / AVG / SUM / MAX`, `GROUP BY / HAVING`, date queries (`DATEDIFF`, `DATE_SUB`, `DATE_FORMAT`). **8 report queries** are displayed in *Admin → Reports*; results are used on the home page, catalog and dashboard |
| Transactions | `create_booking()` (row lock `FOR UPDATE`, check rules, take a copy, insert) and `set_booking_status()` (return / take a copy), `save_book()` (book + genres) |
| JavaScript | `js/` — live validation, dynamic catalog, expand/collapse block, booking form logic (borrow ↔ reserve, return date), toasts, confirmation dialogs, dashboard chart |
| AJAX / JSON | `api/books.php`, `api/reviews.php`, `api/booking_cancel.php`, `api/booking_status.php`, `api/check_email.php`, `api/stats.php` — loading indicator, empty result and error states |
| Security | See `docs/SECURITY_REPORT.md` |
| Testing | `tests/run_tests.php` (54 automated checks) and `docs/TEST_CASES.md` |
| Project explanation | `docs/PROJECT_OVERVIEW.md` (in Russian): architecture, database, scenarios, demo plan |

## 5. Project structure
```
online-library/
├── index.php, login.php, register.php, forgot.php, logout.php, profile.php, admin.php, admin_book.php
├── config.php                  database settings
├── pages/                      catalog, book, booking, booking_success, about
├── api/                        JSON endpoints used by fetch()
├── includes/                   bootstrap (session, PDO, CSRF, roles), layout, validation, queries (all SQL)
├── css/style.css, js/*.js, images/
├── database/                   schema.sql, seed.sql
├── tests/run_tests.php         automated tests
├── docs/                       TEST_CASES.md, SECURITY_REPORT.md
└── legacy-static/              the previous (midterm) front-end-only version
```

## 6. Business rules
* A paper booking in status Pending / Confirmed / Borrowed holds one copy; Returned / Cancelled gives it back (done inside a transaction).
* "Borrow" starts today; "Reserve" starts tomorrow … 30 days ahead; loan period 7 / 14 / 21 / 28 days.
* One active booking per user per book; a paper book with 0 free copies can only be reserved.
* A reader may cancel only his own Pending / Confirmed booking. A book with active bookings cannot be deleted.
* One review per user per book (a second one updates the first).

## 7. Running the automated tests
On a fresh import of `schema.sql` + `seed.sql` (PHP with the curl extension):
```
php tests/run_tests.php http://localhost/online-library
```

## 8. Deployment
Any PHP + MySQL hosting works (e.g. InfinityFree, 000webhost): upload the files by FTP, create a database in the hosting panel, import
`database/schema.sql` (remove the lines `CREATE DATABASE …` and `USE …` at the top of both files if the hosting gives you a fixed database name) and
`seed.sql`, then put the host, database name, user and password into `config.php`. Keep `debug` = `false`.

## 9. Development history
Initialise Git in the project folder and commit regularly from each author's account (`git init`, `git add .`, `git commit`) so that
individual contributions are visible in the history.
