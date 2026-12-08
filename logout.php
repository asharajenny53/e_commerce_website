<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Logout needs a POST with CSRF token so other sites can't log users out
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    logout_user();
    flash('success', 'You have been logged out.');
}
redirect('login.php');
