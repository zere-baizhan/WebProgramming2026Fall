<?php
require __DIR__ . '/includes/bootstrap.php';

// logout is a POST request with a CSRF token, so another site cannot log the user out by a hidden link
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
require_csrf();
if (current_user()) log_action('logout', 'User logged out');
logout_user();
session_start();                       // new empty session for the flash message
flash('You have been logged out.');
redirect('login.php');
