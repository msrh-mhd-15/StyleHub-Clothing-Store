
<?php

// ==========================================
// STYLEHUB - ONE-TIME ADMIN ACCOUNT SETUP
// ==========================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../config/database.php";

// Fixed administrator details
$adminName = "StyleHub Administrator";
$adminEmail = "admin@stylehub.local";

// Generate CSRF token
if (empty($_SESSION["admin_setup_csrf"])) {
    $_SESSION["admin_setup_csrf"] = bin2hex(random_bytes(32));
}

$errors = [];
$setupComplete = false;
$alreadyConfigured = false;

// Check whether an administrator already exists
$countResult = $conn->query(
    "SELECT COUNT(*) AS total FROM admins"
);

$adminCount = (int)$countResult->fetch_assoc()["total"];

if ($adminCount > 0) {
    $alreadyConfigured = true;
}

// Process setup form
if ($_SERVER["REQUEST_METHOD"] === "POST" && !$alreadyConfigured) {

    $submittedToken = $_POST["csrf_token"] ?? "";

    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    // Validate CSRF token
    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION["admin_setup_csrf"], $submittedToken)
    ) {
        $errors[] = "Security verification failed. Please refresh the page.";
    }

    // Validate password
    if (!is_string($password) || strlen($password) < 12) {
        $errors[] = "Password must contain at least 12 characters.";
    }

    // Validate confirmation
    if ($password !== $confirmPassword) {
        $errors[] = "The passwords do not match.";
    }

    if (empty($errors)) {

        // Hash password securely
        $passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        try {

            $stmt = $conn->prepare(
                "INSERT INTO admins
                    (admin_name, email, password_hash)
                 VALUES (?, ?, ?)"
            );

            $stmt->bind_param(
                "sss",
                $adminName,
                $adminEmail,
                $passwordHash
            );

            $stmt->execute();
            $stmt->close();

            $setupComplete = true;

            // Remove setup token
            unset($_SESSION["admin_setup_csrf"]);

        } catch (mysqli_sql_exception $e) {

            // Do not expose database error details
            $errors[] = "Admin account creation failed. Please check the database and try again.";

        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Admin Setup | StyleHub</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Poppins:wght@400;500;600;700&display=swap"
          rel="stylesheet">

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 25px;
            background: #f8f3f2;
            font-family: "Poppins", sans-serif;
            color: #382a2d;
        }

        .setup-card {
            width: 100%;
            max-width: 470px;
            background: #ffffff;
            padding: 45px;
            border-radius: 8px;
            border: 1px solid #eadfe0;
            box-shadow: 0 12px 40px rgba(56, 42, 45, 0.08);
        }

        .brand {
            text-align: center;
            margin-bottom: 30px;
        }

        .brand h1 {
            font-family: "Playfair Display", serif;
            font-size: 34px;
            letter-spacing: -1px;
        }

        .brand h1 span {
            color: #bd737e;
        }

        .brand p {
            font-size: 10px;
            letter-spacing: 3px;
            color: #927f83;
            margin-top: 5px;
        }

        .setup-card h2 {
            font-size: 22px;
            text-align: center;
            margin-bottom: 10px;
        }

        .description {
            text-align: center;
            color: #817276;
            font-size: 13px;
            line-height: 1.7;
            margin-bottom: 28px;
        }

        .form-group {
            margin-bottom: 19px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        input {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #ded2d4;
            border-radius: 4px;
            font-family: inherit;
            font-size: 13px;
            outline: none;
        }

        input:focus {
            border-color: #bd737e;
        }

        input[readonly] {
            background: #f7f3f3;
            color: #75676a;
        }

        .submit-button {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 4px;
            background: #b96f7b;
            color: #ffffff;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 8px;
        }

        .submit-button:hover {
            background: #a65d69;
        }

        .message {
            padding: 13px;
            border-radius: 4px;
            font-size: 12px;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .error {
            background: #fff0f0;
            color: #a52d38;
            border: 1px solid #f1c7ca;
        }

        .success {
            background: #edf8f0;
            color: #246b3b;
            border: 1px solid #c8e7d0;
        }

        .info {
            background: #f7f3f3;
            color: #68595d;
            border: 1px solid #e7dcde;
        }

        .password-note {
            font-size: 11px;
            color: #88797c;
            margin-top: 7px;
        }

        .login-link {
            display: inline-block;
            margin-top: 15px;
            color: #a65d69;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }

        .footer-note {
            text-align: center;
            font-size: 10px;
            color: #9a898d;
            margin-top: 28px;
        }

        @media (max-width: 480px) {

            .setup-card {
                padding: 30px 22px;
            }

        }

    </style>

</head>

<body>

    <div class="setup-card">

        <div class="brand">

            <h1>STYLE<span>HUB.</span></h1>

            <p>ADMINISTRATION</p>

        </div>


        <?php if ($setupComplete): ?>

            <h2>Setup Successful</h2>

            <p class="description">
                Your StyleHub administrator account has been created successfully.
            </p>

            <div class="message success">
                Admin account created successfully.
                Your password has been securely stored.
            </div>

            <div class="message info">
                Your administrator email is:
                <strong><?= htmlspecialchars($adminEmail) ?></strong>
            </div>

            <p class="description">
                The admin login page will be available after the next setup step.
            </p>


        <?php elseif ($alreadyConfigured): ?>

            <h2>Setup Already Completed</h2>

            <div class="message info">
                An administrator account already exists.
                A second account cannot be created through this page.
            </div>

            <p class="description">
                Please use the administrator login page.
            </p>


        <?php else: ?>

            <h2>Create Admin Account</h2>

            <p class="description">
                Complete the initial setup to activate your StyleHub administration account.
            </p>


            <?php if (!empty($errors)): ?>

                <div class="message error">

                    <?php foreach ($errors as $error): ?>

                        <p>
                            <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
                        </p>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>


            <form method="POST" action="setup.php">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION["admin_setup_csrf"], ENT_QUOTES, "UTF-8") ?>"
                >


                <div class="form-group">

                    <label>Administrator Name</label>

                    <input
                        type="text"
                        value="<?= htmlspecialchars($adminName) ?>"
                        readonly
                    >

                </div>


                <div class="form-group">

                    <label>Administrator Email</label>

                    <input
                        type="email"
                        value="<?= htmlspecialchars($adminEmail) ?>"
                        readonly
                    >

                </div>


                <div class="form-group">

                    <label for="password">Choose Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        minlength="12"
                        autocomplete="new-password"
                        required
                    >

                    <p class="password-note">
                        Use at least 12 characters. Choose a strong, unique password.
                    </p>

                </div>


                <div class="form-group">

                    <label for="confirm_password">
                        Confirm Password
                    </label>

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        placeholder="Re-enter your password"
                        minlength="12"
                        autocomplete="new-password"
                        required
                    >

                </div>


                <button type="submit" class="submit-button">
                    CREATE ADMIN ACCOUNT
                </button>

            </form>

        <?php endif; ?>


        <div class="footer-note">
            &copy; <?= date("Y") ?> StyleHub. Admin Access.
        </div>

    </div>

</body>

</html>

<?php
$conn->close();
?>
