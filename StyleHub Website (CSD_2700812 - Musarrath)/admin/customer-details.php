
<?php

// ==========================================
// STYLEHUB ADMIN - CUSTOMER DETAILS
// ==========================================

require_once "auth.php";
require_once "../config/database.php";

function customerDetailsEscape($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

$customerId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$customerId || $customerId < 1) {
    http_response_code(400);
    exit("Invalid customer ID.");
}

// ==========================================
// LOAD CUSTOMER
// ==========================================

$stmt = $conn->prepare(
    "SELECT
        user_id,
        full_name,
        email,
        phone,
        profile_image,
        created_at,
        updated_at
     FROM users
     WHERE user_id = ?
     LIMIT 1"
);

$stmt->bind_param("i", $customerId);
$stmt->execute();

$customer = $stmt->get_result()->fetch_assoc();

$stmt->close();

if (!$customer) {
    http_response_code(404);
    exit("Customer not found.");
}

// ==========================================
// LOAD SAVED ADDRESSES
// ==========================================

$addressStmt = $conn->prepare(
    "SELECT
        recipient_name,
        phone,
        address_line1,
        address_line2,
        city,
        district,
        postal_code,
        country,
        is_default
     FROM addresses
     WHERE user_id = ?
     ORDER BY is_default DESC, address_id DESC"
);

$addressStmt->bind_param("i", $customerId);
$addressStmt->execute();

$addressResult = $addressStmt->get_result();

$addresses = [];

while ($address = $addressResult->fetch_assoc()) {
    $addresses[] = $address;
}

$addressStmt->close();

// ==========================================
// LOAD CUSTOMER ORDERS
// ==========================================

$orderStmt = $conn->prepare(
    "SELECT
        order_id,
        total_amount,
        order_status,
        payment_status,
        created_at
     FROM orders
     WHERE user_id = ?
     ORDER BY created_at DESC
     LIMIT 10"
);

$orderStmt->bind_param("i", $customerId);
$orderStmt->execute();

$orderResult = $orderStmt->get_result();

$orders = [];

while ($order = $orderResult->fetch_assoc()) {
    $orders[] = $order;
}

$orderStmt->close();

// ==========================================
// CUSTOMER SUMMARY
// ==========================================

$summaryStmt = $conn->prepare(
    "SELECT
        COUNT(*) AS total_orders,
        COALESCE(SUM(total_amount), 0) AS total_spent
     FROM orders
     WHERE user_id = ?"
);

$summaryStmt->bind_param("i", $customerId);
$summaryStmt->execute();

$summary = $summaryStmt->get_result()->fetch_assoc();

$summaryStmt->close();

$conn->close();

// ==========================================
// PROFILE IMAGE
// ==========================================

$imagePath = trim((string)($customer["profile_image"] ?? ""));

$validImage = (
    $imagePath !== "" &&
    strpos($imagePath, "assets/images/profiles/") === 0
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Details | StyleHub Admin</title>

    <!-- SHARED ADMIN STYLESHEET -->
    <link rel="stylesheet" href="assets/admin.css">

    <!-- CUSTOMER PAGE STYLESHEET -->
    <link rel="stylesheet" href="assets/users.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Poppins:wght@400;500;600;700&display=swap"
          rel="stylesheet">

</head>

<body>

<?php

$activePage = "customers";
include "includes/sidebar.php";

?>

<main class="admin-content">

    <a href="users.php" class="back-link">
        &larr; Back to Customers
    </a>


    <!-- PAGE HEADING -->

    <section class="page-heading">

        <span class="eyebrow">CUSTOMER MANAGEMENT</span>

        <h1>Customer Details</h1>

        <p>
            View account information, saved addresses and order history.
        </p>

    </section>


    <!-- CUSTOMER PROFILE -->

    <section class="customer-detail-profile">

        <?php if ($validImage): ?>

            <img
                src="../<?= customerDetailsEscape($imagePath) ?>"
                alt="Customer profile"
                class="detail-avatar"
            >

        <?php else: ?>

            <div class="detail-avatar detail-avatar-placeholder">
                <?= customerDetailsEscape(
                    strtoupper(substr($customer["full_name"], 0, 1))
                ) ?>
            </div>

        <?php endif; ?>


        <div class="detail-profile-info">

            <span class="detail-customer-id">
                CUSTOMER #<?= (int)$customer["user_id"] ?>
            </span>

            <h2>
                <?= customerDetailsEscape($customer["full_name"]) ?>
            </h2>

            <p>
                <?= customerDetailsEscape($customer["email"]) ?>
            </p>

        </div>

    </section>


    <!-- CUSTOMER SUMMARY -->

    <section class="detail-summary-grid">

        <div class="detail-summary-card">

            <span>Total Orders</span>

            <strong>
                <?= number_format((int)$summary["total_orders"]) ?>
            </strong>

        </div>


        <div class="detail-summary-card">

            <span>Total Order Value</span>

            <strong>
                LKR <?= number_format((float)$summary["total_spent"], 2) ?>
            </strong>

        </div>


        <div class="detail-summary-card">

            <span>Saved Addresses</span>

            <strong>
                <?= count($addresses) ?>
            </strong>

        </div>

    </section>


    <!-- PERSONAL INFORMATION -->

    <section class="customer-detail-panel">

        <div class="detail-panel-heading">
            <h2>Personal Information</h2>
        </div>


        <div class="detail-information-grid">

            <div>
                <span>Full Name</span>
                <strong>
                    <?= customerDetailsEscape($customer["full_name"]) ?>
                </strong>
            </div>


            <div>
                <span>Email Address</span>
                <strong>
                    <?= customerDetailsEscape($customer["email"]) ?>
                </strong>
            </div>


            <div>
                <span>Phone Number</span>
                <strong>
                    <?= customerDetailsEscape($customer["phone"] ?: "Not provided") ?>
                </strong>
            </div>


            <div>
                <span>Registration Date</span>
                <strong>
                    <?= customerDetailsEscape(
                        date("d M Y", strtotime($customer["created_at"]))
                    ) ?>
                </strong>
            </div>


            <div>
                <span>Last Profile Update</span>
                <strong>
                    <?= customerDetailsEscape(
                        date("d M Y", strtotime($customer["updated_at"]))
                    ) ?>
                </strong>
            </div>

        </div>

    </section>


    <!-- SAVED ADDRESSES -->

    <section class="customer-detail-panel">

        <div class="detail-panel-heading">

            <h2>Saved Delivery Addresses</h2>

            <span><?= count($addresses) ?> saved</span>

        </div>


        <?php if (empty($addresses)): ?>

            <div class="detail-empty-state">
                This customer has not saved any delivery addresses.
            </div>

        <?php else: ?>

            <div class="address-grid">

                <?php foreach ($addresses as $address): ?>

                    <article class="address-card">

                        <div class="address-card-heading">

                            <strong>
                                <?= customerDetailsEscape($address["recipient_name"]) ?>
                            </strong>

                            <?php if ((int)$address["is_default"] === 1): ?>

                                <span class="default-address-label">
                                    DEFAULT
                                </span>

                            <?php endif; ?>

                        </div>


                        <p>
                            <?= customerDetailsEscape($address["phone"]) ?>
                        </p>

                        <p>
                            <?= customerDetailsEscape($address["address_line1"]) ?>
                        </p>

                        <?php if (!empty($address["address_line2"])): ?>

                            <p>
                                <?= customerDetailsEscape($address["address_line2"]) ?>
                            </p>

                        <?php endif; ?>

                        <p>
                            <?= customerDetailsEscape($address["city"]) ?>
                            <?php if (!empty($address["district"])): ?>
                                , <?= customerDetailsEscape($address["district"]) ?>
                            <?php endif; ?>
                        </p>

                        <?php if (!empty($address["postal_code"])): ?>

                            <p>
                                <?= customerDetailsEscape($address["postal_code"]) ?>
                            </p>

                        <?php endif; ?>

                        <p>
                            <?= customerDetailsEscape($address["country"]) ?>
                        </p>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>


    <!-- ORDER HISTORY -->

    <section class="customer-detail-panel">

        <div class="detail-panel-heading">

            <h2>Recent Orders</h2>

            <span>Latest 10 orders</span>

        </div>


        <?php if (empty($orders)): ?>

            <div class="detail-empty-state">
                This customer has not placed any orders yet.
            </div>

        <?php else: ?>

            <div class="customer-table-wrapper">

                <table class="customer-table">

                    <thead>

                        <tr>
                            <th>Order ID</th>
                            <th>Order Date</th>
                            <th>Total Amount</th>
                            <th>Payment</th>
                            <th>Order Status</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($orders as $order): ?>

                            <tr>

                                <td>
                                    #<?= (int)$order["order_id"] ?>
                                </td>

                                <td>
                                    <?= customerDetailsEscape(
                                        date("d M Y", strtotime($order["created_at"]))
                                    ) ?>
                                </td>

                                <td>
                                    LKR <?= number_format(
                                        (float)$order["total_amount"],
                                        2
                                    ) ?>
                                </td>

                                <td>
                                    <?= customerDetailsEscape(
                                        ucfirst($order["payment_status"])
                                    ) ?>
                                </td>

                                <td>
                                    <span class="status-label status-<?= customerDetailsEscape(
                                        strtolower($order["order_status"])
                                    ) ?>">
                                        <?= customerDetailsEscape(
                                            ucfirst($order["order_status"])
                                        ) ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>


    <footer class="customer-footer">
        &copy; <?= date("Y") ?> StyleHub. Administration Panel.
    </footer>

</main>

</body>
</html>
