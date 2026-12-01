# Test cases — Online Library

All cases were executed on a fresh import of `schema.sql` + `seed.sql`.
Cases marked **auto** are run by `php tests/run_tests.php <url>` (61 checks, all passed); cases marked **manual** are done in the browser (JavaScript).

| ID | Type | Area | Steps | Expected result | Result |
|----|------|------|-------|-----------------|--------|
| TC01 | valid | Registration | Fill all fields correctly, submit | Account created, redirect to home, welcome message (auto T05) | Pass |
| TC02 | missing data | Registration | Submit an empty form | "The form is empty…" + a message under every required field (auto T01) | Pass |
| TC03 | invalid | Registration | Email `student@`, password `short`, different confirmation | Three separate error messages (auto T02) | Pass |
| TC04 | invalid | Registration | Name `<script>alert(1)</script>` | "can contain only letters", nothing saved (auto T03) | Pass |
| TC05 | invalid | Registration | Email `demo@library.kz` (already used) | "An account with this email already exists." (auto T04); also shown live while typing (AJAX `check_email`) | Pass |
| TC06 | invalid | Login | Wrong password / unknown email / empty fields | Specific error for each case (auto T06–T08) | Pass |
| TC07 | security | Login | Email `' OR '1'='1` | Rejected by validation, no login (auto T09) | Pass |
| TC08 | security | CSRF | POST login form without token | HTTP 403 (auto T10) | Pass |
| TC09 | valid | Login | `demo@library.kz` / `demo1234` | Redirect to home (auto T11) | Pass |
| TC10 | permissions | Access | Guest opens `profile.php` and `api/books.php` | Redirect to login / JSON 401 (auto T13, T14) | Pass |
| TC11 | permissions | Roles | Reader opens `admin.php`, `admin_book.php`, calls `api/booking_status.php`, posts `delete_book` | HTTP 403 in every case (auto T15–T17, T47) | Pass |
| TC12 | valid | Catalog | `api/books.php` page 1 | 5 items, `pages = 2`, `total = 10` (auto T19) | Pass |
| TC13 | valid | Search | Search "Dostoevsky" | One result: Crime and Punishment (auto T20) | Pass |
| TC14 | boundary | Search | Search a text that matches nothing | `total = 0`, empty list, no error (auto T21); the page shows "Nothing found" (manual) | Pass |
| TC15 | security | Search | `q=' OR 1=1 --`, `sort=title; DROP TABLE books` | No SQL effect, 0 results, tables intact (auto T22) | Pass |
| TC16 | invalid | Pagination | `page=abc` | HTTP 400 JSON error (auto T23) | Pass |
| TC17 | invalid | Book page | `id=999`, `id=1 OR 1=1` | 404 page (auto T25, T26) | Pass |
| TC18 | missing data | Booking | Submit without choosing a format | "Please choose a format." (auto T27) | Pass |
| TC19 | invalid | Booking | Reservation date in the past | "The date cannot be in the past." (auto T28) | Pass |
| TC20 | boundary | Booking | Reservation 45 days ahead (limit is 30) | "You can reserve a book up to 30 days ahead." (auto T29) | Pass |
| TC21 | invalid | Booking | Loan period 99 | Rejected (auto T30) | Pass |
| TC22 | valid | Booking (business logic) | Borrow *Pride and Prejudice* (paper) | Confirmation page with ID; free copies 3 → 2 (auto T31–T33) | Pass |
| TC23 | business rule | Booking | Book the same title again while the first booking is active | "You already have an active booking…" (auto T34) | Pass |
| TC24 | business rule | Booking | Borrow a paper book with 0 free copies (*Great Expectations*) | "No paper copies are available now…" (auto T35) | Pass |
| TC25 | permissions | Data of others | Another reader opens `booking_success.php?id=<foreign id>` / cancels a foreign booking | 404 / 403 (auto T36, T37, T42) | Pass |
| TC26 | valid | Admin | Admin sets the booking to *Returned* | Status changed, free copies 2 → 3 (auto T39, T40) | Pass |
| TC27 | invalid | Admin | Status `Hacked`; non-existing booking id | HTTP 400 / 409 (auto T38, T41) | Pass |
| TC28 | invalid | Admin CRUD | Empty add-book form | Messages for every field (auto T43); also client-side (manual) | Pass |
| TC29 | valid | Admin CRUD | Add a book | Saved, redirect to the list (auto T44) | Pass |
| TC30 | security | XSS | Add a book titled `<script>alert("xss")</script>` | Shown as text in the catalog, script is not executed (auto T45) | Pass |
| TC31 | business rule | Admin CRUD | Delete a book that has active bookings | Refused with a message, book stays (auto T46) | Pass |
| TC32 | invalid | Reviews | Rating 9 and comment `x` | HTTP 422 with an error for each field (auto T48) | Pass |
| TC33 | valid | Reviews | Rating 5 + comment | Saved, new average returned, list updated without reload (auto T49, T50; manual) | Pass |
| TC34 | security | Logout | Logout, then open the profile; try logout by a GET link | Profile is protected again; GET does nothing (auto T52–T54) | Pass |
| TC35 | manual | JS: catalog | Type in the search box, change filters, sort, click page 2 | List and counter change without reload; URL is updated | Pass |
| TC36 | manual | JS: booking | Switch Borrow/Reserve, change the loan period | Date field and "Return by" update immediately; pickup time appears only for paper | Pass |
| TC37 | manual | JS: profile | Press *Cancel* on a Pending booking | Confirmation dialog → row becomes "Cancelled" without reload | Pass |
| TC38 | manual | JS: admin | Change a booking status in the select | Badge updates, toast message; on a server error the old value is restored | Pass |
| TC39 | manual | Responsive | Open the site at 390 px width | Menu becomes a burger, no horizontal scrolling on any page | Pass |
| TC40 | boundary | Registration | Phone `+7 (700) 000 - 00 - 00 - 00` (more than 25 characters) | Validation message "Phone number is too long", no server error (auto T55) | Pass |
| TC41 | invalid | Registration (password policy) | Password `passwd12` (no uppercase letter, no special symbol) | "Password must contain an uppercase letter, a special symbol…" (auto T56); the checklist under the field shows what is missing (manual) | Pass |
| TC42 | invalid | Registration (password policy) | Password `Pa ss1w!` | "Password must not contain spaces." (auto T57) | Pass |
| TC43 | boundary | Registration (password policy) | Password `Pass1w!` (7 characters, all other rules met) | "Password is too short — use at least 8 characters." (auto T58) | Pass |
| TC44 | security | Login (brute force) | 5 wrong passwords for one account, each from a new browser without cookies; then the right password | "Too many failed attempts…" — the lock is stored in the database (auto T59) | Pass |
| TC45 | concurrency | Admin CRUD | Admin opens "Edit book" (4 copies in total, 3 on the shelf); a reader borrows one; admin presses Save with the old form | Free copies are recalculated inside the transaction: 2 on the shelf, not 3 (auto T60) | Pass |
| TC46 | business rule | Admin CRUD | Untick "Paper" for a book that has active paper bookings | Refused: "This book has active paper bookings…" (auto T61) | Pass |

## Errors and edge cases handled (explanations)
1. **Last paper copy requested twice at the same time.** `create_booking()` runs in a transaction and locks the book row with `SELECT … FOR UPDATE`, so the second request waits, sees `copies = 0` and is refused with a message instead of creating a negative stock.
2. **Database is unavailable / SQL error.** A global exception handler (`includes/bootstrap.php`) logs the technical message to the server log and shows a friendly stand-alone "Oops! Something went wrong" page (it does not need the database and does not mention it) (or `{"ok":false,"error":…}` for API calls). No SQL, paths or passwords are shown to the visitor.
3. **Session expired or forged request.** Every state-changing request needs a CSRF token; a missing/wrong token gives HTTP 403. Guests calling an API get JSON `401`, and the JavaScript wrapper (`Lib.postJson`) redirects to the login page.
4. **Server rejects what JavaScript allowed.** If the admin changes a status that is impossible (no free copy), the server answers 409; the page restores the previous value in the select and shows the error toast.
5. **Admin form with stale data.** The edit form now shows the *total* number of paper copies. `save_book()` locks the book row and calculates the free copies as total − copies held by bookings, so a booking made while the form was open is never overwritten. The total cannot be set below the number of copies readers hold right now.
6. **Client and server rules disagree.** Names accept letters of any alphabet (`\p{L}`) in both PHP and JavaScript; the password limit is 72 *bytes* (the bcrypt limit) in both, so a long Cyrillic password gets the same clear message in the browser and on the server.
