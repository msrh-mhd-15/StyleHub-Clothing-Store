
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "config/database.php";

// Only logged-in customers can access this page.
if (empty($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$errors = [];
$successMessage = "";

// Default form values.
$fullName = "";
$email = "";
$phone = "";
$profileImage = "";

// Handle profile update and image upload.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submittedToken = $_POST["csrf_token"] ?? "";

    if (
        empty($_SESSION["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $submittedToken)
    ) {
        $errors[] = "Invalid form submission. Please refresh the page and try again.";

    } else {

        $fullName = trim($_POST["full_name"] ?? "");
        $email = strtolower(trim($_POST["email"] ?? ""));
        $phone = trim($_POST["phone"] ?? "");

        if ($fullName === "") {
            $errors[] = "Please enter your full name.";
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid email address.";
        }

        // Check whether another customer uses this email.
        if (empty($errors)) {

            $checkStmt = $conn->prepare(
                "SELECT user_id
                 FROM users
                 WHERE email = ? AND user_id != ?
                 LIMIT 1"
            );

            $checkStmt->bind_param("si", $email, $userId);
            $checkStmt->execute();
            $checkStmt->store_result();

            if ($checkStmt->num_rows > 0) {
                $errors[] = "This email address is already used by another account.";
            }

            $checkStmt->close();
        }

        // Process an optional profile picture.
        $newImagePath = null;
        $uploadedFilePath = null;

        if (
            empty($errors) &&
            isset($_FILES["profile_image"]) &&
            $_FILES["profile_image"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {

            $file = $_FILES["profile_image"];

            if ($file["error"] !== UPLOAD_ERR_OK) {
                $errors[] = "The image upload failed. Please try again.";

            } elseif ($file["size"] > 2 * 1024 * 1024) {
                $errors[] = "The profile picture must be smaller than 2 MB.";

            } else {

                $allowedTypes = [
                    "image/jpeg" => "jpg",
                    "image/png"  => "png",
                    "image/webp" => "webp"
                ];

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($file["tmp_name"]);

                $imageInfo = @getimagesize($file["tmp_name"]);

                if (
                    !isset($allowedTypes[$mimeType]) ||
                    $imageInfo === false ||
                    $imageInfo["mime"] !== $mimeType
                ) {
                    $errors[] = "Please upload a valid JPG, PNG or WebP image.";

                } else {

                    $uploadDirectory = __DIR__ . "/assets/images/profiles/";

                    if (!is_dir($uploadDirectory)) {
                        $errors[] = "The profile image folder could not be found.";

                    } elseif (!is_writable($uploadDirectory)) {
                        $errors[] = "The profile image folder is not writable.";

                    } else {

                        $fileName = bin2hex(random_bytes(16))
                            . "." . $allowedTypes[$mimeType];

                        $destination = $uploadDirectory . $fileName;

                        if (move_uploaded_file($file["tmp_name"], $destination)) {

                            $newImagePath = "assets/images/profiles/" . $fileName;
                            $uploadedFilePath = $destination;

                        } else {
                            $errors[] = "Unable to save the uploaded image.";
                        }
                    }
                }
            }
        }

        // Update customer details in the database.
        if (empty($errors)) {

            if ($newImagePath !== null) {

                $updateStmt = $conn->prepare(
                    "UPDATE users
                     SET full_name = ?, email = ?, phone = ?, profile_image = ?
                     WHERE user_id = ?"
                );

                $updateStmt->bind_param(
                    "ssssi",
                    $fullName,
                    $email,
                    $phone,
                    $newImagePath,
                    $userId
                );

            } else {

                $updateStmt = $conn->prepare(
                    "UPDATE users
                     SET full_name = ?, email = ?, phone = ?
                     WHERE user_id = ?"
                );

                $updateStmt->bind_param(
                    "sssi",
                    $fullName,
                    $email,
                    $phone,
                    $userId
                );
            }

            if ($updateStmt->execute()) {

                $_SESSION["user_name"] = $fullName;
                $_SESSION["user_email"] = $email;

                $successMessage = "Your profile has been updated successfully.";

                // Remove the old image only after the database update succeeds.
                if ($newImagePath !== null) {

                    $oldImageStmt = $conn->prepare(
                        "SELECT profile_image
                         FROM users
                         WHERE user_id = ?
                         LIMIT 1"
                    );

                    // The new path is already saved. The old path is
                    // retrieved separately below only if needed.
                    $oldImageStmt->close();
                }

            } else {

                $errors[] = "Unable to update your profile. Please try again.";

                // Remove the new file if the database update failed.
                if ($uploadedFilePath && file_exists($uploadedFilePath)) {
                    unlink($uploadedFilePath);
                }
            }

            $updateStmt->close();
        }
    }
}

// Load the latest customer information.
$stmt = $conn->prepare(
    "SELECT full_name, email, phone, profile_image
     FROM users
     WHERE user_id = ?
     LIMIT 1"
);

$stmt->bind_param("i", $userId);
$stmt->execute();

$stmt->bind_result(
    $databaseFullName,
    $databaseEmail,
    $databasePhone,
    $databaseProfileImage
);

$userFound = $stmt->fetch();
$stmt->close();

if (!$userFound) {
    unset(
        $_SESSION["user_id"],
        $_SESSION["user_name"],
        $_SESSION["user_email"]
    );

    header("Location: login.php");
    exit;
}

// Use submitted values when validation fails.
if ($_SERVER["REQUEST_METHOD"] !== "POST" || empty($errors)) {
    $fullName = $databaseFullName ?? "";
    $email = $databaseEmail ?? "";
    $phone = $databasePhone ?? "";
}

$profileImage = trim((string)($databaseProfileImage ?? ""));

// Only display an existing profile image from the upload folder.
if (
    $profileImage !== "" &&
    (
        strpos($profileImage, "assets/images/profiles/") !== 0 ||
        !is_file(__DIR__ . "/" . $profileImage)
    )
) {
    $profileImage = "";
}

$pageTitle = "My Profile | StyleHub";

require_once "includes/header.php";
?>

<section class="profile-section">
    <div class="profile-container">

        <div class="profile-heading">
            <p class="profile-eyebrow">YOUR STYLEHUB ACCOUNT</p>
            <h1>My Profile</h1>
            <p>Manage your personal information and shopping activity.</p>
        </div>

        <div class="profile-card">

            <div class="profile-card-heading">
                <div>
                    <h2>Personal Information</h2>
                    <p>Update the details associated with your account.</p>
                </div>

                <span class="profile-status">Active Account</span>
            </div>

            <?php if ($successMessage !== ""): ?>
                <div class="profile-success" role="status">
                    <?= htmlspecialchars($successMessage, ENT_QUOTES, "UTF-8") ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="profile-error" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <p><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form
                action="profile.php"
                method="POST"
                enctype="multipart/form-data"
                class="profile-form"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
                >

                <div class="profile-picture-section">

                    <div class="profile-picture-preview">

                        <?php if (!empty($profileImage)): ?>

                            <img
                                src="<?= htmlspecialchars($profileImage, ENT_QUOTES, "UTF-8") ?>"
                                alt="Your profile picture"
                                id="profileImagePreview"
                            >

                        <?php else: ?>

                            <div class="profile-picture-placeholder" id="profileImagePlaceholder">
                                <span><?= strtoupper(substr($fullName ?: "S", 0, 1)) ?></span>
                            </div>

                            <img
                                src=""
                                alt="Profile picture preview"
                                id="profileImagePreview"
                                hidden
                            >

                        <?php endif; ?>

                    </div>

                    <div class="profile-picture-controls">
                        <h3>Profile Picture</h3>
                        <p>Choose a photo to personalise your account.</p>

                        <label for="profile_image" class="profile-upload-button">
                            Choose Photo
                        </label>

                        <input
                            type="file"
                            id="profile_image"
                            name="profile_image"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            class="profile-file-input"
                        >

                        <p class="profile-upload-hint">
                            JPG, PNG or WebP. Maximum size: 2 MB.
                        </p>
                    </div>

                </div>

                <div class="profile-field">
                    <label for="full_name">Full Name</label>
                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        value="<?= htmlspecialchars($fullName, ENT_QUOTES, "UTF-8") ?>"
                        autocomplete="name"
                        required
                    >
                </div>

                <div class="profile-field">
                    <label for="email">Email Address</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= htmlspecialchars($email, ENT_QUOTES, "UTF-8") ?>"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="profile-field">
                    <label for="phone">Phone Number</label>
                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        value="<?= htmlspecialchars($phone, ENT_QUOTES, "UTF-8") ?>"
                        autocomplete="tel"
                        placeholder="Enter your phone number"
                    >
                </div>

                <button type="submit" class="profile-save-button">
                    Save Changes
                </button>

            </form>
        </div>

        <div class="profile-orders-card">
            <div class="profile-orders-icon">
                <span>01</span>
            </div>

            <div class="profile-orders-content">
                <p class="profile-orders-eyebrow">YOUR SHOPPING ACTIVITY</p>
                <h2>My Orders</h2>
                <p>
                    View your previous purchases, check order totals
                    and follow your order status.
                </p>
            </div>

            <a href="my-orders.php" class="profile-orders-button">
                View My Orders <span>→</span>
            </a>
        </div>

        <div class="profile-help">
            <div>
                <h2>Ready to finish shopping?</h2>
                <p>Explore the latest StyleHub clothing and accessories.</p>
            </div>

            <a href="products.php" class="profile-shop-link">
                Continue Shopping
            </a>
        </div>

        <div class="profile-logout-section">
            <form action="logout.php" method="POST">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
                >

                <button type="submit" class="profile-logout-button">
                    Logout
                </button>
            </form>
        </div>

    </div>
</section>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const fileInput = document.getElementById("profile_image");
    const preview = document.getElementById("profileImagePreview");
    const placeholder = document.getElementById("profileImagePlaceholder");

    if (!fileInput || !preview) {
        return;
    }

    fileInput.addEventListener("change", function () {

        const file = this.files[0];

        if (!file) {
            return;
        }

        const allowedTypes = [
            "image/jpeg",
            "image/png",
            "image/webp"
        ];

        if (!allowedTypes.includes(file.type)) {
            alert("Please choose a JPG, PNG or WebP image.");
            this.value = "";
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            alert("The image must be smaller than 2 MB.");
            this.value = "";
            return;
        }

        const imageURL = URL.createObjectURL(file);

        preview.src = imageURL;
        preview.hidden = false;

        if (placeholder) {
            placeholder.style.display = "none";
        }
    });

});
</script>

<?php require_once "includes/footer.php"; ?>
