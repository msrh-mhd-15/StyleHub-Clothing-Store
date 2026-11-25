
<?php

// ==========================================
// STYLEHUB ADMIN AUTHENTICATION GUARD
// ==========================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Only a valid admin session can access protected pages
if (
    empty($_SESSION["admin_id"]) ||
    empty($_SESSION["admin_name"]) ||
    empty($_SESSION["admin_email"])
) {
    header("Location: login.php");
    exit;
}
