
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "config/database.php";

// Checkout is available only to signed-in customers.
if (empty($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$errors = [];
$successOrder = null;

$recipientName = $_SESSION["user_name"] ?? "";
$deliveryPhone = "";
$deliveryAddress = "";
$paymentMethod = "COD";

// Load an order after successful checkout.
if (isset($_GET["placed"])) {
    $placedOrderId = filter_var($_GET["placed"], FILTER_VALIDATE_INT);

    if ($placedOrderId) {
        $successStmt = $conn->prepare(
            "SELECT order_id, total_amount, payment_method, created_at
             FROM orders
             WHERE order_id = ? AND user_id = ?
             LIMIT 1"
        );

        $successStmt->bind_param("ii", $placedOrderId, $userId);
        $successStmt->execute();

        $successResult = $successStmt->get_result();
        $successOrder = $successResult->fetch_assoc();

        $successStmt->close();
    }
}

// Process checkout submission.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $submittedToken = $_POST["csrf_token"] ?? "";

    $recipientName = trim($_POST["recipient_name"] ?? "");
    $deliveryPhone = trim($_POST["delivery_phone"] ?? "");
    $deliveryAddress = trim($_POST["delivery_address"] ?? "");
    $paymentMethod = $_POST["payment_method"] ?? "COD";

    if (
        empty($_SESSION["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $submittedToken)
    ) {
        $errors[] = "Invalid form submission. Please refresh the page and try again.";
    }

    if ($recipientName === "" || strlen($recipientName) > 100) {
        $errors[] = "Enter a recipient name of no more than 100 characters.";
    }

    if ($deliveryPhone === "" || strlen($deliveryPhone) > 20) {
        $errors[] = "Enter a valid delivery phone number of no more than 20 characters.";
    }

    if ($deliveryAddress === "") {
        $errors[] = "Please enter your complete delivery address.";
    }

    if (!in_array($paymentMethod, ["COD", "DEMO_CARD"], true)) {
        $errors[] = "Please select a valid payment method.";
    }

    if (empty($_SESSION["cart"]) || !is_array($_SESSION["cart"])) {
        $errors[] = "Your shopping cart is empty.";
    }

    if (empty($errors)) {
        try {
            $conn->begin_transaction();

            $cart = $_SESSION["cart"];

            // Lock product variants in a consistent order.
            ksort($cart, SORT_NUMERIC);

            $lockedItems = [];
            $subtotal = 0;

            foreach ($cart as $cartVariantId => $cartItem) {
                $variantId = (int) $cartVariantId;
                $quantity = (int) ($cartItem["quantity"] ?? 0);

                if ($variantId <= 0 || $quantity <= 0) {
                    throw new DomainException(
                        "Your cart contains an invalid item. Please review your cart."
                    );
                }

                $variantStmt = $conn->prepare(
                    "SELECT
                        pv.variant_id,
                        pv.size,
                        pv.colour,
                        pv.stock_quantity,
                        pv.price_override,
                        p.product_name,
                        p.base_price,
                        p.is_active
                     FROM product_variants pv
                     INNER JOIN products p ON pv.product_id = p.product_id
                     WHERE pv.variant_id = ?
                     FOR UPDATE"
                );

                $variantStmt->bind_param("i", $variantId);
                $variantStmt->execute();

                $variantResult = $variantStmt->get_result();
                $variant = $variantResult->fetch_assoc();

                $variantStmt->close();

                if (!$variant || (int) $variant["is_active"] !== 1) {
                    throw new DomainException(
                        "A product in your cart is no longer available. Please review your cart."
                    );
                }

                $availableStock = (int) $variant["stock_quantity"];

                if ($availableStock < $quantity) {
                    throw new DomainException(
                        "Not enough stock for " . $variant["product_name"] .
                        ". Available quantity: " . $availableStock .
                        ". Please update your cart."
                    );
                }

                $unitPrice = $variant["price_override"] !== null
                    ? (float) $variant["price_override"]
                    : (float) $variant["base_price"];

                $lineTotal = $unitPrice * $quantity;
                $subtotal += $lineTotal;

                $lockedItems[] = [
                    "variant_id" => $variantId,
                    "product_name" => $variant["product_name"],
                    "size" => $variant["size"],
                    "colour" => $variant["colour"],
                    "quantity" => $quantity,
                    "unit_price" => $unitPrice,
                    "line_total" => $lineTotal
                ];
            }

            if (empty($lockedItems)) {
                throw new DomainException("Your shopping cart is empty.");
            }

            // Temporary prototype delivery charge: free delivery.
            $shippingFee = 0.00;
            $totalAmount = $subtotal + $shippingFee;

            $subtotalValue = number_format($subtotal, 2, ".", "");
            $shippingValue = number_format($shippingFee, 2, ".", "");
            $totalValue = number_format($totalAmount, 2, ".", "");

            // Save the order. address_id is NULL because delivery
            // details are stored directly in this order.
            $orderStmt = $conn->prepare(
                "INSERT INTO orders (
                    user_id,
                    address_id,
                    recipient_name,
                    delivery_phone,
                    delivery_address,
                    subtotal,
                    shipping_fee,
                    total_amount,
                    payment_method
                ) VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?)"
            );

            $orderStmt->bind_param(
                "isssddds",
                $userId,
                $recipientName,
                $deliveryPhone,
                $deliveryAddress,
                $subtotalValue,
                $shippingValue,
                $totalValue,
                $paymentMethod
            );

            $orderStmt->execute();
            $orderId = $conn->insert_id;
            $orderStmt->close();

            // Save each product in the order and reduce its stock.
            $itemStmt = $conn->prepare(
                "INSERT INTO order_items (
                    order_id,
                    variant_id,
                    product_name,
                    size,
                    colour,
                    quantity,
                    unit_price,
                    line_total
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $stockStmt = $conn->prepare(
                "UPDATE product_variants
                 SET stock_quantity = stock_quantity - ?
                 WHERE variant_id = ? AND stock_quantity >= ?"
            );

            foreach ($lockedItems as $item) {
                $itemOrderId = $orderId;
                $itemVariantId = $item["variant_id"];
                $itemName = $item["product_name"];
                $itemSize = $item["size"];
                $itemColour = $item["colour"];
                $itemQuantity = $item["quantity"];
                $itemUnitPrice = $item["unit_price"];
                $itemLineTotal = $item["line_total"];

                $itemStmt->bind_param(
                    "iisssidd",
                    $itemOrderId,
                    $itemVariantId,
                    $itemName,
                    $itemSize,
                    $itemColour,
                    $itemQuantity,
                    $itemUnitPrice,
                    $itemLineTotal
                );

                $itemStmt->execute();

                $stockStmt->bind_param(
                    "iii",
                    $itemQuantity,
                    $itemVariantId,
                    $itemQuantity
                );

                $stockStmt->execute();

                if ($stockStmt->affected_rows !== 1) {
                    throw new DomainException(
                        "Stock changed while placing your order. Please try again."
                    );
                }
            }

            $itemStmt->close();
            $stockStmt->close();

            $conn->commit();

            // Empty the cart only after the order is saved successfully.
            $_SESSION["cart"] = [];

            header("Location: order-confirmation.php?order_id=" . $orderId);
            exit;

        } catch (DomainException $e) {
            $conn->rollback();
            $errors[] = $e->getMessage();

        } catch (Throwable $e) {
            $conn->rollback();
            error_log("StyleHub checkout error: " . $e->getMessage());

            $errors[] = "A system error prevented your order from being placed. Please try again.";
        }
    }
}

// Load current cart items for the checkout summary.
$checkoutItems = [];
$cartSubtotal = 0;

if (!$successOrder && !empty($_SESSION["cart"]) && is_array($_SESSION["cart"])) {
    foreach ($_SESSION["cart"] as $cartVariantId => $cartItem) {
        $variantId = (int) $cartVariantId;
        $quantity = (int) ($cartItem["quantity"] ?? 0);

        if ($variantId <= 0 || $quantity <= 0) {
            continue;
        }

        $displayStmt = $conn->prepare(
            "SELECT
                pv.variant_id,
                pv.size,
                pv.colour,
                pv.stock_quantity,
                pv.price_override,
                p.product_name,
                p.base_price,
                (
                    SELECT pi.image_path
                    FROM product_images pi
                    WHERE pi.product_id = p.product_id
                    ORDER BY pi.is_primary DESC, pi.display_order ASC, pi.image_id ASC
                    LIMIT 1
                ) AS image_path
             FROM product_variants pv
             INNER JOIN products p ON pv.product_id = p.product_id
             WHERE pv.variant_id = ? AND p.is_active = 1
             LIMIT 1"
        );

        $displayStmt->bind_param("i", $variantId);
        $displayStmt->execute();

        $displayResult = $displayStmt->get_result();
        $item = $displayResult->fetch_assoc();

        $displayStmt->close();

        if (!$item) {
            unset($_SESSION["cart"][$cartVariantId]);
            continue;
        }

        $unitPrice = $item["price_override"] !== null
            ? (float) $item["price_override"]
            : (float) $item["base_price"];

        $lineTotal = $unitPrice * $quantity;
        $cartSubtotal += $lineTotal;

        $item["quantity"] = $quantity;
        $item["unit_price"] = $unitPrice;
        $item["line_total"] = $lineTotal;

        $checkoutItems[] = $item;
    }
}

$pageTitle = "Checkout | StyleHub";

require_once "includes/header.php";
?>

<section class="checkout-section">
    <div class="checkout-container">

        <div class="checkout-heading">
            <p class="checkout-eyebrow">STYLEHUB ORDERING</p>
            <h1>Checkout</h1>
            <p>Enter your delivery details and confirm your order.</p>
        </div>

        <?php if ($successOrder): ?>

            <div class="checkout-success-card">
                <div class="checkout-success-icon">✓</div>

                <h2>Order Placed Successfully!</h2>

                <p>
                    Thank you for shopping with StyleHub.
                    Your order has been recorded.
                </p>

                <div class="checkout-order-reference">
                    <span>Order Number</span>
                    <strong>#<?= (int) $successOrder["order_id"] ?></strong>
                </div>

                <div class="checkout-success-details">
                    <p>
                        <span>Total Amount</span>
                        <strong>Rs. <?= number_format((float) $successOrder["total_amount"], 2) ?></strong>
                    </p>

                    <p>
                        <span>Payment Method</span>
                        <strong>
                            <?= $successOrder["payment_method"] === "COD"
                                ? "Cash on Delivery"
                                : "Demo Card (Simulation)" ?>
                        </strong>
                    </p>

                    <p>
                        <span>Order Date</span>
                        <strong><?= htmlspecialchars($successOrder["created_at"], ENT_QUOTES, "UTF-8") ?></strong>
                    </p>
                </div>

                <a href="products.php" class="checkout-primary-button">
                    Continue Shopping
                </a>
            </div>

        <?php else: ?>

            <?php if (!empty($errors)): ?>
                <div class="checkout-error" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <p><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (empty($checkoutItems)): ?>

                <div class="checkout-empty">
                    <h2>Your cart is empty</h2>
                    <p>Add some products before proceeding to checkout.</p>
                    <a href="products.php" class="checkout-primary-button">
                        Browse Products
                    </a>
                </div>

            <?php else: ?>

                <form action="checkout.php" method="POST" class="checkout-layout">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
                    >

                    <div class="checkout-form-column">

                        <div class="checkout-card">
                            <h2>1. Delivery Information</h2>
                            <p class="checkout-card-description">
                                Where should we deliver your order?
                            </p>

                            <div class="checkout-field">
                                <label for="recipient_name">Recipient Name</label>
                                <input
                                    type="text"
                                    id="recipient_name"
                                    name="recipient_name"
                                    maxlength="100"
                                    value="<?= htmlspecialchars($recipientName, ENT_QUOTES, "UTF-8") ?>"
                                    autocomplete="name"
                                    required
                                >
                            </div>

                            <div class="checkout-field">
                                <label for="delivery_phone">Contact Phone Number</label>
                                <input
                                    type="tel"
                                    id="delivery_phone"
                                    name="delivery_phone"
                                    maxlength="20"
                                    value="<?= htmlspecialchars($deliveryPhone, ENT_QUOTES, "UTF-8") ?>"
                                    placeholder="Enter your contact number"
                                    autocomplete="tel"
                                    required
                                >
                            </div>

                            <div class="checkout-field">
                                <label for="delivery_address">Full Delivery Address</label>
                                <textarea
                                    id="delivery_address"
                                    name="delivery_address"
                                    rows="4"
                                    placeholder="House number, street, town, district and postal code"
                                    autocomplete="street-address"
                                    required
                                ><?= htmlspecialchars($deliveryAddress, ENT_QUOTES, "UTF-8") ?></textarea>
                            </div>
                        </div>

                        <div class="checkout-card">
                            <h2>2. Payment Method</h2>
                            <p class="checkout-card-description">
                                Select how you want to pay for your order.
                            </p>

                            <label class="payment-option">
                                <input
                                    type="radio"
                                    name="payment_method"
                                    value="COD"
                                    <?= $paymentMethod === "COD" ? "checked" : "" ?>
                                >
                                <span>
                                    <strong>Cash on Delivery</strong>
                                    <small>Pay when your order is delivered.</small>
                                </span>
                            </label>

                            <label class="payment-option">
                                <input
                                    type="radio"
                                    name="payment_method"
                                    value="DEMO_CARD"
                                    <?= $paymentMethod === "DEMO_CARD" ? "checked" : "" ?>
                                >
                                <span>
                                    <strong>Demo Card Payment</strong>
                                    <small>Simulation only. No real card payment is processed.</small>
                                </span>
                            </label>
                        </div>

                    </div>

                    <aside class="checkout-summary">
                        <h2>Your Order</h2>

                        <div class="checkout-summary-items">
                            <?php foreach ($checkoutItems as $item): ?>
                                <div class="checkout-summary-item">

                                    <?php if (!empty($item["image_path"])): ?>
                                        <img
                                            src="<?= htmlspecialchars($item["image_path"], ENT_QUOTES, "UTF-8") ?>"
                                            alt="<?= htmlspecialchars($item["product_name"], ENT_QUOTES, "UTF-8") ?>"
                                        >
                                    <?php endif; ?>

                                    <div class="checkout-summary-item-info">
                                        <strong>
                                            <?= htmlspecialchars($item["product_name"], ENT_QUOTES, "UTF-8") ?>
                                        </strong>

                                        <small>
                                            Size: <?= htmlspecialchars($item["size"], ENT_QUOTES, "UTF-8") ?>
                                            · Colour: <?= htmlspecialchars($item["colour"], ENT_QUOTES, "UTF-8") ?>
                                        </small>

                                        <small>Quantity: <?= (int) $item["quantity"] ?></small>
                                    </div>

                                    <strong class="checkout-item-price">
                                        Rs. <?= number_format($item["line_total"], 2) ?>
                                    </strong>

                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="checkout-total-row">
                            <span>Subtotal</span>
                            <strong>Rs. <?= number_format($cartSubtotal, 2) ?></strong>
                        </div>

                        <div class="checkout-total-row">
                            <span>Delivery</span>
                            <strong>Free</strong>
                        </div>

                        <div class="checkout-grand-total">
                            <span>Total</span>
                            <strong>Rs. <?= number_format($cartSubtotal, 2) ?></strong>
                        </div>

                        <button type="submit" class="checkout-primary-button checkout-place-order">
                            Place Order
                        </button>

                        <a href="cart.php" class="checkout-back-link">
                            Return to Shopping Cart
                        </a>

                        <p class="checkout-demo-note">
                            Demo Card is a simulated payment option.
                            Do not enter real payment card information.
                        </p>
                    </aside>

                </form>

            <?php endif; ?>

        <?php endif; ?>

    </div>
</section>

<?php require_once "includes/footer.php"; ?>
