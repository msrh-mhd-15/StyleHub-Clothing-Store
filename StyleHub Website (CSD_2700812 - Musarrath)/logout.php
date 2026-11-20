
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit;
}

$submittedToken = $_POST["csrf_token"] ?? "";

if (
    empty($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $submittedToken)
) {
    header("Location: login.php");
    exit;
}

// Remove only the user's login information.
unset(
    $_SESSION["user_id"],
    $_SESSION["user_name"],
    $_SESSION["user_email"]
);

// Keep the cart, but refresh the session security token.
session_regenerate_id(true);
$_SESSION["csrf_token"] = bin2hex(random_bytes(32));

header("Location: login.php?logged_out=1");
exit;
