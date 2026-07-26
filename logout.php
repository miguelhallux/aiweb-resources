<?php
require_once 'config.php';

// Destroy session
session_destroy();

// Clear cookies
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

// Redirect to home with message
setFlash('success', 'You have been logged out successfully.');
header('Location: ' . BASE_URL . '/index.php');
exit;
?>