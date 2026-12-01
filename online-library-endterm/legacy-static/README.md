# Online Library

Student project for the Web Programming course: a catalog of books with search, borrowing and reservation.
Built with HTML, CSS and JavaScript only. There is no server: data is stored in the browser (`localStorage`).

## How to run
Open `index.html` in a browser (or serve the folder with any static server, e.g. `python -m http.server`).
You will be redirected to the login page. Sample data is created on the first visit.

## Demo accounts
| Role  | Email             | Password  |
|-------|-------------------|-----------|
| Admin | admin@library.kz  | admin123  |
| Reader| demo@library.kz   | demo1234  |

## Paper copies
The number of free paper copies is counted automatically: a paper booking that is Pending, Confirmed or Borrowed holds one copy,
Returned or Cancelled gives it back. The administrator can still change the number manually (Admin → Books → Edit).
A confirmed/borrowed status cannot be set when no free copy is left.

To reset the data, clear the site data (localStorage) in the browser.

## Pages
| File | Purpose |
|------|---------|
| `login.html`, `register.html`, `forgot.html` | Authentication |
| `index.html` | Home page |
| `pages/catalog.html` | Catalog with search and filters (genre, format, availability); also used for E-books / Paper books |
| `pages/book.html?id=N` | Book details |
| `pages/booking.html?id=N&type=borrow\|reserve` | Borrow / reserve form + confirmation |
| `profile.html` | Profile, edit profile, booking history |
| `admin.html` | Admin panel: dashboard, users, books (add / edit / delete), bookings (change status) |
| `pages/about.html` | About, how it works, FAQ, contacts |

## Structure
```
css/style.css      one stylesheet for all pages
js/data.js         sample data + localStorage tables
js/auth.js         register / login / logout / page protection
js/validation.js   validation helpers
js/main.js         navigation, shared helpers, book cards
js/*.js            one script per page
images/            logo and placeholder covers (SVG)
```

## Validation examples (5+ cases)
Empty form, invalid email, password shorter than 8 characters, passwords do not match, email already registered,
wrong password, unknown user, invalid phone, date of birth in the future, booking date in the past,
duplicate active booking, borrowing a paper book with no free copies.

## Placeholders
Book covers, author "photos" and the hero background are placeholders. To use real images put files in `images/books/`
and change the `cover` field in `js/data.js` (or replace the SVG files).
