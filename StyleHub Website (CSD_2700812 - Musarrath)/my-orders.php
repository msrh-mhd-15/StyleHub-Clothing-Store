
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "config/database.php";

// Require customer login.
if (empty($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];

$pageTitle = "My Orders | StyleHub";

// Get this customer's orders only.
$orders = [];

$orderStmt = $conn->prepare(
    "SELECT
        order_id,
        recipient_name,
        delivery_address,
        subtotal,
        shipping_fee,
        total_amount,
        payment_method,
        payment_status,
        order_status,
        created_at
     FROM orders
     WHERE user_id = ?
     ORDER BY created_at DESC"
);

if (!$orderStmt) {
    die("Unable to load orders. Please check the database query.");
}

$orderStmt->bind_param("i", $userId);
$orderStmt->execute();

$orderResult = $orderStmt->get_result();

while ($order = $orderResult->fetch_assoc()) {
    $orders[] = $order;
}

$orderStmt->close();

// Load the purchased items for each order.
foreach ($orders as &$order) {

    $orderItems = [];

    $itemStmt = $conn->prepare(
        "SELECT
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

    if ($itemStmt) {
        $orderId = (int) $order["order_id"];

        $itemStmt->bind_param("i", $orderId);
        $itemStmt->execute();

        $itemResult = $itemStmt->get_result();

        while ($item = $itemResult->fetch_assoc()) {
            $orderItems[] = $item;
        }

        $itemStmt->close();
    }

    $order["items"] = $orderItems;
}

unset($order);

// Helper for safe HTML output.
function orderEscape($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

// Allow only known status classes.
function orderStatusClass($status) {
    $allowed = [
        "pending",
        "confirmed",
        "shipped",
        "delivered",
        "cancelled"
    ];

    $status = strtolower((string)$status);

    return in_array($status, $allowed, true)
        ? $status
        : "pending";
}

require_once "includes/header.php";
?>

<section class="my-orders-page">

    <div class="my-orders-hero">
        <div class="my-orders-container">

            <p class="orders-eyebrow">YOUR STYLEHUB ACCOUNT</p>

            <div class="orders-hero-row">
                <div>
                    <h1>My <span>Orders.</span></h1>
                    <p>
                        View your purchases, check order progress
                        and review your shopping history.
                    </p>
                </div>

                <div class="orders-count">
                    <strong><?= count($orders) ?></strong>
                    <span>TOTAL ORDERS</span>
                </div>
            </div>

        </div>
    </div>


    <div class="my-orders-container orders-main">

        <div class="orders-heading">
            <div>
                <p class="orders-eyebrow">YOUR SHOPPING HISTORY</p>
                <h2>Order History</h2>
            </div>

            <a href="profile.php" class="orders-back-link">
                ← Back to Profile
            </a>
        </div>


        <?php if (empty($orders)): ?>

            <div class="orders-empty">

                <div class="orders-empty-icon">01</div>

                <p class="orders-eyebrow">NOTHING HERE YET</p>

                <h2>You haven't placed any orders.</h2>

                <p>
                    Your StyleHub purchases will appear here
                    after you complete checkout.
                </p>

                <a href="products.php" class="orders-shop-button">
                    Explore Collection <span>→</span>
                </a>

            </div>

        <?php else: ?>

            <div class="orders-list">

                <?php foreach ($orders as $order): ?>

                    <?php
                    $status = strtolower($order["order_status"] ?? "pending");
                    $statusClass = orderStatusClass($status);
                    ?>

                    <article class="order-card">

                        <div class="order-card-header">

                            <div class="order-number">
                                <p>ORDER NUMBER</p>

                                <h3>
                                    #SH<?= str_pad(
                                        (string)$order["order_id"],
                                        6,
                                        "0",
                                        STR_PAD_LEFT
                                    ) ?>
                                </h3>

                                <span>
                                    <?= date(
                                        "d M Y, h:i A",
                                        strtotime($order["created_at"])
                                    ) ?>
                                </span>
                            </div>

                            <div class="order-status <?= orderEscape($statusClass) ?>">
                                <?= orderEscape(ucwords($status)) ?>
                            </div>

                        </div>


                        <div class="order-items">

                            <?php foreach ($order["items"] as $item): ?>

                                <div class="order-item">

                                    <div class="order-item-info">

                                        <h4>
                                            <?= orderEscape($item["product_name"]) ?>
                                        </h4>

                                        <p>
                                            Size: <?= orderEscape($item["size"] ?: "N/A") ?>
                                            <span>•</span>
                                            Colour: <?= orderEscape($item["colour"] ?: "N/A") ?>
                                        </p>

                                        <p>
                                            Quantity:
                                            <?= (int)$item["quantity"] ?>
                                        </p>

                                    </div>

                                    <div class="order-item-price">
                                        LKR <?= number_format(
                                            (float)$item["line_total"],
                                            2
                                        ) ?>
                                    </div>

                                </div>

                            <?php endforeach; ?>

                            <?php if (empty($order["items"])): ?>
                                <p class="order-no-items">
                                    Product details are unavailable for this order.
                                </p>
                            <?php endif; ?>

                        </div>


                        <div class="order-card-footer">

                            <div class="order-payment">

                                <p>
                                    Payment:
                                    <strong>
                                        <?= orderEscape(
                                            str_replace("_", " ", $order["payment_method"])
                                        ) ?>
                                    </strong>
                                </p>

                                <p>
                                    Payment Status:
                                    <strong>
                                        <?= orderEscape(
                                            ucfirst($order["payment_status"])
                                        ) ?>
                                    </strong>
                                </p>

                            </div>

                            <div class="order-total">

                                <div>
                                    <span>Subtotal</span>
                                    <strong>
                                        LKR <?= number_format(
                                            (float)$order["subtotal"],
                                            2
                                        ) ?>
                                    </strong>
                                </div>

                                <div>
                                    <span>Delivery</span>
                                    <strong>
                                        LKR <?= number_format(
                                            (float)$order["shipping_fee"],
                                            2
                                        ) ?>
                                    </strong>
                                </div>

                                <div class="order-grand-total">
                                    <span>Total Amount</span>
                                    <strong>
                                        LKR <?= number_format(
                                            (float)$order["total_amount"],
                                            2
                                        ) ?>
                                    </strong>
                                </div>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <div class="orders-bottom-banner">

            <div>
                <h2>Looking for something new?</h2>
                <p>Discover more styles from the StyleHub collection.</p>
            </div>

            <a href="products.php">
                Continue Shopping <span>→</span>
            </a>

        </div>

    </div>

</section>

<?php require_once "includes/footer.php"; ?>
