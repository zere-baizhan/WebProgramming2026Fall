<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
require_login('../');
page_header('About — Online Library', '../');
?>
<main id="main">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb"><ol><li><a href="../index.php">Home</a></li><li aria-current="page">About</li></ol></nav>
    <div class="prose" style="padding-bottom:40px">
      <section id="about"><h1 class="page-title">About us</h1>
        <p>Online Library is a catalog of books with search and a simple lending service. Readers can look through paper books and e-books, see whether a book is available, and borrow it or reserve it for a later date.</p>
        <p>This website is a student project made for the Web Programming course (PHP, MySQL, JavaScript, AJAX).</p></section>
      <section id="how"><h2>How it works</h2>
        <ol class="steps">
          <li>Register an account or log in.</li>
          <li>Find a book in the <a class="link" href="catalog.php">catalog</a> using search, filters and sorting.</li>
          <li>Open the book page and press <strong>Borrow now</strong> or <strong>Reserve</strong>.</li>
          <li>Fill in the form and confirm. The librarian will update the status of your booking.</li>
          <li>Follow all your bookings in your <a class="link" href="../profile.php#bookings">profile</a>.</li>
        </ol></section>
      <section id="faq"><h2>FAQ</h2>
        <details><summary>What is the difference between “Borrow” and “Reserve”?</summary><p>“Borrow” starts today. “Reserve” holds the book for a date up to 30 days ahead.</p></details>
        <details><summary>For how long can I keep a book?</summary><p>You choose a loan period of 7, 14, 21 or 28 days in the booking form.</p></details>
        <details><summary>What if all paper copies are taken?</summary><p>You can reserve the book for a later date or read the e-book if one exists.</p></details>
        <details><summary>Can I cancel a booking?</summary><p>Yes. In your profile you can cancel a booking while it is Pending or Confirmed.</p></details>
      </section>
      <section id="contact"><h2>Contact</h2>
        <p>Email: library@example.com<br>Phone: +7 000 000 00 00<br>Address: City, Street 1 (placeholder)</p></section>
    </div>
  </div>
</main>
<?php page_footer('../');
