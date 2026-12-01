<?php
/* GET api/stats.php  — dashboard numbers and bookings per month as JSON (administrator only). */
require __DIR__ . '/../includes/bootstrap.php';
require_admin('../');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_out(['ok' => false, 'error' => 'Method not allowed.'], 405);

$byMonth = array_map(fn($r) => ['month' => $r['month'], 'total' => (int)$r['bookings_total'], 'borrows' => (int)$r['borrows'], 'reserves' => (int)$r['reserves']], report_bookings_by_month());
json_out(['ok' => true, 'stats' => dashboard_stats(), 'by_month' => $byMonth, 'updated' => date('H:i:s')]);
