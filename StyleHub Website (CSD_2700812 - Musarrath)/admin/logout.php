
<?php

// ==========================================
// STYLEHUB ADMIN LOGOUT
// ==========================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Only allow POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed.");
}

// Verify CSRF token
$submittedToken = $_POST["csrf_token"] ?? "";

if (
    empty($_SESSION["admin_csrf_token"]) ||
    !is_string($submittedToken) ||
    !hash_equals($_SESSION["admin_csrf_token"], $submittedToken)
) {
    http_response_code(403);
    exit("Security verification failed. Please try again.");
}

// Remove administrator session data only.
// Do not destroy the entire session because customer
// shopping sessions may use the same PHP session.
unset(
    $_SESSION["admin_id"],
    $_SESSION["admin_name"],
    $_SESSION["admin_email"],
    $_SESSION["admin_csrf_token"],
    $_SESSION["admin_login_csrf"]
);

// Regenerate session ID
session_regenerate_id(true);

// Redirect to admin login
header("Location: login.php");
exit;

