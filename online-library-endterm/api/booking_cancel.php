<?php
/* POST api/booking_cancel.php  id=N  — a reader cancels HIS OWN pending/confirmed booking. */
require __DIR__ . '/../includes/bootstrap.php';
$user = require_login('../');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Method not allowed.'], 405);
require_csrf();

$id = (int)input('id');
$res = cancel_own_booking($id, (int)$user['id']);       // checks ownership and status on the server
if (!$res['ok']) json_out(['ok' => false, 'error' => $res['message']], 403);
log_action('booking_cancel', 'Booking #' . $id . ' cancelled');
json_out(['ok' => true, 'message' => 'Booking #' . $id . ' cancelled.', 'status' => 'Cancelled']);
