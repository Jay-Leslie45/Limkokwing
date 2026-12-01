<?php
require_once __DIR__ . '/includes/auth.php';

// Clear all session data, expire the cookie, then destroy the session
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

// Start a fresh session just to carry the confirmation message
session_start();
flash('success', 'You have been logged out successfully.');
header('Location: login.php');
exit;
