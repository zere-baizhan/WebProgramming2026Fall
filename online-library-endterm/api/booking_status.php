<?php
/* POST api/booking_status.php  id=N&status=Confirmed  — administrator changes a booking status. */
require __DIR__ . '/../includes/bootstrap.php';
require_admin('../');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Method not allowed.'], 405);
require_csrf();

$id = (int)input('id');
$status = input('status');
if ($id < 1 || !in_array($status, BOOKING_STATUSES, true)) json_out(['ok' => false, 'error' => 'Invalid booking or status.'], 400);

$res = set_booking_status($id, $status);
if (!$res['ok']) json_out(['ok' => false, 'error' => $res['message']], 409);
log_action('booking_status', 'Booking #' . $id . ' -> ' . $status);
json_out(['ok' => true, 'message' => 'Status of #' . $id . ' changed to ' . $status, 'status' => $status, 'stats' => dashboard_stats()]);
