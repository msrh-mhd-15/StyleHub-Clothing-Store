
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "config/database.php";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$errors = [];
$fullName = "";
$email = "";
$phone = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $submittedToken = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $submittedToken)) {
        $errors[] = "Invalid form submission. Please refresh the page and try again.";
    } else {
        $fullName = trim($_POST["full_name"] ?? "");
        $email = strtolower(trim($_POST["email"] ?? ""));
        $phone = trim($_POST["phone"] ?? "");
        $password = $_POST["password"] ?? "";
        $confirmPassword = $_POST["confirm_password"] ?? "";

        if ($fullName === "") {
            $errors[] = "Please enter your full name.";
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid email address.";
        }

        if ($password === "" || strlen($password) < 8) {
            $errors[] = "Your password must contain at least 8 characters.";
        }

        if ($password !== $confirmPassword) {
            $errors[] = "The passwords do not match.";
        }

        if (empty($errors)) {
            // Check whether this email is already registered.
            $checkStmt = $conn->prepare(
                "SELECT user_id FROM users WHERE email = ? LIMIT 1"
            );
            $checkStmt->bind_param("s", $email);
            $checkStmt->execute();
            $checkStmt->store_result();

            $emailExists = ($checkStmt->num_rows > 0);
            $checkStmt->close();

            if ($emailExists) {
                $errors[] = "An account with this email address already exists.";
            } else {
                // Hash the password before storing it.
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $insertStmt = $conn->prepare(
                    "INSERT INTO users (full_name, email, password_hash, phone)
                     VALUES (?, ?, ?, ?)"
                );

                $insertStmt->bind_param(
                    "ssss",
                    $fullName,
                    $email,
                    $passwordHash,
                    $phone
                );

                if ($insertStmt->execute()) {
                    $insertStmt->close();

                    header("Location: login.php?registered=1");
                    exit;
                } else {
                    $errors[] = "Registration failed. Please try again.";
                    $insertStmt->close();
                }
            }
        }
    }
}

require_once "includes/header.php";
?>

<main class="auth-section">
    <div class="auth-card">
        <p class="auth-eyebrow">WELCOME TO STYLEHUB</p>
        <h1>Create Your Account</h1>
        <p class="auth-description">
            Register to manage your profile and make shopping easier.
        </p>

        <?php if (!empty($errors)): ?>
            <div class="auth-error">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" class="auth-form">
            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8"); ?>"
            >

            <div class="auth-field">
                <label for="full_name">Full Name</label>
                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    value="<?php echo htmlspecialchars($fullName, ENT_QUOTES, "UTF-8"); ?>"
                    placeholder="Enter your full name"
                    autocomplete="name"
                    required
                >
            </div>

            <div class="auth-field">
                <label for="email">Email Address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?php echo htmlspecialchars($email, ENT_QUOTES, "UTF-8"); ?>"
                    placeholder="example@email.com"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="auth-field">
                <label for="phone">Phone Number <span>(Optional)</span></label>
                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    value="<?php echo htmlspecialchars($phone, ENT_QUOTES, "UTF-8"); ?>"
                    placeholder="Enter your phone number"
                    autocomplete="tel"
                >
            </div>

            <div class="auth-field">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="At least 8 characters"
                    autocomplete="new-password"
                    minlength="8"
                    required
                >
            </div>

            <div class="auth-field">
                <label for="confirm_password">Confirm Password</label>
                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Enter your password again"
                    autocomplete="new-password"
                    required
                >
            </div>

            <button type="submit" class="auth-button">
                Create Account
            </button>
        </form>

        <p class="auth-switch">
            Already have an account?
            <a href="login.php">Sign In</a>
        </p>
    </div>
</main>

<?php require_once "includes/footer.php"; ?>
