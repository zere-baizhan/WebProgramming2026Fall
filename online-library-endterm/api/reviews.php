<?php
/* api/reviews.php
   GET  ?book_id=N&offset=0      -> list of reviews (JSON)
   POST book_id, rating, comment -> add / update the review of the current user (CSRF-protected)
   POST action=delete, id        -> delete own review (administrator: any review) */
require __DIR__ . '/../includes/bootstrap.php';
$user = require_login('../');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $bookId = (int)input('book_id', 'GET');
    $offset = max(0, (int)input('offset', 'GET'));
    if ($bookId < 1 || !get_book($bookId)) json_out(['ok' => false, 'error' => 'Book not found.'], 404);
    $rows = book_reviews($bookId, 50, $offset);
    $sum = book_rating_summary($bookId);
    json_out(['ok' => true, 'summary' => ['count' => (int)$sum['cnt'], 'avg' => $sum['cnt'] ? (float)$sum['avg'] : 0],
              'reviews' => array_map(fn($r) => [
                  'id' => (int)$r['id'], 'rating' => (int)$r['rating'], 'comment' => $r['comment'],
                  'author' => $r['first_name'] . ' ' . mb_substr($r['last_name'], 0, 1) . '.',
                  'date' => fmt_date($r['created_at']), 'mine' => (int)$r['user_id'] === (int)$user['id'],
              ], $rows)]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Method not allowed.'], 405);
require_csrf();

if (input('action') === 'delete') {
    $id = (int)input('id');
    if (!delete_review($id, (int)$user['id'], $user['role'] === 'admin')) json_out(['ok' => false, 'error' => 'Review not found or not yours.'], 404);
    log_action('review_delete', 'Review #' . $id . ' deleted');
    json_out(['ok' => true]);
}

$bookId = (int)input('book_id');
$comment = input('comment');
$errors = [];
if ($bookId < 1 || !get_book($bookId)) json_out(['ok' => false, 'error' => 'Book not found.'], 404);
if ($m = v_int(input('rating'), 'Rating', 1, 5)) $errors['rating'] = $m;
if ($comment === '') $errors['comment'] = 'Comment is required.';
elseif (mb_strlen($comment) < 5) $errors['comment'] = 'Comment must have at least 5 characters.';
elseif (mb_strlen($comment) > 500) $errors['comment'] = 'Comment must have 500 characters or fewer.';
if ($errors) json_out(['ok' => false, 'error' => 'Please correct the highlighted fields.', 'errors' => $errors], 422);

save_review($bookId, (int)$user['id'], (int)input('rating'), $comment);
log_action('review_save', 'Review for book #' . $bookId);
$sum = book_rating_summary($bookId);
json_out(['ok' => true, 'message' => 'Thank you! Your feedback was saved.', 'summary' => ['count' => (int)$sum['cnt'], 'avg' => (float)$sum['avg']]]);
