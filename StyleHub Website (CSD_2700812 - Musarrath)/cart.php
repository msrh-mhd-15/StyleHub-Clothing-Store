
<?php

// ==========================================
// STYLEHUB SHOPPING CART
// ==========================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = "Shopping Bag | StyleHub";

require_once "config/database.php";

// ------------------------------------------
// INITIALISE CART AND SECURITY TOKEN
// ------------------------------------------

if (!isset($_SESSION["cart"]) || !is_array($_SESSION["cart"])) {
    $_SESSION["cart"] = [];
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$cartError = "";

// ------------------------------------------
// PROCESS CART ACTIONS
// ------------------------------------------

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submittedToken = $_POST["csrf_token"] ?? "";

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION["csrf_token"], $submittedToken)
    ) {

        $cartError = "Security verification failed. Please refresh the page.";

    } else {

        $action = $_POST["action"] ?? "";

        // ----------------------------------
        // REMOVE PRODUCT
        // ----------------------------------

        if ($action === "remove") {

            $variantId = filter_var(
                $_POST["variant_id"] ?? null,
                FILTER_VALIDATE_INT
            );

            if (
                $variantId &&
                isset($_SESSION["cart"][$variantId])
            ) {

                unset($_SESSION["cart"][$variantId]);

                header("Location: cart.php?removed=1");
                exit;

            } else {

                $cartError = "The selected cart item could not be found.";

            }

        }

        // ----------------------------------
        // UPDATE PRODUCT QUANTITY
        // ----------------------------------

        elseif ($action === "update") {

            $variantId = filter_var(
                $_POST["variant_id"] ?? null,
                FILTER_VALIDATE_INT
            );

            $quantity = filter_var(
                $_POST["quantity"] ?? null,
                FILTER_VALIDATE_INT
            );

            if (
                !$variantId ||
                !isset($_SESSION["cart"][$variantId])
            ) {

                $cartError = "The selected cart item could not be found.";

            } elseif (!$quantity || $quantity < 1) {

                $cartError = "Please enter a valid quantity.";

            } else {

                // Check current stock in MySQL
                $stockSQL = "
                    SELECT
                        pv.stock_quantity

                    FROM product_variants pv

                    INNER JOIN products p
                        ON pv.product_id = p.product_id

                    WHERE pv.variant_id = ?
                      AND p.is_active = 1

                    LIMIT 1
                ";

                $stockStmt = $conn->prepare($stockSQL);

                $stockStmt->bind_param("i", $variantId);

                $stockStmt->execute();

                $stockResult = $stockStmt->get_result();

                $stockData = $stockResult->fetch_assoc();

                $stockStmt->close();

                if (!$stockData) {

                    unset($_SESSION["cart"][$variantId]);

                    $cartError = "This product is no longer available.";

                } else {

                    $availableStock = (int)$stockData["stock_quantity"];

                    if ($availableStock < 1) {

                        unset($_SESSION["cart"][$variantId]);

                        $cartError = "This product option is out of stock and has been removed.";

                    } elseif ($quantity > $availableStock) {

                        $cartError = "Only "
                            . $availableStock
                            . " item(s) are currently available.";

                    } else {

                        $_SESSION["cart"][$variantId]["quantity"] = $quantity;

                        header("Location: cart.php?updated=1");
                        exit;

                    }
                }
            }

        } else {

            $cartError = "Invalid cart action.";

        }
    }
}


// ------------------------------------------
// LOAD CART PRODUCTS FROM MYSQL
// ------------------------------------------

$cartItems = [];

$cartSubtotal = 0.00;

$totalCartQuantity = 0;

$cartNotice = "";

if (isset($_GET["updated"])) {
    $cartNotice = "Your cart quantity has been updated.";
}

if (isset($_GET["removed"])) {
    $cartNotice = "The product has been removed from your shopping bag.";
}

foreach ($_SESSION["cart"] as $variantId => $cartEntry) {

    $variantId = (int)$variantId;

    $quantity = (int)($cartEntry["quantity"] ?? 0);

    if ($variantId < 1 || $quantity < 1) {

        unset($_SESSION["cart"][$variantId]);
        continue;

    }

    // Retrieve current product and variant details
    $itemSQL = "

        SELECT
            pv.variant_id,
            pv.product_id,
            pv.size,
            pv.colour,
            pv.sku,
            pv.stock_quantity,
            pv.price_override,

            p.product_name,
            p.base_price,

            c.category_name,

            (
                SELECT pi.image_path
                FROM product_images pi
                WHERE pi.product_id = p.product_id
                ORDER BY
                    pi.is_primary DESC,
                    pi.display_order ASC,
                    pi.image_id ASC
                LIMIT 1
            ) AS image_path

        FROM product_variants pv

        INNER JOIN products p
            ON pv.product_id = p.product_id

        INNER JOIN categories c
            ON p.category_id = c.category_id

        WHERE pv.variant_id = ?
          AND p.is_active = 1

        LIMIT 1

    ";

    $itemStmt = $conn->prepare($itemSQL);

    $itemStmt->bind_param("i", $variantId);

    $itemStmt->execute();

    $itemResult = $itemStmt->get_result();

    $item = $itemResult->fetch_assoc();

    $itemStmt->close();


    // Remove products that no longer exist
    if (!$item) {

        unset($_SESSION["cart"][$variantId]);

        $cartNotice = "An unavailable product was removed from your cart.";

        continue;

    }


    $availableStock = (int)$item["stock_quantity"];


    // Remove products that are now out of stock
    if ($availableStock < 1) {

        unset($_SESSION["cart"][$variantId]);

        $cartNotice = "An out-of-stock product was removed from your cart.";

        continue;

    }


    // Correct quantity if stock has decreased
    if ($quantity > $availableStock) {

        $quantity = $availableStock;

        $_SESSION["cart"][$variantId]["quantity"] = $quantity;

        $cartNotice = "A cart quantity was adjusted to match available stock.";

    }


    // Determine product price
    $unitPrice = $item["price_override"] !== null
        ? (float)$item["price_override"]
        : (float)$item["base_price"];


    $lineTotal = $unitPrice * $quantity;

    $item["quantity"] = $quantity;

    $item["unit_price"] = $unitPrice;

    $item["line_total"] = $lineTotal;

    $cartItems[] = $item;

    $cartSubtotal += $lineTotal;

    $totalCartQuantity += $quantity;

}


// ------------------------------------------
// DISPLAY HEADER
// ------------------------------------------

require_once "includes/header.php";

?>

<!-- ======================================
     CART HERO
====================================== -->

<section class="cart-hero">

    <div>

        <span class="cart-eyebrow">
            YOUR STYLEHUB SHOPPING BAG
        </span>

        <h1>
            Your shopping<br>
            <em>bag.</em>
        </h1>

        <p>
            Review your selected pieces before continuing to checkout.
        </p>

    </div>

    <div class="cart-hero-number">
        <strong><?= count($cartItems) ?></strong>
        <span>DIFFERENT ITEMS</span>
    </div>

</section>


<!-- ======================================
     CART MAIN CONTENT
====================================== -->

<section class="cart-section">

    <div class="cart-main-heading">

        <div>

            <span class="cart-eyebrow">
                YOUR SELECTION
            </span>

            <h2>Shopping bag</h2>

        </div>

        <span class="cart-item-count">
            <?= $totalCartQuantity ?>
            <?= $totalCartQuantity === 1 ? "ITEM" : "ITEMS" ?>
        </span>

    </div>


    <?php if ($cartError !== ""): ?>

        <div class="cart-message cart-error">
            <?= htmlspecialchars($cartError) ?>
        </div>

    <?php endif; ?>


    <?php if ($cartNotice !== ""): ?>

        <div class="cart-message cart-success">
            <?= htmlspecialchars($cartNotice) ?>
        </div>

    <?php endif; ?>


    <?php if (!empty($cartItems)): ?>

        <div class="cart-layout">


            <!-- CART PRODUCT LIST -->

            <div class="cart-products">

                <?php foreach ($cartItems as $item): ?>

                    <article class="cart-product">

                        <div class="cart-product-image">

                            <?php if (!empty($item["image_path"])): ?>

                                <img
                                    src="<?= htmlspecialchars($item["image_path"]) ?>"
                                    alt="<?= htmlspecialchars($item["product_name"]) ?>"
                                >

                            <?php else: ?>

                                <div class="cart-no-image">
                                    STYLEHUB
                                </div>

                            <?php endif; ?>

                        </div>


                        <div class="cart-product-info">

                            <span class="cart-product-category">
                                <?= htmlspecialchars($item["category_name"]) ?>
                            </span>

                            <h3>
                                <?= htmlspecialchars($item["product_name"]) ?>
                            </h3>

                            <p class="cart-product-variant">
                                Size: <?= htmlspecialchars($item["size"]) ?>
                                <span>·</span>
                                Colour: <?= htmlspecialchars($item["colour"]) ?>
                            </p>

                            <p class="cart-product-stock">
                                <?= (int)$item["stock_quantity"] ?> available
                            </p>

                            <strong class="cart-product-price">
                                LKR <?= number_format($item["unit_price"], 2) ?>
                            </strong>


                            <div class="cart-product-controls">

                                <!-- UPDATE QUANTITY -->

                                <form method="POST" action="cart.php" class="cart-quantity-form">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="update"
                                    >

                                    <input
                                        type="hidden"
                                        name="variant_id"
                                        value="<?= (int)$item["variant_id"] ?>"
                                    >

                                    <label
                                        for="quantity-<?= (int)$item["variant_id"] ?>"
                                    >
                                        QTY
                                    </label>

                                    <input
                                        type="number"
                                        id="quantity-<?= (int)$item["variant_id"] ?>"
                                        name="quantity"
                                        value="<?= (int)$item["quantity"] ?>"
                                        min="1"
                                        max="<?= (int)$item["stock_quantity"] ?>"
                                        required
                                    >

                                    <button type="submit">
                                        UPDATE
                                    </button>

                                </form>


                                <!-- REMOVE PRODUCT -->

                                <form method="POST" action="cart.php">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="remove"
                                    >

                                    <input
                                        type="hidden"
                                        name="variant_id"
                                        value="<?= (int)$item["variant_id"] ?>"
                                    >

                                    <button
    type="submit"
    class="cart-remove-button"
    aria-label="Remove <?= htmlspecialchars($item["product_name"]) ?> from cart"
    title="Remove item"
>
    <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m4 4v6m6-6v6"
              fill="none"
              stroke="currentColor"
              stroke-width="1.6"
              stroke-linecap="round"
              stroke-linejoin="round"/>
    </svg>
    <span>Remove</span>
</button>

                                </form>

                            </div>

                        </div>


                        <div class="cart-line-total">

                            <span>ITEM TOTAL</span>

                            <strong>
                                LKR <?= number_format($item["line_total"], 2) ?>
                            </strong>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>


            <!-- ORDER SUMMARY -->

            <aside class="cart-summary">

                <span class="cart-eyebrow">
                    ORDER OVERVIEW
                </span>

                <h3>Order summary</h3>


                <div class="cart-summary-row">

                    <span>Products</span>

                    <span><?= $totalCartQuantity ?></span>

                </div>


                <div class="cart-summary-row">

                    <span>ESTIMATED TOTAL</span>

                    <strong>
                        LKR <?= number_format($cartSubtotal, 2) ?>
                    </strong>

                </div>


                <div class="cart-summary-row">

                    <span>Delivery</span>

                    <span>Calculated at checkout</span>

                </div>


                <div class="cart-summary-divider"></div>


                <div class="cart-summary-total">

                    <span>SUBTOTAL</span>

                    <strong>
                        LKR <?= number_format($cartSubtotal, 2) ?>
                    </strong>

                </div>


                <p class="cart-summary-note">
                    Delivery charges will be calculated after
                    you provide your delivery address.
                </p>


                <a
                    href="checkout.php"
                    class="cart-checkout-button"
                >
                    PROCEED TO CHECKOUT
                    <span>→</span>
                </a>


                <a
                    href="products.php"
                    class="cart-continue-link"
                >
                    ← CONTINUE SHOPPING
                </a>


                <div class="cart-security-note">
                    <span>◇</span>
                    Your order will be reviewed before confirmation.
                </div>

            </aside>

        </div>


    <?php else: ?>


        <!-- EMPTY CART -->

<div class="cart-empty">

    <div class="cart-empty-icon">
        <svg viewBox="0 0 48 48" aria-hidden="true">
            <path d="M10 17h28l-2 26H12L10 17Z"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.8"
                  stroke-linejoin="round"/>
            <path d="M17 18v-5a7 7 0 0 1 14 0v5"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.8"
                  stroke-linecap="round"/>
        </svg>
    </div>

    <span class="cart-eyebrow">YOUR BAG IS WAITING</span>

    <h2>
        Your next favourite<br>
        is waiting to be found.
    </h2>

    <p>
        Your shopping bag is currently empty.
        Explore our collection and discover clothing and accessories
        that match your personal style.
    </p>

    <a href="products.php" class="cart-empty-button">
        EXPLORE THE COLLECTION
        <span>→</span>
    </a>

    <a href="products.php" class="cart-empty-secondary">
        Browse all products
    </a>

</div>

<!-- CART FOOTER BANNER -->

<section class="cart-bottom-banner">

    <div class="cart-banner-content">
        <span class="cart-eyebrow">THE STYLEHUB EDIT</span>

        <h2>
            A little style.<br>
            A lot of personality.
        </h2>

        <p>
            Find pieces that make everyday dressing feel special.
        </p>
    </div>

    <a href="products.php" class="cart-banner-button">
        DISCOVER THE COLLECTION
        <span>→</span>
    </a>

</section>

    <?php endif; ?>