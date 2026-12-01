<?php
/* GET api/check_email.php?email=...  — is this email still free? (live check on the registration form) */
require __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_out(['ok' => false, 'error' => 'Method not allowed.'], 405);

$email = input('email', 'GET');
if ($m = v_email($email)) json_out(['ok' => true, 'valid' => false, 'available' => false, 'message' => $m]);
$taken = email_taken($email);
json_out(['ok' => true, 'valid' => true, 'available' => !$taken, 'message' => $taken ? 'An account with this email already exists.' : 'This email is free.']);
