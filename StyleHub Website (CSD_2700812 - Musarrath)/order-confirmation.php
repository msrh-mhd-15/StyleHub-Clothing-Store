
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "config/database.php";

// Customers must be signed in to view an order.
if (empty($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];
$orderId = filter_var($_GET["order_id"] ?? null, FILTER_VALIDATE_INT);

$order = null;
$orderItems = [];

if ($orderId && $orderId > 0) {

    // Retrieve the order only if it belongs to the signed-in customer.
    $orderStmt = $conn->prepare(
        "SELECT
            order_id,
            recipient_name,
            delivery_phone,
            delivery_address,
            subtotal,
            shipping_fee,
            total_amount,
            payment_method,
            payment_status,
            order_status,
            created_at
         FROM orders
         WHERE order_id = ? AND user_id = ?
         LIMIT 1"
    );

    $orderStmt->bind_param("ii", $orderId, $userId);
    $orderStmt->execute();

    $orderResult = $orderStmt->get_result();
    $order = $orderResult->fetch_assoc();

    $orderStmt->close();

    if ($order) {

        // Retrieve the products saved in this order.
        $itemsStmt = $conn->prepare(
            "SELECT
                oi.product_name,
                oi.size,
                oi.colour,
                oi.quantity,
                oi.unit_price,
                oi.line_total,
                (
                    SELECT pi.image_path
                    FROM product_images pi
                    INNER JOIN product_variants pv2
                        ON pv2.product_id = pi.product_id
                    WHERE pv2.variant_id = oi.variant_id
                    ORDER BY
                        pi.is_primary DESC,
                        pi.display_order ASC,
                        pi.image_id ASC
                    LIMIT 1
                ) AS image_path
             FROM order_items oi
             WHERE oi.order_id = ?
             ORDER BY oi.order_item_id ASC"
        );

        $itemsStmt->bind_param("i", $orderId);
        $itemsStmt->execute();

        $itemsResult = $itemsStmt->get_result();

        while ($item = $itemsResult->fetch_assoc()) {
            $orderItems[] = $item;
        }

        $itemsStmt->close();
    }
}

$pageTitle = "Order Confirmation | StyleHub";

require_once "includes/header.php";
?>

<section class="confirmation-section">
    <div class="confirmation-container">

        <?php if (!$order): ?>

            <div class="confirmation-not-found">
                <h1>Order Not Found</h1>

                <p>
                    We couldn't find this order in your account.
                    Please check the order number or visit your profile.
                </p>

                <a href="products.php" class="confirmation-button">
                    Continue Shopping
                </a>
            </div>

        <?php else: ?>

            <div class="confirmation-success-heading">
                <div class="confirmation-check-icon">✓</div>

                <p class="confirmation-eyebrow">THANK YOU FOR SHOPPING WITH US</p>

                <h1>Your Order Is Confirmed!</h1>

                <p>
                    Your order has been successfully recorded.
                    Keep your order number for future reference.
                </p>
            </div>

            <div class="confirmation-order-number">
                <span>ORDER NUMBER</span>
                <strong>#<?= (int) $order["order_id"] ?></strong>
                <small>
                    Placed on
                    <?= htmlspecialchars($order["created_at"], ENT_QUOTES, "UTF-8") ?>
                </small>
            </div>

            <div class="confirmation-main-grid">

                <div class="confirmation-details-column">

                    <div class="confirmation-card">
                        <h2>Order Items</h2>

                        <?php if (empty($orderItems)): ?>

                            <p>No order items were found.</p>

                        <?php else: ?>

                            <div class="confirmation-items">

                                <?php foreach ($orderItems as $item): ?>

                                    <div class="confirmation-item">

                                        <?php if (!empty($item["image_path"])): ?>
                                            <img
                                                src="<?= htmlspecialchars($item["image_path"], ENT_QUOTES, "UTF-8") ?>"
                                                alt="<?= htmlspecialchars($item["product_name"], ENT_QUOTES, "UTF-8") ?>"
                                            >
                                        <?php else: ?>
                                            <div class="confirmation-image-placeholder">
                                                StyleHub
                                            </div>
                                        <?php endif; ?>

                                        <div class="confirmation-item-info">
                                            <h3>
                                                <?= htmlspecialchars($item["product_name"], ENT_QUOTES, "UTF-8") ?>
                                            </h3>

                                            <p>
                                                Size:
                                                <?= htmlspecialchars($item["size"], ENT_QUOTES, "UTF-8") ?>
                                            </p>

                                            <p>
                                                Colour:
                                                <?= htmlspecialchars($item["colour"], ENT_QUOTES, "UTF-8") ?>
                                            </p>

                                            <p>Quantity: <?= (int) $item["quantity"] ?></p>
                                        </div>

                                        <strong class="confirmation-item-total">
                                            Rs. <?= number_format((float) $item["line_total"], 2) ?>
                                        </strong>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        <?php endif; ?>
                    </div>

                    <div class="confirmation-card">
                        <h2>Delivery Information</h2>

                        <div class="confirmation-information">
                            <p>
                                <span>Recipient</span>
                                <strong>
                                    <?= htmlspecialchars($order["recipient_name"], ENT_QUOTES, "UTF-8") ?>
                                </strong>
                            </p>

                            <p>
                                <span>Phone Number</span>
                                <strong>
                                    <?= htmlspecialchars($order["delivery_phone"], ENT_QUOTES, "UTF-8") ?>
                                </strong>
                            </p>

                            <p>
                                <span>Delivery Address</span>
                                <strong>
                                    <?= nl2br(htmlspecialchars($order["delivery_address"], ENT_QUOTES, "UTF-8")) ?>
                                </strong>
                            </p>
                        </div>
                    </div>

                </div>

                <aside class="confirmation-summary">

                    <h2>Order Summary</h2>

                    <div class="confirmation-information">
                        <p>
                            <span>Payment Method</span>
                            <strong>
                                <?= $order["payment_method"] === "COD"
                                    ? "Cash on Delivery"
                                    : "Demo Card (Simulation)" ?>
                            </strong>
                        </p>

                        <p>
                            <span>Payment Status</span>
                            <strong>
                                <?= htmlspecialchars(ucfirst($order["payment_status"]), ENT_QUOTES, "UTF-8") ?>
                            </strong>
                        </p>

                        <p>
                            <span>Order Status</span>
                            <strong>
                                <?= htmlspecialchars(ucfirst($order["order_status"]), ENT_QUOTES, "UTF-8") ?>
                            </strong>
                        </p>
                    </div>

                    <div class="confirmation-total-row">
                        <span>Subtotal</span>
                        <strong>
                            Rs. <?= number_format((float) $order["subtotal"], 2) ?>
                        </strong>
                    </div>

                    <div class="confirmation-total-row">
                        <span>Delivery Fee</span>
                        <strong>
                            Rs. <?= number_format((float) $order["shipping_fee"], 2) ?>
                        </strong>
                    </div>

                    <div class="confirmation-grand-total">
                        <span>Total Paid / Due</span>
                        <strong>
                            Rs. <?= number_format((float) $order["total_amount"], 2) ?>
                        </strong>
                    </div>

                    <p class="confirmation-payment-note">
                        <?php if ($order["payment_method"] === "COD"): ?>
                            Please pay the order total when your order is delivered.
                        <?php else: ?>
                            This is a demonstration payment record. No real card payment was processed.
                        <?php endif; ?>
                    </p>

                </aside>

            </div>

            <div class="confirmation-actions">
                <a href="products.php" class="confirmation-button">
                    Continue Shopping
                </a>

                <a href="profile.php" class="confirmation-secondary-button">
                    My Account
                </a>
            </div>

        <?php endif; ?>

    </div>
</section>

<?php require_once "includes/footer.php"; ?>
