
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "config/database.php";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$productId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
$productId = ($productId && $productId > 0) ? $productId : 0;

$product = null;
$images = [];
$variants = [];
$relatedProducts = [];
$cartError = "";

/* GET PRODUCT */

if ($productId > 0) {
    $sql = "
        SELECT p.product_id, p.category_id, p.product_name,
               p.description, p.base_price, p.is_featured,
               c.category_name
        FROM products p
        INNER JOIN categories c ON p.category_id = c.category_id
        WHERE p.product_id = ? AND p.is_active = 1
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

/* PRODUCT NOT FOUND */

if (!$product) {
    http_response_code(404);
    require_once "includes/header.php";
    ?>
    <section class="detail-not-found">
        <span>404</span>
        <h1>Product not found</h1>
        <p>This product may no longer be available.</p>
        <a href="products.php">RETURN TO SHOP</a>
    </section>
    <?php
    require_once "includes/footer.php";
    $conn->close();
    exit;
}

/* GET IMAGES */

$imageSQL = "
    SELECT image_path, alt_text
    FROM product_images
    WHERE product_id = ?
    ORDER BY is_primary DESC, display_order ASC, image_id ASC
";

$imageStmt = $conn->prepare($imageSQL);
$imageStmt->bind_param("i", $productId);
$imageStmt->execute();
$images = $imageStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$imageStmt->close();

$fallbackImages = [
    1 => "https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=1000&q=85",
    2 => "https://images.unsplash.com/photo-1539109136881-3be0616acf4b?auto=format&fit=crop&w=1000&q=85",
    3 => "https://images.unsplash.com/photo-1519238263530-99bdd11df2ea?auto=format&fit=crop&w=1000&q=85",
    4 => "https://images.unsplash.com/photo-1548036328-c9fa89d128fa?auto=format&fit=crop&w=1000&q=85"
];

if (empty($images)) {
    $images[] = [
        "image_path" => $fallbackImages[(int)$product["category_id"]] ?? $fallbackImages[4],
        "alt_text" => $product["product_name"]
    ];
}

/* GET VARIANTS */

$variantSQL = "
    SELECT variant_id, size, colour, stock_quantity, price_override
    FROM product_variants
    WHERE product_id = ?
    ORDER BY variant_id ASC
";

$variantStmt = $conn->prepare($variantSQL);
$variantStmt->bind_param("i", $productId);
$variantStmt->execute();
$variants = $variantStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$variantStmt->close();

/* PREPARE VARIANT DATA FOR JAVASCRIPT */

$variantData = [];

$sizes = [];
$colours = [];
$totalStock = 0;

foreach ($variants as $variant) {
    $size = trim((string)$variant["size"]);
    $colour = trim((string)$variant["colour"]);
    $stock = (int)$variant["stock_quantity"];

    $price = $variant["price_override"] !== null
        ? (float)$variant["price_override"]
        : (float)$product["base_price"];

    $variantData[] = [
        "id" => (int)$variant["variant_id"],
        "size" => $size,
        "colour" => $colour,
        "stock" => $stock,
        "price" => $price
    ];

    if (!in_array($size, $sizes, true)) {
        $sizes[] = $size;
    }

    if (!in_array($colour, $colours, true)) {
        $colours[] = $colour;
    }

    $totalStock += $stock;
}

/* ADD TO CART */

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["add_to_cart"])
) {
    $submittedToken = (string)($_POST["csrf_token"] ?? "");

    if (!hash_equals($_SESSION["csrf_token"], $submittedToken)) {
        $cartError = "Security verification failed. Please refresh the page.";
    } else {
        $variantId = filter_input(INPUT_POST, "variant_id", FILTER_VALIDATE_INT);
        $quantity = filter_input(INPUT_POST, "quantity", FILTER_VALIDATE_INT);

        if (!$variantId || $variantId < 1) {
            $cartError = "Please select a valid size and colour.";
        } elseif (!$quantity || $quantity < 1) {
            $cartError = "Please select a valid quantity.";
        } else {
            $checkSQL = "
                SELECT variant_id, stock_quantity
                FROM product_variants
                WHERE variant_id = ? AND product_id = ?
                LIMIT 1
            ";

            $checkStmt = $conn->prepare($checkSQL);
            $checkStmt->bind_param("ii", $variantId, $productId);
            $checkStmt->execute();
            $selectedVariant = $checkStmt->get_result()->fetch_assoc();
            $checkStmt->close();

            if (!$selectedVariant) {
                $cartError = "The selected product option is invalid.";
            } else {
                $availableStock = (int)$selectedVariant["stock_quantity"];

                if ($availableStock < 1) {
                    $cartError = "This product option is out of stock.";
                } elseif ($quantity > $availableStock) {
                    $cartError = "Only " . $availableStock . " item(s) are available.";
                } else {
                    if (!isset($_SESSION["cart"]) || !is_array($_SESSION["cart"])) {
                        $_SESSION["cart"] = [];
                    }

                    $existingQuantity = isset($_SESSION["cart"][$variantId])
                        ? (int)$_SESSION["cart"][$variantId]["quantity"]
                        : 0;

                    $newQuantity = $existingQuantity + $quantity;

                    if ($newQuantity > $availableStock) {
                        $cartError = "Only " . $availableStock .
                            " item(s) are available in total.";
                    } else {
                        $_SESSION["cart"][$variantId] = [
                            "quantity" => $newQuantity
                        ];

                        header("Location: product-details.php?id=" .
                            $productId . "&added=1");
                        exit;
                    }
                }
            }
        }
    }
}

/* RELATED PRODUCTS */

$relatedSQL = "
    SELECT
        p.product_id,
        p.product_name,
        p.base_price,
        c.category_name,
        (
            SELECT pi.image_path
            FROM product_images pi
            WHERE pi.product_id = p.product_id
            ORDER BY pi.is_primary DESC, pi.display_order ASC, pi.image_id ASC
            LIMIT 1
        ) AS image_path
    FROM products p
    INNER JOIN categories c ON p.category_id = c.category_id
    WHERE p.category_id = ?
      AND p.product_id != ?
      AND p.is_active = 1
    ORDER BY p.is_featured DESC, p.product_id DESC
    LIMIT 4
";

$relatedStmt = $conn->prepare($relatedSQL);
$relatedStmt->bind_param("ii", $product["category_id"], $productId);
$relatedStmt->execute();
$relatedProducts = $relatedStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$relatedStmt->close();

$basePrice = (float)$product["base_price"];
$pageTitle = $product["product_name"] . " | StyleHub";

require_once "includes/header.php";
?>

<!-- BREADCRUMB -->

<div class="detail-breadcrumb">
    <a href="index.php">Home</a>
    <span>/</span>
    <a href="products.php">Shop</a>
    <span>/</span>
    <span><?= htmlspecialchars($product["product_name"], ENT_QUOTES, "UTF-8") ?></span>
</div>

<!-- MAIN PRODUCT SECTION -->

<section class="product-detail-section">

    <!-- PRODUCT IMAGE -->

    <div class="detail-gallery">

        <div class="detail-main-image">
            <img
                src="<?= htmlspecialchars($images[0]["image_path"], ENT_QUOTES, "UTF-8") ?>"
                alt="<?= htmlspecialchars($images[0]["alt_text"] ?: $product["product_name"], ENT_QUOTES, "UTF-8") ?>"
                id="detailMainImage"
            >

            <?php if ((int)$product["is_featured"] === 1): ?>
                <span class="detail-featured-label">FEATURED</span>
            <?php endif; ?>
        </div>

        <?php if (count($images) > 1): ?>
            <div class="detail-thumbnail-list">
                <?php foreach ($images as $index => $image): ?>
                    <button
                        type="button"
                        class="detail-thumbnail <?= $index === 0 ? "active" : "" ?>"
                        data-image="<?= htmlspecialchars($image["image_path"], ENT_QUOTES, "UTF-8") ?>"
                        data-alt="<?= htmlspecialchars($image["alt_text"] ?? $product["product_name"], ENT_QUOTES, "UTF-8") ?>"
                        aria-label="View product image <?= $index + 1 ?>"
                        aria-pressed="<?= $index === 0 ? "true" : "false" ?>"
                    >
                        <img
                            src="<?= htmlspecialchars($image["image_path"], ENT_QUOTES, "UTF-8") ?>"
                            alt=""
                        >
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>

    <!-- PRODUCT INFORMATION -->

    <div class="detail-information">

        <span class="detail-category">
            <?= htmlspecialchars($product["category_name"], ENT_QUOTES, "UTF-8") ?>
        </span>

        <h1>
            <?= htmlspecialchars($product["product_name"], ENT_QUOTES, "UTF-8") ?>
        </h1>

        <div class="detail-price" id="detailPrice">
            LKR <?= number_format($basePrice, 2) ?>
        </div>

        <p class="detail-description">
            <?= nl2br(htmlspecialchars(
                $product["description"] ?? "Discover this StyleHub product.",
                ENT_QUOTES,
                "UTF-8"
            )) ?>
        </p>

        <div class="detail-stock">
            <span class="detail-stock-dot"></span>
            <span>
                <?= $totalStock > 0
                    ? number_format($totalStock) . " item(s) available across all options"
                    : "Currently unavailable"
                ?>
            </span>
        </div>

        <?php if (!empty($cartError)): ?>
            <div class="detail-message detail-error" role="alert">
                <?= htmlspecialchars($cartError, ENT_QUOTES, "UTF-8") ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET["added"]) && $_GET["added"] === "1"): ?>
            <div class="detail-message detail-success" role="status">
                Product successfully added to your shopping bag.
                <a href="cart.php">View Cart</a>
            </div>
        <?php endif; ?>

        <!-- PRODUCT OPTIONS FORM -->

        <?php if (!empty($variants) && $totalStock > 0): ?>

            <form method="POST" action="" class="detail-cart-form" id="detailCartForm">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
                >

                <input type="hidden" name="variant_id" id="variantId" value="">

                <!-- SIZE OPTIONS -->

                <div class="detail-option-group">
                    <label class="detail-option-label">SELECT SIZE</label>

                    <div class="detail-size-options" id="sizeOptions">
                        <?php foreach ($sizes as $size): ?>
                            <button
                                type="button"
                                class="detail-size-button"
                                data-size="<?= htmlspecialchars($size, ENT_QUOTES, "UTF-8") ?>"
                                aria-pressed="false"
                            >
                                <?= htmlspecialchars($size, ENT_QUOTES, "UTF-8") ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- COLOUR OPTIONS -->

                <div class="detail-option-group">
                    <label class="detail-option-label">SELECT COLOUR</label>

                    <div class="detail-colour-options" id="colourOptions">
                        <?php foreach ($colours as $colour): ?>
                            <button
                                type="button"
                                class="detail-colour-button"
                                data-colour="<?= htmlspecialchars($colour, ENT_QUOTES, "UTF-8") ?>"
                                aria-label="<?= htmlspecialchars($colour, ENT_QUOTES, "UTF-8") ?>"
                                aria-pressed="false"
                                title="<?= htmlspecialchars($colour, ENT_QUOTES, "UTF-8") ?>"
                            >
                                <span class="detail-colour-dot"
                                      data-colour-name="<?= htmlspecialchars($colour, ENT_QUOTES, "UTF-8") ?>">
                                </span>
                                <span class="detail-colour-name">
                                    <?= htmlspecialchars($colour, ENT_QUOTES, "UTF-8") ?>
                                </span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- QUANTITY -->

                <div class="detail-option-group">
                    <label class="detail-option-label">QUANTITY</label>

                    <div class="detail-quantity-control">
                        <button
                            type="button"
                            class="detail-qty-button"
                            id="quantityMinus"
                            aria-label="Decrease quantity"
                            disabled
                        >−</button>

                        <input
                            type="number"
                            name="quantity"
                            id="quantity"
                            value="1"
                            min="1"
                            max="1"
                            readonly
                            aria-label="Quantity"
                        >

                        <button
                            type="button"
                            class="detail-qty-button"
                            id="quantityPlus"
                            aria-label="Increase quantity"
                            disabled
                        >+</button>
                    </div>

                    <p class="detail-selected-stock" id="selectedStock">
                        Choose your size and colour to check availability.
                    </p>
                </div>

                <button
                    type="submit"
                    name="add_to_cart"
                    class="detail-add-button"
                    id="addToCartButton"
                    disabled
                >
                    <span>ADD TO CART</span>
                    <span>→</span>
                </button>

            </form>

        <?php else: ?>

            <div class="detail-message detail-error">
                This product is currently unavailable.
            </div>

        <?php endif; ?>

        <div class="detail-extra-information">
            <div><span>01</span><p>Choose your preferred size.</p></div>
            <div><span>02</span><p>Select an available colour.</p></div>
            <div><span>03</span><p>Review your selection in the shopping cart.</p></div>
        </div>

    </div>

</section>

<!-- SERVICE INFORMATION -->

<section class="detail-service-strip">

    <div class="detail-service-item">
        <span class="detail-service-icon">♧</span>
        <div><h3>Fast Delivery</h3><p>Across Sri Lanka</p></div>
    </div>

    <div class="detail-service-item">
        <span class="detail-service-icon">↻</span>
        <div><h3>Easy Returns</h3><p>Within 7 Days</p></div>
    </div>

    <div class="detail-service-item">
        <span class="detail-service-icon">◇</span>
        <div><h3>Secure Shopping</h3><p>Protected checkout</p></div>
    </div>

    <div class="detail-service-item">
        <span class="detail-service-icon">♡</span>
        <div><h3>Customer Support</h3><p>Here to help</p></div>
    </div>

</section>

<!-- PRODUCT DESCRIPTION -->

<section class="detail-description-section">

    <div class="detail-description-heading">
        <h2>About this product</h2>
        <p>Discover the details that make this piece part of your everyday style.</p>
    </div>

    <div class="detail-description-content">

        <div class="detail-description-copy">
            <h3>Product Description</h3>
            <p>
                <?= nl2br(htmlspecialchars(
                    $product["description"] ?? "Discover this StyleHub product.",
                    ENT_QUOTES,
                    "UTF-8"
                )) ?>
            </p>
        </div>

        <div class="detail-highlights">
            <h3>Shopping Information</h3>
            <ul>
                <li>Choose from the available product options.</li>
                <li>Stock availability is checked before adding to cart.</li>
                <li>Review your order in the shopping cart.</li>
                <li>Continue to checkout to provide delivery details.</li>
            </ul>
        </div>

    </div>

</section>

<!-- RELATED PRODUCTS -->

<?php if (!empty($relatedProducts)): ?>

<section class="detail-related-section">

    <div class="detail-related-heading">
        <div>
            <span class="detail-related-eyebrow">YOU MAY ALSO LIKE</span>
            <h2>Related Products</h2>
        </div>

        <a href="products.php">View All Products <span>→</span></a>
    </div>

    <div class="detail-related-grid">

        <?php foreach ($relatedProducts as $related): ?>

            <?php
            $relatedImage = $related["image_path"]
                ?: ($fallbackImages[(int)$product["category_id"]] ?? $fallbackImages[4]);
            ?>

            <article class="detail-related-card">

                <a
                    href="product-details.php?id=<?= (int)$related["product_id"] ?>"
                    class="detail-related-image"
                >
                    <img
                        src="<?= htmlspecialchars($relatedImage, ENT_QUOTES, "UTF-8") ?>"
                        alt="<?= htmlspecialchars($related["product_name"], ENT_QUOTES, "UTF-8") ?>"
                        loading="lazy"
                    >
                    <span>VIEW PRODUCT →</span>
                </a>

                <div class="detail-related-info">
                    <span><?= htmlspecialchars($related["category_name"], ENT_QUOTES, "UTF-8") ?></span>

                    <h3>
                        <a href="product-details.php?id=<?= (int)$related["product_id"] ?>">
                            <?= htmlspecialchars($related["product_name"], ENT_QUOTES, "UTF-8") ?>
                        </a>
                    </h3>

                    <strong>LKR <?= number_format((float)$related["base_price"], 2) ?></strong>
                </div>

            </article>

        <?php endforeach; ?>

    </div>

</section>

<?php endif; ?>

<script>
/* PRODUCT IMAGE GALLERY */

const mainImage = document.getElementById("detailMainImage");
const thumbnails = document.querySelectorAll(".detail-thumbnail");

thumbnails.forEach(function(thumbnail) {
    thumbnail.addEventListener("click", function() {
        mainImage.src = this.dataset.image;
        mainImage.alt = this.dataset.alt;

        thumbnails.forEach(function(item) {
            item.classList.remove("active");
            item.setAttribute("aria-pressed", "false");
        });

        this.classList.add("active");
        this.setAttribute("aria-pressed", "true");
    });
});

/* PRODUCT VARIANT DATA */

const variants = <?= json_encode(
    $variantData,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

const sizeButtons = document.querySelectorAll(".detail-size-button");
const colourButtons = document.querySelectorAll(".detail-colour-button");

const variantIdInput = document.getElementById("variantId");
const priceDisplay = document.getElementById("detailPrice");
const stockDisplay = document.getElementById("selectedStock");
const quantityInput = document.getElementById("quantity");

const minusButton = document.getElementById("quantityMinus");
const plusButton = document.getElementById("quantityPlus");
const addButton = document.getElementById("addToCartButton");

let selectedSize = "";
let selectedColour = "";
let selectedVariant = null;
let quantity = 1;

/* COLOUR DISPLAY */

const colourMap = {
    "black": "#222222",
    "white": "#FFFFFF",
    "navy": "#172B4D",
    "blue": "#315D91",
    "light blue": "#9CC9E8",
    "red": "#C43C3C",
    "green": "#536B59",
    "dark green": "#244B36",
    "olive": "#777A3B",
    "beige": "#D8C6A5",
    "brown": "#79543A",
    "grey": "#999999",
    "gray": "#999999",
    "pink": "#E8A9B9",
    "purple": "#8061A6",
    "yellow": "#E9C84A",
    "maroon": "#762C3C",
    "cream": "#F1E8D2",
    "orange": "#E58A35"
};

document.querySelectorAll(".detail-colour-dot").forEach(function(dot) {
    const colourName = dot.dataset.colourName.toLowerCase().trim();
    dot.style.backgroundColor = colourMap[colourName] || "#AAAAAA";

    if (colourName === "white" || colourName === "cream") {
        dot.style.border = "1px solid #BBBBBB";
    }
});

/* FIND A VALID VARIANT */

function findVariant(size, colour) {
    return variants.find(function(variant) {
        return variant.size === size &&
               variant.colour === colour &&
               variant.stock > 0;
    }) || null;
}

/* UPDATE PRODUCT DISPLAY */

function updateProductSelection() {
    selectedVariant = null;

    if (selectedSize && selectedColour) {
        selectedVariant = findVariant(selectedSize, selectedColour);
    }

    /* Update size availability */

    sizeButtons.forEach(function(button) {
        const size = button.dataset.size;

        const available = variants.some(function(variant) {
            return variant.size === size &&
                   variant.stock > 0 &&
                   (!selectedColour || variant.colour === selectedColour);
        });

        button.disabled = !available;
        button.classList.toggle("selected", size === selectedSize);
        button.setAttribute("aria-pressed", size === selectedSize ? "true" : "false");
    });

    /* Update colour availability */

    colourButtons.forEach(function(button) {
        const colour = button.dataset.colour;

        const available = variants.some(function(variant) {
            return variant.colour === colour &&
                   variant.stock > 0 &&
                   (!selectedSize || variant.size === selectedSize);
        });

        button.disabled = !available;
        button.classList.toggle("selected", colour === selectedColour);
        button.setAttribute("aria-pressed", colour === selectedColour ? "true" : "false");
    });

    /* Update selected variant */

    if (selectedVariant) {
        variantIdInput.value = selectedVariant.id;

        priceDisplay.textContent = "LKR " + selectedVariant.price.toLocaleString("en-LK", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        stockDisplay.textContent =
            selectedVariant.stock + " item(s) available for this combination.";

        quantity = 1;
        quantityInput.max = selectedVariant.stock;
        quantityInput.value = quantity;

        addButton.disabled = false;
        minusButton.disabled = false;
        plusButton.disabled = selectedVariant.stock <= 1;

    } else {
        variantIdInput.value = "";
        priceDisplay.textContent = "LKR " + <?= json_encode(number_format($basePrice, 2, ".", "")) ?>;

        if (!selectedSize && !selectedColour) {
            stockDisplay.textContent = "Choose your size and colour to check availability.";
        } else {
            stockDisplay.textContent = "Choose a valid available size and colour combination.";
        }

        quantity = 1;
        quantityInput.max = 1;
        quantityInput.value = 1;

        addButton.disabled = true;
        minusButton.disabled = true;
        plusButton.disabled = true;
    }
}

/* SIZE BUTTONS */

sizeButtons.forEach(function(button) {
    button.addEventListener("click", function() {
        selectedSize = this.dataset.size;

        if (selectedColour && !findVariant(selectedSize, selectedColour)) {
            selectedColour = "";
        }

        updateProductSelection();
    });
});

/* COLOUR BUTTONS */

colourButtons.forEach(function(button) {
    button.addEventListener("click", function() {
        selectedColour = this.dataset.colour;

        if (selectedSize && !findVariant(selectedSize, selectedColour)) {
            selectedSize = "";
        }

        updateProductSelection();
    });
});

/* QUANTITY BUTTONS */

minusButton.addEventListener("click", function() {
    if (selectedVariant && quantity > 1) {
        quantity--;
        quantityInput.value = quantity;
        plusButton.disabled = false;
    }

    if (quantity <= 1) {
        minusButton.disabled = true;
    }
});

plusButton.addEventListener("click", function() {
    if (selectedVariant && quantity < selectedVariant.stock) {
        quantity++;
        quantityInput.value = quantity;
        minusButton.disabled = false;
    }

    if (quantity >= selectedVariant.stock) {
        plusButton.disabled = true;
    }
});

/* FINAL FORM VALIDATION */

const cartForm = document.getElementById("detailCartForm");

if (cartForm) {
    cartForm.addEventListener("submit", function(event) {
        if (!selectedVariant || !variantIdInput.value) {
            event.preventDefault();
            stockDisplay.textContent = "Please select a valid size and colour.";
        }
    });
}

/* INITIAL DISPLAY */

if (variants.length > 0) {
    updateProductSelection();
}
</script>

<?php
require_once "includes/footer.php";
$conn->close();
?>
