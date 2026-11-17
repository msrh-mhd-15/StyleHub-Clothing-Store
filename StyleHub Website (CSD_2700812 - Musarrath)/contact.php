
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "config/database.php";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$errors = [];

$fullName = $_SESSION["user_name"] ?? "";
$email = $_SESSION["user_email"] ?? "";
$subject = "";
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submittedToken = $_POST["csrf_token"] ?? "";

    $fullName = trim($_POST["full_name"] ?? "");
    $email = strtolower(trim($_POST["email"] ?? ""));
    $subject = trim($_POST["subject"] ?? "");
    $message = trim($_POST["message"] ?? "");

    if (
        empty($_SESSION["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $submittedToken)
    ) {
        $errors[] = "Invalid form submission. Please refresh the page and try again.";
    }

    if ($fullName === "" || strlen($fullName) > 100) {
        $errors[] = "Please enter your name (maximum 100 characters).";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    if ($subject === "" || strlen($subject) > 150) {
        $errors[] = "Please enter a subject (maximum 150 characters).";
    }

    if ($message === "") {
        $errors[] = "Please enter your message.";
    }

    if (empty($errors)) {

        $userId = !empty($_SESSION["user_id"])
            ? (int) $_SESSION["user_id"]
            : null;

        if ($userId !== null) {

            $stmt = $conn->prepare(
                "INSERT INTO contact_messages
                    (user_id, full_name, email, subject, message)
                 VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "issss",
                $userId,
                $fullName,
                $email,
                $subject,
                $message
            );

        } else {

            $stmt = $conn->prepare(
                "INSERT INTO contact_messages
                    (user_id, full_name, email, subject, message)
                 VALUES (NULL, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssss",
                $fullName,
                $email,
                $subject,
                $message
            );
        }

        if ($stmt->execute()) {
            $stmt->close();

            header("Location: contact.php?sent=1");
            exit;
        }

        error_log("StyleHub contact form error: " . $stmt->error);
        $stmt->close();

        $errors[] = "Your message could not be sent. Please try again.";
    }
}

$pageTitle = "Contact Us | StyleHub";

require_once "includes/header.php";
?>

<section class="contact-page">

<div class="contact-hero">

    <div class="contact-hero-inner">

        <div class="contact-hero-content">

            <p class="contact-eyebrow">CONTACT STYLEHUB / WE'RE HERE TO HELP</p>

            <h1>
                Let's talk about
                <em>your next favourite look.</em>
            </h1>

            <p>
                Have a question about our collection or an order?
                We'd love to hear from you. Send us a message
                and our team will be happy to help.
            </p>

            <a href="#contact-form" class="contact-hero-link">
                SEND US A MESSAGE <span>→</span>
            </a>

        </div>

        <div class="contact-hero-aside">

            <div class="contact-hero-mark">S.</div>

            <span>STYLEHUB CUSTOMER CARE</span>

            <h2>
                A little help
                goes a long way.
            </h2>

            <p>
                Your questions matter. We're here to make
                your shopping experience simple and enjoyable.
            </p>

            <div class="contact-hero-aside-bottom">
                <span>YOUR STYLE. YOUR STORY.</span>
                <span>01 / CONTACT</span>
            </div>

        </div>

    </div>

</div>

    <div class="contact-container">

        <div class="contact-intro">
            <p class="contact-section-label">CONTACT STYLEHUB</p>
            <h2>Let's Talk</h2>
            <p>
                Complete the form below with your details and message.
                Your enquiry will be saved so our team can review it.
            </p>
        </div>

        <div class="contact-layout">

            <div class="contact-form-card" id="contact-form">

                <h2>Send Us a Message</h2>

                <p class="contact-form-description">
                    Fields marked with * are required.
                </p>

                <?php if (isset($_GET["sent"]) && $_GET["sent"] === "1"): ?>

                    <div class="contact-success" role="status">
                        Thank you! Your message has been submitted successfully.
                    </div>

                <?php endif; ?>

                <?php if (!empty($errors)): ?>

                    <div class="contact-error" role="alert">
                        <?php foreach ($errors as $error): ?>
                            <p>
                                <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
                            </p>
                        <?php endforeach; ?>
                    </div>

                <?php endif; ?>

                <form action="contact.php" method="POST" class="contact-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
                    >

                    <div class="contact-field">
                        <label for="full_name">Full Name *</label>

                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            maxlength="100"
                            value="<?= htmlspecialchars($fullName, ENT_QUOTES, "UTF-8") ?>"
                            placeholder="Enter your full name"
                            autocomplete="name"
                            required
                        >
                    </div>

                    <div class="contact-field">
                        <label for="email">Email Address *</label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= htmlspecialchars($email, ENT_QUOTES, "UTF-8") ?>"
                            placeholder="Enter your email address"
                            autocomplete="email"
                            required
                        >
                    </div>

                    <div class="contact-field">
                        <label for="subject">Subject *</label>

                        <input
                            type="text"
                            id="subject"
                            name="subject"
                            maxlength="150"
                            value="<?= htmlspecialchars($subject, ENT_QUOTES, "UTF-8") ?>"
                            placeholder="What is your enquiry about?"
                            required
                        >
                    </div>

                    <div class="contact-field">
                        <label for="message">Your Message *</label>

                        <textarea
                            id="message"
                            name="message"
                            rows="6"
                            placeholder="Write your message here..."
                            required
                        ><?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?></textarea>
                    </div>

                    <button type="submit" class="contact-submit-button">
                        Send Message
                    </button>

                </form>

            </div>

           
<aside class="contact-info-card">

    <h2>Contact Information</h2>

    <p class="contact-info-description">
        Have questions about our fashion collection or your order?
        Get in touch with the StyleHub team.
    </p>

    <div class="contact-info-item">
        <span class="contact-info-icon">
    <svg viewBox="0 0 24 24" aria-hidden="true">
        <rect x="3" y="5" width="18" height="14" rx="2"
              fill="none" stroke="currentColor" stroke-width="1.6"/>
        <path d="m4 7 8 6 8-6"
              fill="none" stroke="currentColor" stroke-width="1.6"
              stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
</span>
        <div>
            <h3>Customer Support</h3>
            <p>Send us your enquiry using our contact form.</p>
        </div>
    </div>

    <div class="contact-info-item">
        <span class="contact-info-icon">
    <svg viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="12" cy="12" r="9"
                fill="none" stroke="currentColor" stroke-width="1.6"/>
        <path d="M12 7v5l3.5 2"
              fill="none" stroke="currentColor" stroke-width="1.6"
              stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
</span>
        <div>
            <h3>Business Hours</h3>
            <p>Monday – Saturday</p>
            <p>9:00 AM – 5:00 PM</p>
        </div>
    </div>


<div class="contact-social-note">
    <h3>Follow StyleHub</h3>

    <p>Stay updated with our latest collections, fashion trends and offers.</p>

    <div class="social-links">

        <!-- Instagram -->
        <a href="https://www.instagram.com/stylehub_demo/"
           target="_blank"
           rel="noopener noreferrer"
           class="social-link instagram"
           aria-label="StyleHub Instagram demo profile">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <rect x="3" y="3" width="18" height="18" rx="5"
                      fill="none" stroke="currentColor" stroke-width="2"/>
                <circle cx="12" cy="12" r="4"
                        fill="none" stroke="currentColor" stroke-width="2"/>
                <circle cx="17.5" cy="6.5" r="1.2" fill="currentColor"/>
            </svg>
        </a>

        <!-- Facebook -->
        <a href="https://www.facebook.com/stylehub.demo/"
           target="_blank"
           rel="noopener noreferrer"
           class="social-link facebook"
           aria-label="StyleHub Facebook demo profile">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path fill="currentColor"
                      d="M13.5 21v-8h2.7l.4-3.1h-3.1V8c0-.9.3-1.5 1.6-1.5h1.6V3.7c-.3 0-1.3-.1-2.4-.1-2.4 0-4 1.5-4 4.2v2.1H7.6V13h2.7v8z"/>
            </svg>
        </a>

        <!-- YouTube -->
        <a href="https://www.youtube.com/@stylehub_demo"
           target="_blank"
           rel="noopener noreferrer"
           class="social-link youtube"
           aria-label="StyleHub YouTube demo channel">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path fill="currentColor"
                      d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2 31 31 0 0 0 0 12a31 31 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1A31 31 0 0 0 24 12a31 31 0 0 0-.5-5.8ZM9.6 15.6V8.4l6.2 3.6z"/>
            </svg>
        </a>

        <!-- X -->
        <a href="https://x.com/stylehub_demo"
           target="_blank"
           rel="noopener noreferrer"
           class="social-link x-social"
           aria-label="StyleHub X demo profile">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path fill="currentColor"
                      d="M18.9 2H22l-6.8 7.8L23.2 22h-6.3l-5-8.1L4.8 22H1.7l7.3-8.4L.8 2h6.5l4.5 7.5zm-1.1 18h1.7L6.3 3.9H4.5z"/>
            </svg>
        </a>

    </div>


</div>


    <div class="contact-info-item">
        <span class="contact-info-icon">
    <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"
              fill="none" stroke="currentColor" stroke-width="1.6"
              stroke-linejoin="round"/>
        <circle cx="12" cy="10" r="2.5"
                fill="none" stroke="currentColor" stroke-width="1.6"/>
    </svg>
</span>
        <div>
            <h3>Our Location</h3>
            <p>BCAS Kalmunai Campus</p>
            <p>Kalmunai, Sri Lanka</p>
        </div>
    </div>

</aside>


        </div>

        
<div class="contact-map-section">
    <p class="contact-section-label">FIND STYLEHUB</p>
    <h2>Our Location</h2>

    <p class="contact-map-address">
        BCAS Kalmunai Campus, Kalmunai, Sri Lanka
    </p>

    <div class="contact-map-frame">
        <iframe
            src="https://www.google.com/maps?q=7.4016688,81.8316853&output=embed"
            title="Map showing BCAS Kalmunai Campus"
            width="100%"
            height="400"
            style="border:0;"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
            allowfullscreen>
        </iframe>
    </div>

    <a
        href="https://www.google.com/maps/place/BCAS+Kalmunai+Campus/@7.4016741,81.8291104,17z/"
        target="_blank"
        rel="noopener noreferrer"
        class="contact-map-link">
        Open in Google Maps
    </a>
</div>


</section>

<?php require_once "includes/footer.php"; ?>
