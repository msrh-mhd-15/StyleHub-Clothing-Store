
<?php

// ==========================================
// STYLEHUB ADMIN - ADMIN PROFILE
// ==========================================

require_once "auth.php";
require_once "../config/database.php";

if (empty($_SESSION["admin_csrf_token"])) {
    $_SESSION["admin_csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["admin_csrf_token"];
$adminId = (int)($_SESSION["admin_id"] ?? 0);
// Fixed online profile picture for the StyleHub administrator.
$adminProfileImage = "https://media.istockphoto.com/id/1386179512/photo/computer-hacker-stealing-data-from-a-laptop.jpg?s=612x612&w=0&k=20&c=uaPBMvpmnqgulWYWnHqgEqec3OWwwCjv7k9D_VAeDV0=";

$errors = [];
$successMessage = "";

function profileEscape($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

// ==========================================
// LOAD ADMIN PROFILE
// ==========================================

function loadAdminProfile($conn, $adminId) {

    $stmt = $conn->prepare(
        "SELECT admin_id, admin_name, email, created_at
         FROM admins
         WHERE admin_id = ?
         LIMIT 1"
    );

    $stmt->bind_param("i", $adminId);
    $stmt->execute();

    $profile = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    return $profile;
}

$admin = loadAdminProfile($conn, $adminId);

if (!$admin) {
    http_response_code(404);
    exit("Administrator account not found.");
}

// ==========================================
// PROCESS PROFILE FORMS
// ==========================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submittedToken = $_POST["csrf_token"] ?? "";

    if (
        !is_string($submittedToken) ||
        !hash_equals($csrfToken, $submittedToken)
    ) {

        $errors[] = "Security verification failed. Please refresh the page.";

    } else {

        // ======================================
        // UPDATE ADMIN NAME AND EMAIL
        // ======================================

        if (isset($_POST["update_profile"])) {

            $adminName = trim($_POST["admin_name"] ?? "");
            $email = strtolower(trim($_POST["email"] ?? ""));

            if ($adminName === "" || strlen($adminName) > 100) {
                $errors[] = "Enter a valid administrator name (maximum 100 characters).";
            }

            if (
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                strlen($email) > 255
            ) {
                $errors[] = "Enter a valid email address.";
            }

            if (empty($errors)) {

                // Check whether another admin record uses this email.
                $checkStmt = $conn->prepare(
                    "SELECT admin_id
                     FROM admins
                     WHERE email = ?
                     AND admin_id != ?
                     LIMIT 1"
                );

                $checkStmt->bind_param("si", $email, $adminId);
                $checkStmt->execute();

                $emailExists = $checkStmt->get_result()->num_rows > 0;

                $checkStmt->close();

                if ($emailExists) {

                    $errors[] = "This email address is already in use.";

                } else {

                    $updateStmt = $conn->prepare(
                        "UPDATE admins
                         SET admin_name = ?, email = ?
                         WHERE admin_id = ?"
                    );

                    $updateStmt->bind_param(
                        "ssi",
                        $adminName,
                        $email,
                        $adminId
                    );

                    $updateStmt->execute();
                    $updateStmt->close();

                    $_SESSION["admin_name"] = $adminName;
                    $_SESSION["admin_email"] = $email;

                    $successMessage = "Administrator profile updated successfully.";

                    $admin = loadAdminProfile($conn, $adminId);
                }
            }
        }

        // ======================================
        // CHANGE ADMIN PASSWORD
        // ======================================

        elseif (isset($_POST["change_password"])) {

            $currentPassword = $_POST["current_password"] ?? "";
            $newPassword = $_POST["new_password"] ?? "";
            $confirmPassword = $_POST["confirm_password"] ?? "";

            if (
                $currentPassword === "" ||
                $newPassword === "" ||
                $confirmPassword === ""
            ) {

                $errors[] = "Complete all password fields.";

            } elseif (strlen($newPassword) < 10) {

                $errors[] = "Your new password must contain at least 10 characters.";

            } elseif ($newPassword !== $confirmPassword) {

                $errors[] = "The new password and confirmation do not match.";

            } elseif ($currentPassword === $newPassword) {

                $errors[] = "Your new password must be different from the current password.";

            }

            if (empty($errors)) {

                // Retrieve the current password hash.
                $passwordStmt = $conn->prepare(
                    "SELECT password_hash
                     FROM admins
                     WHERE admin_id = ?
                     LIMIT 1"
                );

                $passwordStmt->bind_param("i", $adminId);
                $passwordStmt->execute();

                $passwordData = $passwordStmt->get_result()->fetch_assoc();

                $passwordStmt->close();

                if (
                    !$passwordData ||
                    !password_verify(
                        $currentPassword,
                        $passwordData["password_hash"]
                    )
                ) {

                    $errors[] = "Your current password is incorrect.";

                } else {

                    $newPasswordHash = password_hash(
                        $newPassword,
                        PASSWORD_DEFAULT
                    );

                    $changeStmt = $conn->prepare(
                        "UPDATE admins
                         SET password_hash = ?
                         WHERE admin_id = ?"
                    );

                    $changeStmt->bind_param(
                        "si",
                        $newPasswordHash,
                        $adminId
                    );

                    $changeStmt->execute();
                    $changeStmt->close();

                    // Regenerate the session ID after password change.
                    session_regenerate_id(true);

                    // Generate a fresh CSRF token.
                    $_SESSION["admin_csrf_token"] = bin2hex(random_bytes(32));

                    $csrfToken = $_SESSION["admin_csrf_token"];

                    $successMessage = "Your administrator password has been changed successfully.";
                }
            }
        }
    }
}

// Refresh profile data after a successful update.
$admin = loadAdminProfile($conn, $adminId);

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Profile | StyleHub</title>

    <!-- SHARED ADMIN STYLESHEET -->
    <link rel="stylesheet" href="assets/admin.css">

    <!-- ADMIN PROFILE STYLESHEET -->
    <link rel="stylesheet" href="assets/profile.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Poppins:wght@400;500;600;700&display=swap"
          rel="stylesheet">

</head>

<body>

<?php

$activePage = "profile";
include "includes/sidebar.php";

?>

<main class="admin-content">

    <section class="page-heading">

        <span class="eyebrow">ACCOUNT SETTINGS</span>

        <h1>Admin Profile</h1>

        <p>
            Manage your administrator information and account security.
        </p>

    </section>


    <!-- ALERTS -->

    <?php if ($successMessage !== ""): ?>

        <div class="profile-alert success-alert">
            <?= profileEscape($successMessage) ?>
        </div>

    <?php endif; ?>


    <?php if (!empty($errors)): ?>

        <div class="profile-alert error-alert">

            <?php foreach ($errors as $error): ?>

                <p><?= profileEscape($error) ?></p>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>


    <!-- ACCOUNT OVERVIEW -->

    <section class="profile-overview">

       <img
    src="<?= profileEscape($adminProfileImage) ?>"
    alt="StyleHub Administrator"
    class="profile-avatar"
>

            <h2><?= profileEscape($admin["admin_name"]) ?></h2>


        </div>

    </section>


    <!-- PROFILE INFORMATION -->

    <section class="profile-panel">

        <div class="profile-panel-heading">

            <div>

                <h2>Personal Information</h2>

                <p>Update your administrator name and email address.</p>

            </div>

        </div>


        <form method="POST" action="profile.php" class="profile-form">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= profileEscape($csrfToken) ?>"
            >


            <div class="profile-form-grid">

                <div class="profile-form-group">

                    <label for="admin_name">Administrator Name</label>

                    <input
                        type="text"
                        id="admin_name"
                        name="admin_name"
                        maxlength="100"
                        value="<?= profileEscape($admin["admin_name"]) ?>"
                        required
                    >

                </div>


                <div class="profile-form-group">

                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        maxlength="255"
                        value="<?= profileEscape($admin["email"]) ?>"
                        required
                    >

                </div>

            </div>


            <div class="profile-form-actions">

                <button type="submit" name="update_profile">
                    SAVE PROFILE
                </button>

            </div>

        </form>

    </section>


    <!-- PASSWORD SECURITY -->

    <section class="profile-panel">

        <div class="profile-panel-heading">

            <div>

                <h2>Change Password</h2>

                <p>
                    Verify your current password before choosing a new one.
                </p>

            </div>

        </div>


        <form method="POST" action="profile.php" class="profile-form">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= profileEscape($csrfToken) ?>"
            >


            <div class="profile-form-grid">

                <div class="profile-form-group full-width">

                    <label for="current_password">Current Password</label>

                    <input
                        type="password"
                        id="current_password"
                        name="current_password"
                        autocomplete="current-password"
                        required
                    >

                </div>


                <div class="profile-form-group">

                    <label for="new_password">New Password</label>

                    <input
                        type="password"
                        id="new_password"
                        name="new_password"
                        minlength="10"
                        autocomplete="new-password"
                        required
                    >

                    <small>Use at least 10 characters.</small>

                </div>


                <div class="profile-form-group">

                    <label for="confirm_password">Confirm New Password</label>

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        minlength="10"
                        autocomplete="new-password"
                        required
                    >

                </div>

            </div>


            <div class="profile-form-actions">

                <button type="submit" name="change_password">
                    CHANGE PASSWORD
                </button>

            </div>

        </form>

    </section>


    <!-- ACCOUNT INFORMATION -->

    <section class="profile-panel account-info-panel">

        <div class="profile-panel-heading">

            <div>

                <h2>Account Information</h2>

                <p>Basic information about your administrator account.</p>

            </div>

        </div>


        <div class="account-info-row">

            <span>Administrator ID</span>

            <strong>#<?= (int)$admin["admin_id"] ?></strong>

        </div>


        <div class="account-info-row">

            <span>Account Created</span>

            <strong>
                <?= profileEscape(date(
                    "d M Y",
                    strtotime($admin["created_at"])
                )) ?>
            </strong>

        </div>


        <div class="account-info-row">

            <span>Account Type</span>

            <strong>Administrator</strong>

        </div>

    </section>


    <footer class="profile-footer">

        &copy; <?= date("Y") ?> StyleHub. Administration Panel.

    </footer>

</main>

</body>
</html>
