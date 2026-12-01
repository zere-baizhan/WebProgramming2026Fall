<?php
/* GET api/books.php?q=&genre=&format=&avail=&sort=&page=  — books as JSON (used by the catalog without page reload). */
require __DIR__ . '/../includes/bootstrap.php';
require_login('../');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_out(['ok' => false, 'error' => 'Method not allowed.'], 405);

$filters = [
    'q'      => mb_substr(input('q', 'GET'), 0, 100),
    'genre'  => input('genre', 'GET'),
    'format' => in_array(input('format', 'GET'), ['ebook', 'paper'], true) ? input('format', 'GET') : '',
    'avail'  => input('avail', 'GET') === 'available' ? 'available' : '',
    'sort'   => in_array(input('sort', 'GET'), ['rating', 'title', 'year', 'newest'], true) ? input('sort', 'GET') : 'rating',
];
$page = (int)input('page', 'GET');
if (isset($_GET['page']) && !preg_match('/^\d+$/', (string)$_GET['page'])) json_out(['ok' => false, 'error' => 'Invalid page number.'], 400);

$result = search_books($filters, max(1, $page));
$items = array_map(fn($b) => [
    'id'          => (int)$b['id'],
    'title'       => $b['title'],
    'author'      => $b['author'],
    'genres'      => $b['genres'],
    'format'      => book_format_label($b),
    'rating'      => rating_text($b['rating'], $b['reviews_count']),
    'available'   => book_is_available($b),
    'description' => $b['description'],
    'cover'       => 'images/books/' . ($b['cover'] ?: 'default.svg'),
    'url'         => 'pages/book.php?id=' . (int)$b['id'],
], $result['items']);

json_out(['ok' => true, 'total' => $result['total'], 'page' => $result['page'], 'pages' => $result['pages'], 'items' => $items]);
