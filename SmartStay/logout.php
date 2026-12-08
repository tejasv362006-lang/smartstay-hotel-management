<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';

// Logout is POST + CSRF so other sites cannot log users out via a link/image.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    logout_user();
    session_start();
    flash('success', 'You have been logged out.');
}
redirect('login.php');
