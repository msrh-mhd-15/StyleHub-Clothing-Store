
<?php

require_once "auth.php";
require_once "../config/database.php";

if (empty($_SESSION["admin_csrf_token"])) {
    $_SESSION["admin_csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["admin_csrf_token"];

$errors = [];
$successMessage = "";

function messageEscape($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

$allowedStatuses = ["new", "read", "replied"];

// ==========================================
// UPDATE MESSAGE STATUS
// ==========================================

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_status"])) {

    $submittedToken = $_POST["csrf_token"] ?? "";

    if (
        !is_string($submittedToken) ||
        !hash_equals($csrfToken, $submittedToken)
    ) {
        $errors[] = "Security verification failed. Please refresh the page.";
    } else {

        $messageId = filter_var(
            $_POST["message_id"] ?? null,
            FILTER_VALIDATE_INT
        );

        $newStatus = $_POST["status"] ?? "";

        if (!$messageId || $messageId < 1) {

            $errors[] = "Invalid message selected.";

        } elseif (!in_array($newStatus, $allowedStatuses, true)) {

            $errors[] = "Invalid message status.";

        } else {

            $updateStmt = $conn->prepare(
                "UPDATE contact_messages
                 SET status = ?
                 WHERE message_id = ?"
            );

            $updateStmt->bind_param("si", $newStatus, $messageId);
            $updateStmt->execute();

            if ($updateStmt->affected_rows >= 0) {
                $updateStmt->close();

                header("Location: contact-messages.php?updated=1");
                exit;
            }

            $updateStmt->close();
            $errors[] = "Unable to update the message.";
        }
    }
}

// ==========================================
// SUCCESS MESSAGE
// ==========================================

if (isset($_GET["updated"])) {
    $successMessage = "Message status updated successfully.";
}

// ==========================================
// VIEW MESSAGE DETAILS
// ==========================================

$viewId = filter_input(INPUT_GET, "view", FILTER_VALIDATE_INT);
$viewMessage = null;

if ($viewId && $viewId > 0) {

    $detailStmt = $conn->prepare(
        "SELECT
            cm.message_id,
            cm.full_name,
            cm.email,
            cm.subject,
            cm.message,
            cm.status,
            cm.created_at,
            cm.user_id,
            u.full_name AS account_name

         FROM contact_messages cm

         LEFT JOIN users u
            ON cm.user_id = u.user_id

         WHERE cm.message_id = ?

         LIMIT 1"
    );

    $detailStmt->bind_param("i", $viewId);
    $detailStmt->execute();

    $viewMessage = $detailStmt->get_result()->fetch_assoc();

    $detailStmt->close();
}

// ==========================================
// SEARCH AND FILTER
// ==========================================

$search = trim($_GET["search"] ?? "");
$statusFilter = $_GET["status"] ?? "all";

if (
    $statusFilter !== "all" &&
    !in_array($statusFilter, $allowedStatuses, true)
) {
    $statusFilter = "all";
}

$where = [];
$params = [];
$types = "";

if ($search !== "") {

    $where[] = "(
        full_name LIKE ?
        OR email LIKE ?
        OR subject LIKE ?
        OR message LIKE ?
    )";

    $term = "%" . $search . "%";

    $params = [$term, $term, $term, $term];
    $types = "ssss";
}

if ($statusFilter !== "all") {

    $where[] = "status = ?";
    $params[] = $statusFilter;
    $types .= "s";
}

$whereSQL = !empty($where)
    ? "WHERE " . implode(" AND ", $where)
    : "";

// ==========================================
// SUMMARY COUNTS
// ==========================================

$totalMessages = (int)$conn->query(
    "SELECT COUNT(*) AS total
     FROM contact_messages"
)->fetch_assoc()["total"];

$newMessages = (int)$conn->query(
    "SELECT COUNT(*) AS total
     FROM contact_messages
     WHERE status = 'new'"
)->fetch_assoc()["total"];

$readMessages = (int)$conn->query(
    "SELECT COUNT(*) AS total
     FROM contact_messages
     WHERE status = 'read'"
)->fetch_assoc()["total"];

$resolvedMessages = (int)$conn->query(
    "SELECT COUNT(*) AS total
     FROM contact_messages
     WHERE status = 'replied'"
)->fetch_assoc()["total"];

// ==========================================
// GET MESSAGES
// ==========================================

$sql = "
    SELECT
        message_id,
        full_name,
        email,
        subject,
        message,
        status,
        created_at

    FROM contact_messages

    $whereSQL

    ORDER BY
        CASE status
            WHEN 'new' THEN 1
            WHEN 'read' THEN 2
            WHEN 'replied' THEN 3
        END,
        created_at DESC
";

$listStmt = $conn->prepare($sql);

if (!empty($params)) {
    $listStmt->bind_param($types, ...$params);
}

$listStmt->execute();

$messagesResult = $listStmt->get_result();

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Contact Messages | StyleHub Admin</title>

    <!-- SHARED ADMIN STYLESHEET -->
    <link rel="stylesheet" href="assets/admin.css">

    <!-- CONTACT MESSAGES STYLESHEET -->
    <link rel="stylesheet" href="assets/contact-messages.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Poppins:wght@400;500;600;700&display=swap"
          rel="stylesheet">

</head>

<body>

<?php

$activePage = "contact-messages";
include "includes/sidebar.php";

?>

<main class="admin-content">

    <section class="page-heading">

        <span class="eyebrow">CUSTOMER SUPPORT</span>

        <h1>Contact Messages</h1>

        <p>
            Review customer enquiries and keep track of messages that need attention.
        </p>

    </section>


    <!-- SUMMARY CARDS -->

    <section class="message-summary">

        <div class="message-summary-card">

            <span>Total Messages</span>

            <strong><?= number_format($totalMessages) ?></strong>

        </div>


        <div class="message-summary-card new-card">

            <span>New Messages</span>

            <strong><?= number_format($newMessages) ?></strong>

        </div>


        <div class="message-summary-card read-card">

            <span>Read Messages</span>

            <strong><?= number_format($readMessages) ?></strong>

        </div>


        <div class="message-summary-card resolved-card">

            <span>Resolved Messages</span>

            <strong><?= number_format($resolvedMessages) ?></strong>

        </div>

    </section>


    <!-- ALERTS -->

    <?php if ($successMessage !== ""): ?>

        <div class="message-alert success-alert">
            <?= messageEscape($successMessage) ?>
        </div>

    <?php endif; ?>


    <?php if (!empty($errors)): ?>

        <div class="message-alert error-alert">

            <?php foreach ($errors as $error): ?>

                <p><?= messageEscape($error) ?></p>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>


    <!-- MESSAGE DETAILS -->

    <?php if ($viewId): ?>

        <?php if ($viewMessage): ?>

            <section class="message-panel">

                <div class="message-panel-heading">

                    <div>

                        <h2>
                            Message #<?= (int)$viewMessage["message_id"] ?>
                        </h2>

                        <p>
                            Received on
                            <?= messageEscape(date(
                                "d M Y, h:i A",
                                strtotime($viewMessage["created_at"])
                            )) ?>
                        </p>

                    </div>

                    <a href="contact-messages.php" class="back-messages-button">
                        Back to Messages
                    </a>

                </div>


                <div class="message-detail-content">

                    <div class="message-sender-details">

                        <h3>Sender Information</h3>

                        <p>
                            <strong>Name:</strong>
                            <?= messageEscape($viewMessage["full_name"]) ?>
                        </p>

                        <p>
                            <strong>Email:</strong>
                            <a href="mailto:<?= messageEscape($viewMessage["email"]) ?>">
                                <?= messageEscape($viewMessage["email"]) ?>
                            </a>
                        </p>

                        <p>
                            <strong>Customer Account:</strong>

                            <?= $viewMessage["user_id"] !== null
                                ? "Registered customer"
                                : "Guest customer" ?>
                        </p>

                    </div>


                    <div class="message-subject">

                        <span>SUBJECT</span>

                        <h3>
                            <?= messageEscape($viewMessage["subject"]) ?>
                        </h3>

                    </div>


                    <div class="message-body">

                        <h3>Customer Message</h3>

                        <p>
                            <?= nl2br(messageEscape($viewMessage["message"])) ?>
                        </p>

                    </div>


                    <div class="message-status-section">

                        <h3>Message Status</h3>

                        <span class="message-status <?= messageEscape($viewMessage["status"]) ?>">

                            <?php
                            echo $viewMessage["status"] === "replied"
                                ? "Resolved"
                                : ucfirst($viewMessage["status"]);
                            ?>

                        </span>


                        <form method="POST"
                              action="contact-messages.php?view=<?= (int)$viewMessage["message_id"] ?>"
                              class="message-status-form">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= messageEscape($csrfToken) ?>"
                            >

                            <input
                                type="hidden"
                                name="message_id"
                                value="<?= (int)$viewMessage["message_id"] ?>"
                            >

                            <select name="status" required>

                                <option value="new"
                                    <?= $viewMessage["status"] === "new" ? "selected" : "" ?>>
                                    New
                                </option>

                                <option value="read"
                                    <?= $viewMessage["status"] === "read" ? "selected" : "" ?>>
                                    Read
                                </option>

                                <option value="replied"
                                    <?= $viewMessage["status"] === "replied" ? "selected" : "" ?>>
                                    Resolved
                                </option>

                            </select>

                            <button type="submit" name="update_status">
                                UPDATE STATUS
                            </button>

                        </form>

                        <small>
                            Resolved is stored as "replied" in the database.
                            This status update does not send an email.
                        </small>

                    </div>

                </div>

            </section>

        <?php else: ?>

            <div class="message-alert error-alert">
                The requested message could not be found.
            </div>

        <?php endif; ?>

    <?php endif; ?>


    <!-- ALL MESSAGES -->

    <section class="message-panel">

        <div class="message-panel-heading">

            <div>

                <h2>All Customer Messages</h2>

                <p>
                    Search, read and update customer enquiries.
                </p>

            </div>

        </div>


        <form method="GET"
              action="contact-messages.php"
              class="message-filter-form">

            <input
                type="search"
                name="search"
                value="<?= messageEscape($search) ?>"
                placeholder="Search name, email, subject or message..."
            >


            <select name="status">

                <option value="all"
                    <?= $statusFilter === "all" ? "selected" : "" ?>>
                    All Messages
                </option>

                <option value="new"
                    <?= $statusFilter === "new" ? "selected" : "" ?>>
                    New
                </option>

                <option value="read"
                    <?= $statusFilter === "read" ? "selected" : "" ?>>
                    Read
                </option>

                <option value="replied"
                    <?= $statusFilter === "replied" ? "selected" : "" ?>>
                    Resolved
                </option>

            </select>


            <button type="submit">FILTER</button>

            <a href="contact-messages.php">Reset</a>

        </form>


        <div class="message-table-wrapper">

            <table class="message-table">

                <thead>

                    <tr>
                        <th>Message ID</th>
                        <th>Customer</th>
                        <th>Subject</th>
                        <th>Message Preview</th>
                        <th>Status</th>
                        <th>Date Received</th>
                        <th>Action</th>
                    </tr>

                </thead>


                <tbody>

                    <?php if ($messagesResult->num_rows > 0): ?>

                        <?php while ($message = $messagesResult->fetch_assoc()): ?>

                            <tr>

                                <td class="message-id">
                                    #<?= (int)$message["message_id"] ?>
                                </td>


                                <td>

                                    <strong class="sender-name">
                                        <?= messageEscape($message["full_name"]) ?>
                                    </strong>

                                    <small class="sender-email">
                                        <?= messageEscape($message["email"]) ?>
                                    </small>

                                </td>


                                <td class="message-subject-cell">
                                    <?= messageEscape($message["subject"]) ?>
                                </td>


                                <td class="message-preview">

                                    <?= messageEscape(
                                        mb_strimwidth(
                                            $message["message"],
                                            0,
                                            65,
                                            "..."
                                        )
                                    ) ?>

                                </td>


                                <td>

                                    <span class="message-status <?= messageEscape($message["status"]) ?>">

                                        <?php
                                        echo $message["status"] === "replied"
                                            ? "Resolved"
                                            : ucfirst($message["status"]);
                                        ?>

                                    </span>

                                </td>


                                <td class="message-date">

                                    <?= messageEscape(date(
                                        "d M Y",
                                        strtotime($message["created_at"])
                                    )) ?>

                                </td>


                                <td>

                                    <a
                                        href="contact-messages.php?view=<?= (int)$message["message_id"] ?>"
                                        class="view-message-button"
                                    >
                                        View Message
                                    </a>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="7" class="empty-messages">
                                No messages found.
                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


    <footer class="messages-footer">

        &copy; <?= date("Y") ?> StyleHub. Administration Panel.

    </footer>

</main>

</body>
</html>
