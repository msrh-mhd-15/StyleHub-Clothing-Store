
<?php

// ==========================================
// STYLEHUB ADMIN LOGIN
// ==========================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../config/database.php";

// Redirect if admin is already logged in
if (!empty($_SESSION["admin_id"])) {
    header("Location: dashboard.php");
    exit;
}

// Create CSRF token
if (empty($_SESSION["admin_login_csrf"])) {
    $_SESSION["admin_login_csrf"] = bin2hex(random_bytes(32));
}

$errors = [];
$email = "";

// Process login form
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submittedToken = $_POST["csrf_token"] ?? "";

    $email = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION["admin_login_csrf"], $submittedToken)
    ) {
        $errors[] = "Security verification failed. Please refresh the page.";
    } elseif (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !is_string($password) ||
        $password === ""
    ) {
        $errors[] = "Please enter a valid email address and password.";
    } else {

        $stmt = $conn->prepare(
            "SELECT admin_id, admin_name, email, password_hash
             FROM admins
             WHERE email = ?
             LIMIT 1"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();
        $admin = $result->fetch_assoc();

        $stmt->close();

        if (
            $admin &&
            password_verify($password, $admin["password_hash"])
        ) {

            // Regenerate session ID after successful login
            session_regenerate_id(true);

            // Set separate administrator session values
            $_SESSION["admin_id"] = (int)$admin["admin_id"];
            $_SESSION["admin_name"] = $admin["admin_name"];
            $_SESSION["admin_email"] = $admin["email"];

            // Create fresh CSRF token
            $_SESSION["admin_csrf_token"] = bin2hex(random_bytes(32));

            unset($_SESSION["admin_login_csrf"]);

            header("Location: dashboard.php");
            exit;

        } else {

            $errors[] = "Incorrect administrator email or password.";

        }
    }
}

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Admin Login | StyleHub</title>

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

        .login-card {
            width: 100%;
            max-width: 460px;
            background: #ffffff;
            padding: 45px;
            border-radius: 8px;
            border: 1px solid #eadfe0;
            box-shadow: 0 12px 40px rgba(56, 42, 45, 0.08);
        }

        .brand {
            text-align: center;
            margin-bottom: 35px;
        }

        .brand h1 {
            font-family: "Playfair Display", serif;
            font-size: 36px;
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

        h2 {
            text-align: center;
            font-size: 23px;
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
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        input {
            width: 100%;
            padding: 14px;
            border: 1px solid #ded2d4;
            border-radius: 4px;
            font-family: inherit;
            font-size: 13px;
            outline: none;
        }

        input:focus {
            border-color: #bd737e;
        }

        .login-button {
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

        .login-button:hover {
            background: #a65d69;
        }

        .error-message {
            padding: 13px;
            border-radius: 4px;
            font-size: 12px;
            line-height: 1.6;
            margin-bottom: 20px;
            background: #fff0f0;
            color: #a52d38;
            border: 1px solid #f1c7ca;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 22px;
            color: #a65d69;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
        }

        .footer-note {
            text-align: center;
            font-size: 10px;
            color: #9a898d;
            margin-top: 30px;
        }

        @media (max-width: 480px) {

            .login-card {
                padding: 30px 22px;
            }

        }

    </style>

</head>

<body>

    <div class="login-card">

        <div class="brand">

            <h1>STYLE<span>HUB.</span></h1>

            <p>ADMINISTRATION</p>

        </div>

        <h2>Administrator Login</h2>

        <p class="description">
            Sign in to manage your StyleHub online store.
        </p>


        <?php if (!empty($errors)): ?>

            <div class="error-message">

                <?php foreach ($errors as $error): ?>

                    <p>
                        <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
                    </p>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <form method="POST" action="login.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["admin_login_csrf"], ENT_QUOTES, "UTF-8") ?>"
            >

            <div class="form-group">

                <label for="email">Administrator Email</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= htmlspecialchars($email, ENT_QUOTES, "UTF-8") ?>"
                    placeholder="Enter administrator email"
                    autocomplete="username"
                    required
                >

            </div>


            <div class="form-group">

                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required
                >

            </div>


            <button type="submit" class="login-button">
                SIGN IN
            </button>

        </form>


        <a href="../index.php" class="back-link">
            ← Back to StyleHub Store
        </a>


        <div class="footer-note">
            &copy; <?= date("Y") ?> StyleHub. Admin Access.
        </div>

    </div>

</body>

</html>
