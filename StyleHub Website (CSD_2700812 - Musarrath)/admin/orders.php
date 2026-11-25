
<?php

// ==========================================
// STYLEHUB ADMIN - ORDER MANAGEMENT
// ==========================================

require_once "auth.php";
require_once "../config/database.php";

if (empty($_SESSION["admin_csrf_token"])) {
    $_SESSION["admin_csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["admin_csrf_token"];

$errors = [];
$successMessage = "";

function orderEscape($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

// ==========================================
// ALLOWED ORDER STATUSES
// ==========================================

$allowedStatuses = [
    "pending",
    "confirmed",
    "shipped",
    "delivered",
    "cancelled"
];

// ==========================================
// UPDATE ORDER STATUS
// ==========================================

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_status"])) {

    $submittedToken = $_POST["csrf_token"] ?? "";

    if (
        !is_string($submittedToken) ||
        !hash_equals($csrfToken, $submittedToken)
    ) {

        $errors[] = "Security verification failed. Please refresh the page.";

    } else {

        $orderId = filter_var(
            $_POST["order_id"] ?? null,
            FILTER_VALIDATE_INT
        );

        $newStatus = $_POST["order_status"] ?? "";

        if (!$orderId || $orderId < 1) {

            $errors[] = "Invalid order selected.";

        } elseif (!in_array($newStatus, $allowedStatuses, true)) {

            $errors[] = "Invalid order status selected.";

        } else {

            try {

                $conn->begin_transaction();

                // Lock the order so simultaneous updates cannot restore
                // the same stock more than once.
                $orderStmt = $conn->prepare(
                    "SELECT order_id, order_status
                     FROM orders
                     WHERE order_id = ?
                     FOR UPDATE"
                );

                $orderStmt->bind_param("i", $orderId);
                $orderStmt->execute();

                $currentOrder = $orderStmt->get_result()->fetch_assoc();

                $orderStmt->close();

                if (!$currentOrder) {

                    throw new RuntimeException("Order not found.");

                }

                $currentStatus = $currentOrder["order_status"];

                // Cancelled orders cannot be reopened.
                if ($currentStatus === "cancelled" && $newStatus !== "cancelled") {

                    throw new RuntimeException(
                        "A cancelled order cannot be reopened."
                    );
                }

                // Delivered orders cannot be changed to another status.
                if ($currentStatus === "delivered" && $newStatus !== "delivered") {

                    throw new RuntimeException(
                        "A delivered order cannot be changed to another status."
                    );
                }

                // Restore stock only when an order is cancelled for the
                // first time. Checkout already deducted this stock.
                if (
                    $newStatus === "cancelled" &&
                    $currentStatus !== "cancelled"
                ) {

                    $itemsStmt = $conn->prepare(
                        "SELECT variant_id, quantity
                         FROM order_items
                         WHERE order_id = ?"
                    );

                    $itemsStmt->bind_param("i", $orderId);
                    $itemsStmt->execute();

                    $itemsResult = $itemsStmt->get_result();

                    $restoreStmt = $conn->prepare(
                        "UPDATE product_variants
                         SET stock_quantity = stock_quantity + ?
                         WHERE variant_id = ?"
                    );

                    while ($item = $itemsResult->fetch_assoc()) {

                        $quantity = (int)$item["quantity"];
                        $variantId = (int)$item["variant_id"];

                        $restoreStmt->bind_param(
                            "ii",
                            $quantity,
                            $variantId
                        );

                        $restoreStmt->execute();

                        if ($restoreStmt->affected_rows !== 1) {

                            throw new RuntimeException(
                                "Could not restore stock for one of the order items."
                            );
                        }
                    }

                    $restoreStmt->close();
                    $itemsStmt->close();
                }

                // Save the new status.
                $updateStmt = $conn->prepare(
                    "UPDATE orders
                     SET order_status = ?
                     WHERE order_id = ?"
                );

                $updateStmt->bind_param(
                    "si",
                    $newStatus,
                    $orderId
                );

                $updateStmt->execute();
                $updateStmt->close();

                $conn->commit();

                header("Location: orders.php?updated=1");
                exit;

            } catch (Throwable $exception) {

                $conn->rollback();

                if ($exception instanceof RuntimeException) {

                    $errors[] = $exception->getMessage();

                } else {

                    error_log(
                        "StyleHub order update error: " .
                        $exception->getMessage()
                    );

                    $errors[] = "Unable to update the order. Please try again.";
                }
            }
        }
    }
}

// ==========================================
// SUCCESS MESSAGE
// ==========================================

if (isset($_GET["updated"])) {
    $successMessage = "Order status updated successfully.";
}

// ==========================================
// VIEW ORDER DETAILS
// ==========================================

$viewId = filter_input(INPUT_GET, "view", FILTER_VALIDATE_INT);

$viewOrder = null;
$orderItems = [];

if ($viewId && $viewId > 0) {

    $detailStmt = $conn->prepare(
        "SELECT
            o.order_id,
            o.recipient_name,
            o.delivery_phone,
            o.delivery_address,
            o.subtotal,
            o.shipping_fee,
            o.total_amount,
            o.payment_method,
            o.payment_status,
            o.order_status,
            o.created_at,
            u.full_name AS customer_name,
            u.email AS customer_email

         FROM orders o

         INNER JOIN users u
            ON u.user_id = o.user_id

         WHERE o.order_id = ?
         LIMIT 1"
    );

    $detailStmt->bind_param("i", $viewId);
    $detailStmt->execute();

    $viewOrder = $detailStmt->get_result()->fetch_assoc();

    $detailStmt->close();

    if ($viewOrder) {

        $itemsStmt = $conn->prepare(
            "SELECT
                order_item_id,
                product_name,
                size,
                colour,
                quantity,
                unit_price,
                line_total

             FROM order_items

             WHERE order_id = ?

             ORDER BY order_item_id ASC"
        );

        $itemsStmt->bind_param("i", $viewId);
        $itemsStmt->execute();

        $itemsResult = $itemsStmt->get_result();

        $orderItems = $itemsResult->fetch_all(MYSQLI_ASSOC);

        $itemsStmt->close();
    }
}

// ==========================================
// SEARCH AND STATUS FILTER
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

    if (ctype_digit($search)) {

        $where[] = "(
            o.order_id = ?
            OR u.full_name LIKE ?
            OR u.email LIKE ?
        )";

        $params[] = (int)$search;
        $params[] = "%" . $search . "%";
        $params[] = "%" . $search . "%";

        $types .= "iss";

    } else {

        $where[] = "(
            u.full_name LIKE ?
            OR u.email LIKE ?
            OR o.recipient_name LIKE ?
        )";

        $term = "%" . $search . "%";

        $params[] = $term;
        $params[] = $term;
        $params[] = $term;

        $types .= "sss";
    }
}

if ($statusFilter !== "all") {

    $where[] = "o.order_status = ?";

    $params[] = $statusFilter;
    $types .= "s";
}

$whereSQL = !empty($where)
    ? "WHERE " . implode(" AND ", $where)
    : "";

// ==========================================
// ORDER SUMMARY
// ==========================================

$totalOrders = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM orders"
)->fetch_assoc()["total"];

$pendingOrders = (int)$conn->query(
    "SELECT COUNT(*) AS total
     FROM orders
     WHERE order_status = 'pending'"
)->fetch_assoc()["total"];

$processingOrders = (int)$conn->query(
    "SELECT COUNT(*) AS total
     FROM orders
     WHERE order_status IN ('confirmed', 'shipped')"
)->fetch_assoc()["total"];

$completedOrders = (int)$conn->query(
    "SELECT COUNT(*) AS total
     FROM orders
     WHERE order_status = 'delivered'"
)->fetch_assoc()["total"];

// ==========================================
// GET ORDERS
// ==========================================

$sql = "
    SELECT
        o.order_id,
        o.recipient_name,
        o.total_amount,
        o.payment_method,
        o.payment_status,
        o.order_status,
        o.created_at,
        u.full_name AS customer_name,
        u.email AS customer_email,

        (
            SELECT COALESCE(SUM(oi.quantity), 0)
            FROM order_items oi
            WHERE oi.order_id = o.order_id
        ) AS item_count

    FROM orders o

    INNER JOIN users u
        ON u.user_id = o.user_id

    $whereSQL

    ORDER BY o.created_at DESC, o.order_id DESC
";

$listStmt = $conn->prepare($sql);

if (!empty($params)) {
    $listStmt->bind_param($types, ...$params);
}

$listStmt->execute();

$ordersResult = $listStmt->get_result();

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Order Management | StyleHub Admin</title>

    <!-- SHARED ADMIN STYLESHEET -->
    <link rel="stylesheet" href="assets/admin.css">

    <!-- ORDER PAGE STYLESHEET -->
    <link rel="stylesheet" href="assets/orders.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Poppins:wght@400;500;600;700&display=swap"
          rel="stylesheet">

</head>

<body>

<?php

$activePage = "orders";
include "includes/sidebar.php";

?>


<main class="admin-content">

    <section class="page-heading">

        <span class="eyebrow">SALES MANAGEMENT</span>

        <h1>Order Management</h1>

        <p>
            View customer orders, delivery information and update order progress.
        </p>

    </section>


    <!-- ORDER SUMMARY -->

    <section class="order-summary">

        <div class="order-summary-card">

            <span>Total Orders</span>

            <strong><?= number_format($totalOrders) ?></strong>

        </div>


        <div class="order-summary-card pending-card">

            <span>Pending Orders</span>

            <strong><?= number_format($pendingOrders) ?></strong>

        </div>


        <div class="order-summary-card processing-card">

            <span>Processing / Shipped</span>

            <strong><?= number_format($processingOrders) ?></strong>

        </div>


        <div class="order-summary-card completed-card">

            <span>Delivered Orders</span>

            <strong><?= number_format($completedOrders) ?></strong>

        </div>

    </section>


    <!-- ALERTS -->

    <?php if ($successMessage !== ""): ?>

        <div class="order-alert success-alert">
            <?= orderEscape($successMessage) ?>
        </div>

    <?php endif; ?>


    <?php if (!empty($errors)): ?>

        <div class="order-alert error-alert">

            <?php foreach ($errors as $error): ?>

                <div><?= orderEscape($error) ?></div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>


    <!-- ORDER DETAILS -->

    <?php if ($viewId): ?>

        <?php if ($viewOrder): ?>

            <section class="order-panel">

                <div class="order-panel-heading">

                    <div>

                        <h2>
                            Order #<?= (int)$viewOrder["order_id"] ?>
                        </h2>

                        <p>
                            Placed on
                            <?= orderEscape(date(
                                "d M Y, h:i A",
                                strtotime($viewOrder["created_at"])
                            )) ?>
                        </p>

                    </div>

                    <a href="orders.php" class="back-orders-button">
                        Back to Orders
                    </a>

                </div>


                <div class="order-detail-grid">

                    <div class="detail-card">

                        <h3>Customer Information</h3>

                        <p>
                            <strong>Name:</strong>
                            <?= orderEscape($viewOrder["customer_name"]) ?>
                        </p>

                        <p>
                            <strong>Email:</strong>
                            <?= orderEscape($viewOrder["customer_email"]) ?>
                        </p>

                    </div>


                    <div class="detail-card">

                        <h3>Delivery Information</h3>

                        <p>
                            <strong>Recipient:</strong>
                            <?= orderEscape($viewOrder["recipient_name"]) ?>
                        </p>

                        <p>
                            <strong>Phone:</strong>
                            <?= orderEscape($viewOrder["delivery_phone"]) ?>
                        </p>

                        <p>
                            <strong>Address:</strong>
                        </p>

                        <div class="delivery-address">
                            <?= nl2br(orderEscape($viewOrder["delivery_address"])) ?>
                        </div>

                    </div>


                    <div class="detail-card">

                        <h3>Payment Information</h3>

                        <p>
                            <strong>Method:</strong>
                            <?= orderEscape($viewOrder["payment_method"]) ?>
                        </p>

                        <p>
                            <strong>Payment Status:</strong>
                            <span class="payment-status <?= orderEscape($viewOrder["payment_status"]) ?>">
                                <?= orderEscape(ucfirst($viewOrder["payment_status"])) ?>
                            </span>
                        </p>

                        <p>
                            <strong>Order Status:</strong>
                            <?= orderEscape(ucfirst($viewOrder["order_status"])) ?>
                        </p>

                    </div>

                </div>


                <!-- ORDER ITEMS -->

                <div class="order-items-section">

                    <h3>Purchased Products</h3>

                    <div class="order-table-wrapper">

                        <table class="order-table">

                            <thead>

                                <tr>
                                    <th>Product</th>
                                    <th>Size</th>
                                    <th>Colour</th>
                                    <th>Quantity</th>
                                    <th>Unit Price</th>
                                    <th>Subtotal</th>
                                </tr>

                            </thead>


                            <tbody>

                                <?php foreach ($orderItems as $item): ?>

                                    <tr>

                                        <td class="order-product-name">
                                            <?= orderEscape($item["product_name"]) ?>
                                        </td>

                                        <td><?= orderEscape($item["size"]) ?></td>

                                        <td><?= orderEscape($item["colour"]) ?></td>

                                        <td><?= number_format((int)$item["quantity"]) ?></td>

                                        <td>
                                            LKR <?= number_format((float)$item["unit_price"], 2) ?>
                                        </td>

                                        <td>
                                            LKR <?= number_format((float)$item["line_total"], 2) ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>


                    <div class="order-total-box">

                        <p>
                            Subtotal:
                            <strong>
                                LKR <?= number_format((float)$viewOrder["subtotal"], 2) ?>
                            </strong>
                        </p>

                        <p>
                            Delivery:
                            <strong>
                                LKR <?= number_format((float)$viewOrder["shipping_fee"], 2) ?>
                            </strong>
                        </p>

                        <p class="grand-total">
                            Total:
                            <strong>
                                LKR <?= number_format((float)$viewOrder["total_amount"], 2) ?>
                            </strong>
                        </p>

                    </div>

                </div>


                <!-- UPDATE ORDER STATUS -->

                <div class="update-order-section">

                    <h3>Update Order Status</h3>

                    <?php if (
                        $viewOrder["order_status"] === "cancelled" ||
                        $viewOrder["order_status"] === "delivered"
                    ): ?>

                        <p class="status-locked-message">
                            This order has reached a final status and cannot be changed.
                        </p>

                    <?php else: ?>

                        <form method="POST" action="orders.php?view=<?= (int)$viewOrder["order_id"] ?>"
                              class="status-update-form">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= orderEscape($csrfToken) ?>"
                            >

                            <input
                                type="hidden"
                                name="order_id"
                                value="<?= (int)$viewOrder["order_id"] ?>"
                            >

                            <select name="order_status" required>

                                <?php foreach ($allowedStatuses as $status): ?>

                                    <option
                                        value="<?= orderEscape($status) ?>"
                                        <?= $viewOrder["order_status"] === $status ? "selected" : "" ?>
                                    >
                                        <?= orderEscape(ucfirst($status)) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <button type="submit" name="update_status">
                                UPDATE STATUS
                            </button>

                        </form>

                        <small class="status-note">
                            Cancelling an order restores its purchased quantities to stock.
                            Cancelled and delivered orders cannot be reopened.
                        </small>

                    <?php endif; ?>

                </div>

            </section>

        <?php else: ?>

            <div class="order-alert error-alert">
                The requested order could not be found.
            </div>

        <?php endif; ?>

    <?php endif; ?>


    <!-- ORDER LIST -->

    <section class="order-panel">

        <div class="order-panel-heading">

            <div>

                <h2>All Orders</h2>

                <p>
                    Search and manage orders placed by your customers.
                </p>

            </div>

        </div>


        <form method="GET" action="orders.php" class="order-filter-form">

            <input
                type="search"
                name="search"
                value="<?= orderEscape($search) ?>"
                placeholder="Search order number, customer or email..."
            >


            <select name="status">

                <option value="all" <?= $statusFilter === "all" ? "selected" : "" ?>>
                    All Statuses
                </option>

                <?php foreach ($allowedStatuses as $status): ?>

                    <option
                        value="<?= orderEscape($status) ?>"
                        <?= $statusFilter === $status ? "selected" : "" ?>
                    >
                        <?= orderEscape(ucfirst($status)) ?>
                    </option>

                <?php endforeach; ?>

            </select>


            <button type="submit">FILTER</button>

            <a href="orders.php">Reset</a>

        </form>


        <div class="order-table-wrapper">

            <table class="order-table">

                <thead>

                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Items</th>
                        <th>Total Amount</th>
                        <th>Payment</th>
                        <th>Order Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>

                </thead>


                <tbody>

                    <?php if ($ordersResult->num_rows > 0): ?>

                        <?php while ($order = $ordersResult->fetch_assoc()): ?>

                            <tr>

                                <td class="order-id">
                                    #<?= (int)$order["order_id"] ?>
                                </td>


                                <td>

                                    <strong class="customer-name">
                                        <?= orderEscape($order["customer_name"]) ?>
                                    </strong>

                                    <small class="customer-email">
                                        <?= orderEscape($order["customer_email"]) ?>
                                    </small>

                                </td>


                                <td>
                                    <?= number_format((int)$order["item_count"]) ?>
                                </td>


                                <td class="order-amount">
                                    LKR <?= number_format((float)$order["total_amount"], 2) ?>
                                </td>


                                <td>

                                    <span class="payment-method">
                                        <?= orderEscape($order["payment_method"]) ?>
                                    </span>

                                    <small class="payment-status <?= orderEscape($order["payment_status"]) ?>">
                                        <?= orderEscape(ucfirst($order["payment_status"])) ?>
                                    </small>

                                </td>


                                <td>

                                    <span class="order-status <?= orderEscape($order["order_status"]) ?>">
                                        <?= orderEscape(ucfirst($order["order_status"])) ?>
                                    </span>

                                </td>


                                <td class="order-date">

                                    <?= orderEscape(date(
                                        "d M Y",
                                        strtotime($order["created_at"])
                                    )) ?>

                                </td>


                                <td>

                                    <a
                                        href="orders.php?view=<?= (int)$order["order_id"] ?>"
                                        class="view-order-button"
                                    >
                                        View Details
                                    </a>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="8" class="empty-orders">
                                No orders found.
                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


    <footer class="orders-footer">

        &copy; <?= date("Y") ?> StyleHub. Administration Panel.

    </footer>

</main>

</body>
</html>
