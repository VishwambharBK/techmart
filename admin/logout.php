<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/admin_auth.php';

// Only allow logout if actually logged in as admin
if (isLoggedIn() && isAdmin()) {
    session_destroy();
    header('Location: login.php');
    exit;
}
?>
