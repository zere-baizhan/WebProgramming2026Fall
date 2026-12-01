<?php
/* layout.php — shared header, navigation, footer and reusable HTML blocks (cards, rows, badges). */

const USER_ICON = '<svg viewBox="0 0 48 48" aria-hidden="true" focusable="false"><circle cx="24" cy="24" r="21" fill="none" stroke="currentColor" stroke-width="3"/><circle cx="24" cy="19" r="7" fill="none" stroke="currentColor" stroke-width="3"/><path d="M10 39c2-8 8-11 14-11s12 3 14 11" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>';

/**
 * Prints <html> ... <main-opening>. $opts:
 *   'nav' => null  — simple header without the menu (login, register, error pages)
 *   'body_class'   — optional class on <body>
 */
function page_header(string $title, string $root = '', array $opts = []): void
{
    $user = current_user();
    $withNav = !array_key_exists('nav', $opts) || $opts['nav'] !== null;
    $here = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $format = $_GET['format'] ?? '';
    $desc = $opts['description'] ?? 'Online Library — catalog of books, search, borrowing and reservation.';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<link rel="icon" href="<?= e($root) ?>images/logo.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400&amp;display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e($root) ?>css/style.css">
</head>
<body data-root="<?= e($root) ?>" class="<?= e($opts['body_class'] ?? '') ?>">
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
  <div class="header-inner">
    <a class="logo" href="<?= e($root) ?>index.php"><img src="<?= e($root) ?>images/logo.svg" alt="" width="30" height="30"><span>Online Library</span></a>
<?php if ($withNav && $user): ?>
    <button class="nav-toggle" type="button" aria-label="Menu" aria-expanded="false" aria-controls="site-nav"><span></span><span></span><span></span></button>
    <nav id="site-nav" class="site-nav" aria-label="Main navigation">
      <ul>
<?php
        $items = [
            ['HOME', 'index.php', $here === 'index.php'],
            ['CATALOG', 'pages/catalog.php', $here === 'catalog.php' && $format === ''],
            ['E-BOOKS', 'pages/catalog.php?format=ebook', $here === 'catalog.php' && $format === 'ebook'],
            ['PAPER BOOKS', 'pages/catalog.php?format=paper', $here === 'catalog.php' && $format === 'paper'],
            ['ABOUT', 'pages/about.php', $here === 'about.php'],
        ];
        if ($user['role'] === 'admin') $items[] = ['ADMIN', 'admin.php', in_array($here, ['admin.php', 'admin_book.php'], true)];
        foreach ($items as [$label, $href, $active]): ?>
        <li><a href="<?= e($root . $href) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= $label ?></a></li>
<?php   endforeach; ?>
      </ul>
      <div class="nav-user">
        <a class="user-link" href="<?= e($root) ?>profile.php" title="My profile"><span class="visually-hidden">My profile:</span><?= USER_ICON ?><span class="user-name"><?= e($user['first_name']) ?></span></a>
        <form class="logout-form" method="post" action="<?= e($root) ?>logout.php"><?= csrf_field() ?><button class="btn-logout" type="submit">LOGOUT</button></form>
      </div>
    </nav>
<?php endif; ?>
  </div>
</header>
<?php
    $flash = take_flash();
    if ($flash): ?>
<div class="flash flash-<?= e($flash['t']) ?>" role="status"><?= e($flash['m']) ?></div>
<?php endif;
}

/** Prints the footer and the script tags. $scripts: file names from js/ (main.js and validation.js are always loaded). */
function page_footer(string $root = '', array $scripts = []): void
{
    ?>
<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-col"><h2>Explore</h2><ul>
      <li><a href="<?= e($root) ?>pages/about.php#about">About Us</a></li>
      <li><a href="<?= e($root) ?>pages/about.php#how">How It Works</a></li>
      <li><a href="<?= e($root) ?>pages/catalog.php">Catalog</a></li>
    </ul></div>
    <div class="footer-col"><h2>Help</h2><ul>
      <li><a href="<?= e($root) ?>pages/about.php#faq">FAQ</a></li>
      <li><a href="<?= e($root) ?>pages/about.php#contact">Contact</a></li>
      <li><a href="<?= e($root) ?>profile.php#bookings">My Bookings</a></li>
    </ul></div>
    <div class="footer-col"><h2>Find Us</h2><div class="social">
      <a href="https://www.instagram.com/" target="_blank" rel="noopener" aria-label="Instagram"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="6" fill="currentColor"/><circle cx="12" cy="12" r="4.6" fill="none" stroke="#14213d" stroke-width="2"/><circle cx="17.5" cy="6.5" r="1.3" fill="#14213d"/></svg></a>
      <a href="https://web.telegram.org/" target="_blank" rel="noopener" aria-label="Telegram"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="11" fill="currentColor"/><path d="M5.5 11.8l11.6-4.5c.5-.2 1 .1.8.9l-2 9.3c-.1.6-.5.8-1 .5l-3-2.2-1.4 1.4c-.2.2-.3.3-.6.3l.2-3.1 5.6-5c.2-.2-.1-.3-.4-.1l-6.9 4.4-3-.9c-.6-.2-.6-.6.1-.9z" fill="#14213d"/></svg></a>
      <a href="https://www.facebook.com/" target="_blank" rel="noopener" aria-label="Facebook"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="11" fill="currentColor"/><path d="M13.2 19v-6.2h2.1l.4-2.5h-2.5V8.7c0-.7.3-1.2 1.3-1.2h1.3V5.3c-.2 0-1-.1-1.9-.1-1.9 0-3.2 1.2-3.2 3.3v1.8H8.6v2.5h2.1V19z" fill="#14213d"/></svg></a>
    </div></div>
    <div class="footer-brand">Online Library</div>
  </div>
  <p class="copyright">© 2026 Student Project</p>
</footer>
<script src="<?= e($root) ?>js/main.js"></script>
<script src="<?= e($root) ?>js/validation.js"></script>
<?php foreach ($scripts as $s): ?>
<script src="<?= e($root . 'js/' . $s) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}

/* ---------- reusable blocks ---------- */

function cover_url(array $b, string $root): string
{
    return $root . 'images/books/' . rawurlencode($b['cover'] ?: 'default.svg');
}

function book_url(int $id, string $root): string
{
    return $root . 'pages/book.php?id=' . $id;
}

function status_badge(string $status): string
{
    return '<span class="badge badge-' . e(strtolower($status)) . '">' . e($status) . '</span>';
}

function availability_tag(array $b): string
{
    $ok = book_is_available($b);
    return '<span class="tag ' . ($ok ? 'tag-ok' : 'tag-warn') . '">' . ($ok ? 'Available' : 'Reserve only') . '</span>';
}

function render_book_card(array $b, string $root): string
{
    $url = e(book_url((int)$b['id'], $root));
    return '<article class="book-card">'
        . '<a href="' . $url . '" aria-label="' . e($b['title']) . ' — view details"><img class="cover" src="' . e(cover_url($b, $root)) . '" alt="Cover of ' . e($b['title']) . '" loading="lazy"></a>'
        . '<div class="info"><h3>' . e($b['title']) . '</h3>'
        . '<span class="meta">' . e($b['author']) . '<br>' . e(book_format_label($b)) . '</span>'
        . '<span class="rating"><span class="star">★</span> ' . e(rating_text($b['rating'], $b['reviews_count'])) . '</span>'
        . '<div class="card-foot">' . availability_tag($b) . '<a class="btn btn-small" href="' . $url . '">details</a></div></div></article>';
}

function render_book_row(array $b, string $root): string
{
    $url = e(book_url((int)$b['id'], $root));
    return '<li class="book-row">'
        . '<a href="' . $url . '" tabindex="-1" aria-hidden="true"><img src="' . e(cover_url($b, $root)) . '" alt="" loading="lazy"></a>'
        . '<div><h2><a href="' . $url . '">' . e($b['title']) . '</a></h2>'
        . '<p class="meta">' . e($b['author']) . '</p>'
        . '<p class="meta">' . e(book_format_label($b)) . ' &nbsp; <span class="star">★</span> ' . e(rating_text($b['rating'], $b['reviews_count'])) . ' &nbsp; ' . availability_tag($b) . '</p>'
        . '<p class="desc">' . e($b['description']) . '</p></div>'
        . '<div class="row-action"><a class="btn" href="' . $url . '">VIEW DETAILS</a></div></li>';
}

/** Pagination links (works without JavaScript). $query: current filters as array. */
function render_pagination(int $page, int $pages, array $query, string $base): string
{
    if ($pages <= 1) return '';
    $link = function (int $p, string $label, bool $current = false, bool $disabled = false) use ($query, $base) {
        if ($disabled) return '<li><span class="page-link disabled">' . $label . '</span></li>';
        $q = array_filter($query, fn($v) => $v !== '' && $v !== null);
        $q['page'] = $p;
        return '<li><a class="page-link' . ($current ? ' current' : '') . '" href="' . e($base . '?' . http_build_query($q)) . '" data-page="' . $p . '"'
            . ($current ? ' aria-current="page"' : '') . '>' . $label . '</a></li>';
    };
    $html = '<nav class="pagination" aria-label="Pages of the catalog"><ul>';
    $html .= $link($page - 1, '‹ Prev', false, $page <= 1);
    for ($i = 1; $i <= $pages; $i++) $html .= $link($i, (string)$i, $i === $page);
    $html .= $link($page + 1, 'Next ›', false, $page >= $pages);
    return $html . '</ul></nav>';
}

function stars_html(int $n): string
{
    $n = max(0, min(5, $n));
    return str_repeat('★', $n) . '<span style="opacity:.3">' . str_repeat('★', 5 - $n) . '</span>';
}

function user_initials(array $u): string
{
    return mb_strtoupper(mb_substr($u['first_name'], 0, 1) . mb_substr($u['last_name'], 0, 1));
}
