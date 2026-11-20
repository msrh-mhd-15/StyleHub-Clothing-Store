
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "config/database.php";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$errors = [];
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $submittedToken = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $submittedToken)) {
        $errors[] = "Invalid form submission. Please refresh the page and try again.";
    } else {
        $email = strtolower(trim($_POST["email"] ?? ""));
        $password = $_POST["password"] ?? "";

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === "") {
            $errors[] = "Please enter a valid email address and password.";
        } else {
            $stmt = $conn->prepare(
                "SELECT user_id, full_name, email, password_hash
                 FROM users
                 WHERE email = ?
                 LIMIT 1"
            );

            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();

            $loginSuccessful = false;

            if ($stmt->num_rows === 1) {

    // Initialize variables before retrieving database values.
    $userId = 0;
    $fullName = "";
    $storedEmail = "";
    $passwordHash = "";

    $stmt->bind_result(
        $userId,
        $fullName,
        $storedEmail,
        $passwordHash
    );

    $stmt->fetch();

    if (password_verify($password, $passwordHash)) {
        $loginSuccessful = true;
    }
}

            $stmt->close();

            if ($loginSuccessful) {
                // Regenerate the session ID after successful authentication.
                session_regenerate_id(true);

                $_SESSION["user_id"] = $userId;
                $_SESSION["user_name"] = $fullName;
                $_SESSION["user_email"] = $email;

                // Generate a fresh CSRF token after login.
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                header("Location: products.php");
                exit;
            } else {
                $errors[] = "Incorrect email address or password.";
            }
        }
    }
}

require_once "includes/header.php";
?>

<main class="auth-section">
    <div class="auth-card">
        <p class="auth-eyebrow">WELCOME BACK</p>
        <h1>Sign In</h1>
        <p class="auth-description">
            Sign in to your StyleHub account to continue shopping.
        </p>

        <?php if (isset($_GET["registered"])): ?>
            <div class="auth-success">
                Your account has been created successfully. You can now sign in.
            </div>
        <?php endif; ?>

        <?php if (isset($_GET["logged_out"])): ?>
            <div class="auth-success">
                You have successfully signed out.
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="auth-error">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="auth-form">
            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8"); ?>"
            >

            <div class="auth-field">
                <label for="email">Email Address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?php echo htmlspecialchars($email, ENT_QUOTES, "UTF-8"); ?>"
                    placeholder="Enter your email address"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="auth-field">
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

            <button type="submit" class="auth-button">
                Sign In
            </button>
        </form>

        <p class="auth-switch">
            Don't have an account?
            <a href="register.php">Create an Account</a>
        </p>
    </div>
</main>

<?php require_once "includes/footer.php"; ?>
