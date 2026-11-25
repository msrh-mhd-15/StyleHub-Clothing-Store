
<?php

// ==========================================
// STYLEHUB ADMIN - STOCK MANAGEMENT
// ==========================================

require_once "auth.php";
require_once "../config/database.php";

if (empty($_SESSION["admin_csrf_token"])) {
    $_SESSION["admin_csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["admin_csrf_token"];

$errors = [];
$successMessage = "";

// ==========================================
// HELPER
// ==========================================

function stockEscape($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

// ==========================================
// FORM DEFAULTS
// ==========================================

$variantId = 0;
$productId = 0;
$size = "";
$colour = "";
$sku = "";
$stockQuantity = "0";
$priceOverride = "";

// ==========================================
// EDIT MODE
// ==========================================

$editId = filter_input(INPUT_GET, "edit", FILTER_VALIDATE_INT);

if ($editId && $editId > 0) {

    $stmt = $conn->prepare(
        "SELECT
            variant_id,
            product_id,
            size,
            colour,
            sku,
            stock_quantity,
            price_override
         FROM product_variants
         WHERE variant_id = ?
         LIMIT 1"
    );

    $stmt->bind_param("i", $editId);
    $stmt->execute();

    $variant = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if ($variant) {

        $variantId = (int)$variant["variant_id"];
        $productId = (int)$variant["product_id"];
        $size = $variant["size"];
        $colour = $variant["colour"];
        $sku = $variant["sku"];
        $stockQuantity = (string)$variant["stock_quantity"];
        $priceOverride = $variant["price_override"] === null
            ? ""
            : (string)$variant["price_override"];

    } else {

        $errors[] = "The selected stock variant could not be found.";
    }
}

// ==========================================
// PROCESS FORM
// ==========================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submittedToken = $_POST["csrf_token"] ?? "";

    if (
        !is_string($submittedToken) ||
        !hash_equals($csrfToken, $submittedToken)
    ) {

        $errors[] = "Security verification failed. Please refresh the page.";

    } else {

        $action = $_POST["action"] ?? "";

        // ==================================
        // ADD / UPDATE VARIANT
        // ==================================

        if ($action === "save") {

            $variantId = filter_var(
                $_POST["variant_id"] ?? 0,
                FILTER_VALIDATE_INT
            );

            $productId = filter_var(
                $_POST["product_id"] ?? null,
                FILTER_VALIDATE_INT
            );

            $size = trim($_POST["size"] ?? "");
            $colour = trim($_POST["colour"] ?? "");
            $sku = trim($_POST["sku"] ?? "");
            $stockQuantity = trim($_POST["stock_quantity"] ?? "");
            $priceOverride = trim($_POST["price_override"] ?? "");

            if (!$variantId || $variantId < 0) {
                $variantId = 0;
            }

            if (!$productId || $productId < 1) {
                $errors[] = "Please select a valid product.";
            }

            if ($size === "" || strlen($size) > 20) {
                $errors[] = "Enter a size (maximum 20 characters).";
            }

            if ($colour === "" || strlen($colour) > 50) {
                $errors[] = "Enter a colour (maximum 50 characters).";
            }

            if ($sku === "" || strlen($sku) > 80) {
                $errors[] = "Enter a SKU (maximum 80 characters).";
            }

            $validatedStock = filter_var(
                $stockQuantity,
                FILTER_VALIDATE_INT,
                ["options" => ["min_range" => 0]]
            );

            if ($validatedStock === false) {
                $errors[] = "Stock quantity must be a whole number of zero or more.";
            }

            $validatedPrice = null;

            if ($priceOverride !== "") {

                if (
                    !is_numeric($priceOverride) ||
                    (float)$priceOverride < 0 ||
                    (float)$priceOverride > 99999999.99
                ) {

                    $errors[] = "Enter a valid price override, or leave it blank.";

                } else {

                    $validatedPrice = number_format(
                        (float)$priceOverride,
                        2,
                        ".",
                        ""
                    );
                }
            }

            // Confirm selected product exists
            if ($productId > 0) {

                $productCheck = $conn->prepare(
                    "SELECT product_id
                     FROM products
                     WHERE product_id = ?
                     LIMIT 1"
                );

                $productCheck->bind_param("i", $productId);
                $productCheck->execute();

                $productExists = $productCheck->get_result()->num_rows === 1;

                $productCheck->close();

                if (!$productExists) {
                    $errors[] = "The selected product does not exist.";
                }
            }

            if (empty($errors)) {

                try {

                    if ($variantId > 0) {

                        // Update existing variant
                        $stmt = $conn->prepare(
                            "UPDATE product_variants
                             SET
                                size = ?,
                                colour = ?,
                                sku = ?,
                                stock_quantity = ?,
                                price_override = ?
                             WHERE variant_id = ?
                               AND product_id = ?"
                        );

                        $stmt->bind_param(
                            "sssissi",
                            $size,
                            $colour,
                            $sku,
                            $validatedStock,
                            $validatedPrice,
                            $variantId,
                            $productId
                        );

                        $stmt->execute();
                        $stmt->close();

                        header("Location: stock.php?updated=1");
                        exit;

                    } else {

                        // Create new variant
                        $stmt = $conn->prepare(
                            "INSERT INTO product_variants
                                (
                                    product_id,
                                    size,
                                    colour,
                                    sku,
                                    stock_quantity,
                                    price_override
                                )
                             VALUES (?, ?, ?, ?, ?, ?)"
                        );

                        $stmt->bind_param(
                            "isssis",
                            $productId,
                            $size,
                            $colour,
                            $sku,
                            $validatedStock,
                            $validatedPrice
                        );

                        $stmt->execute();
                        $stmt->close();

                        header("Location: stock.php?created=1");
                        exit;
                    }

                } catch (mysqli_sql_exception $exception) {

                    if ($exception->getCode() === 1062) {

                        $errors[] = "This SKU or product size/colour combination already exists. Use different values.";

                    } else {

                        error_log(
                            "StyleHub stock error: " . $exception->getMessage()
                        );

                        $errors[] = "Unable to save this variant. Please try again.";
                    }
                }
            }
        }

        // ==================================
        // DELETE VARIANT
        // ==================================

        elseif ($action === "delete") {

            $deleteId = filter_var(
                $_POST["variant_id"] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$deleteId || $deleteId < 1) {

                $errors[] = "Invalid variant selected.";

            } else {

                // Check if this variant appears in an order
                $orderCheck = $conn->prepare(
                    "SELECT COUNT(*) AS total
                     FROM order_items
                     WHERE variant_id = ?"
                );

                $orderCheck->bind_param("i", $deleteId);
                $orderCheck->execute();

                $orderedCount = (int)$orderCheck
                    ->get_result()
                    ->fetch_assoc()["total"];

                $orderCheck->close();

                if ($orderedCount > 0) {

                    $errors[] = "This variant is linked to an existing order and cannot be deleted. Set its stock to zero instead.";

                } else {

                    $deleteStmt = $conn->prepare(
                        "DELETE FROM product_variants
                         WHERE variant_id = ?"
                    );

                    $deleteStmt->bind_param("i", $deleteId);
                    $deleteStmt->execute();

                    $deleted = $deleteStmt->affected_rows;

                    $deleteStmt->close();

                    if ($deleted === 1) {

                        header("Location: stock.php?deleted=1");
                        exit;

                    } else {

                        $errors[] = "Variant not found.";
                    }
                }
            }
        }
    }
}

// ==========================================
// SUCCESS MESSAGES
// ==========================================

if (isset($_GET["created"])) {
    $successMessage = "New product variant added successfully.";
}

if (isset($_GET["updated"])) {
    $successMessage = "Product variant updated successfully.";
}

if (isset($_GET["deleted"])) {
    $successMessage = "Product variant deleted successfully.";
}

// ==========================================
// LOAD PRODUCTS FOR FORM
// ==========================================

$products = $conn->query(
    "SELECT product_id, product_name, base_price, is_active
     FROM products
     ORDER BY product_name ASC"
);

// ==========================================
// STOCK SUMMARY
// ==========================================

$totalVariants = (int)$conn->query(
    "SELECT COUNT(*) AS total
     FROM product_variants"
)->fetch_assoc()["total"];

$totalUnits = (int)$conn->query(
    "SELECT COALESCE(SUM(stock_quantity), 0) AS total
     FROM product_variants"
)->fetch_assoc()["total"];

$lowStockCount = (int)$conn->query(
    "SELECT COUNT(*) AS total
     FROM product_variants
     WHERE stock_quantity > 0
       AND stock_quantity <= 5"
)->fetch_assoc()["total"];

$outOfStockCount = (int)$conn->query(
    "SELECT COUNT(*) AS total
     FROM product_variants
     WHERE stock_quantity = 0"
)->fetch_assoc()["total"];

// ==========================================
// STOCK FILTER
// ==========================================

$search = trim($_GET["search"] ?? "");

$stockFilter = $_GET["stock"] ?? "all";

$allowedFilters = ["all", "low", "out"];

if (!in_array($stockFilter, $allowedFilters, true)) {
    $stockFilter = "all";
}

$where = [];
$params = [];
$types = "";

if ($search !== "") {

    $where[] = "(p.product_name LIKE ? OR pv.sku LIKE ? OR pv.colour LIKE ?)";

    $term = "%" . $search . "%";

    $params[] = $term;
    $params[] = $term;
    $params[] = $term;

    $types .= "sss";
}

if ($stockFilter === "low") {

    $where[] = "pv.stock_quantity BETWEEN 1 AND 5";

} elseif ($stockFilter === "out") {

    $where[] = "pv.stock_quantity = 0";
}

$whereSQL = !empty($where)
    ? "WHERE " . implode(" AND ", $where)
    : "";

// ==========================================
// GET STOCK VARIANTS
// ==========================================

$sql = "
    SELECT
        pv.variant_id,
        pv.product_id,
        pv.size,
        pv.colour,
        pv.sku,
        pv.stock_quantity,
        pv.price_override,
        p.product_name,
        p.base_price

    FROM product_variants pv

    INNER JOIN products p
        ON p.product_id = pv.product_id

    $whereSQL

    ORDER BY
        pv.stock_quantity ASC,
        p.product_name ASC,
        pv.size ASC
";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();

$stockRows = $stmt->get_result();

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Stock Management | StyleHub Admin</title>

    <!-- EXISTING SHARED ADMIN STYLESHEET -->
    <link rel="stylesheet" href="assets/admin.css">

    <!-- STOCK PAGE STYLESHEET -->
    <link rel="stylesheet" href="assets/stock.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Poppins:wght@400;500;600;700&display=swap"
          rel="stylesheet">

</head>

<body>

<?php

$activePage = "stock";
include "includes/sidebar.php";

?>


<main class="admin-content">

    <section class="page-heading">

        <span class="eyebrow">INVENTORY CONTROL</span>

        <h1>Stock Management</h1>

        <p>
            Manage product sizes, colours, SKUs and available stock quantities.
        </p>

    </section>


    <!-- SUMMARY CARDS -->

    <section class="stock-summary">

        <div class="summary-card">

            <span>Total Variants</span>

            <strong><?= number_format($totalVariants) ?></strong>

        </div>


        <div class="summary-card">

            <span>Total Units in Stock</span>

            <strong><?= number_format($totalUnits) ?></strong>

        </div>


        <div class="summary-card low-card">

            <span>Low Stock (1–5)</span>

            <strong><?= number_format($lowStockCount) ?></strong>

        </div>


        <div class="summary-card out-card">

            <span>Out of Stock</span>

            <strong><?= number_format($outOfStockCount) ?></strong>

        </div>

    </section>


    <!-- ALERTS -->

    <?php if ($successMessage !== ""): ?>

        <div class="stock-alert success-alert">
            <?= stockEscape($successMessage) ?>
        </div>

    <?php endif; ?>


    <?php if (!empty($errors)): ?>

        <div class="stock-alert error-alert">

            <?php foreach ($errors as $error): ?>

                <div><?= stockEscape($error) ?></div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>


    <!-- ADD / EDIT VARIANT -->

    <section class="stock-panel">

        <div class="stock-panel-heading">

            <div>

                <h2>
                    <?= $variantId > 0 ? "Edit Product Variant" : "Add New Product Variant" ?>
                </h2>

                <p>
                    Each size and colour combination must have a unique SKU.
                </p>

            </div>

        </div>


        <div class="stock-form-body">

            <form method="POST" action="stock.php<?= $variantId > 0 ? "?edit=" . $variantId : "" ?>">

                <input type="hidden" name="csrf_token"
                       value="<?= stockEscape($csrfToken) ?>">

                <input type="hidden" name="action" value="save">

                <input type="hidden" name="variant_id"
                       value="<?= (int)$variantId ?>">


                <div class="stock-form-grid">

                    <div class="stock-form-group full-width">

                        <label for="product_id">Product *</label>

                        <select
                            name="product_id"
                            id="product_id"
                            required
                            <?= $variantId > 0 ? "disabled" : "" ?>
                        >

                            <option value="">Select a product</option>

                            <?php while ($productOption = $products->fetch_assoc()): ?>

                                <option
                                    value="<?= (int)$productOption["product_id"] ?>"
                                    <?= $productId === (int)$productOption["product_id"] ? "selected" : "" ?>
                                >

                                    <?= stockEscape($productOption["product_name"]) ?>

                                    <?= (int)$productOption["is_active"] === 0 ? " (Inactive)" : "" ?>

                                </option>

                            <?php endwhile; ?>

                        </select>

                        <?php if ($variantId > 0): ?>

                            <input type="hidden" name="product_id"
                                   value="<?= (int)$productId ?>">

                        <?php endif; ?>

                    </div>


                    <div class="stock-form-group">

                        <label for="size">Size *</label>

                        <input
                            type="text"
                            id="size"
                            name="size"
                            maxlength="20"
                            value="<?= stockEscape($size) ?>"
                            placeholder="Example: M, L, 32, One Size"
                            required
                        >

                    </div>


                    <div class="stock-form-group">

                        <label for="colour">Colour *</label>

                        <input
                            type="text"
                            id="colour"
                            name="colour"
                            maxlength="50"
                            value="<?= stockEscape($colour) ?>"
                            placeholder="Example: Black"
                            required
                        >

                    </div>


                    <div class="stock-form-group">

                        <label for="sku">SKU *</label>

                        <input
                            type="text"
                            id="sku"
                            name="sku"
                            maxlength="80"
                            value="<?= stockEscape($sku) ?>"
                            placeholder="Example: SH-TSH-BLK-M"
                            required
                        >

                    </div>


                    <div class="stock-form-group">

                        <label for="stock_quantity">Stock Quantity *</label>

                        <input
                            type="number"
                            id="stock_quantity"
                            name="stock_quantity"
                            min="0"
                            step="1"
                            value="<?= stockEscape($stockQuantity) ?>"
                            required
                        >

                    </div>


                    <div class="stock-form-group full-width">

                        <label for="price_override">
                            Price Override (LKR)
                        </label>

                        <input
                            type="number"
                            id="price_override"
                            name="price_override"
                            min="0"
                            step="0.01"
                            value="<?= stockEscape($priceOverride) ?>"
                            placeholder="Leave blank to use the product base price"
                        >

                        <small>
                            Optional. Enter a different price only when this variant
                            needs its own price.
                        </small>

                    </div>

                </div>


                <div class="stock-form-actions">

                    <button type="submit" class="stock-save-button">

                        <?= $variantId > 0 ? "SAVE CHANGES" : "ADD VARIANT" ?>

                    </button>


                    <?php if ($variantId > 0): ?>

                        <a href="stock.php" class="stock-cancel-button">
                            Cancel
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </div>

    </section>


    <!-- STOCK TABLE -->

    <section class="stock-panel inventory-panel">

        <div class="stock-panel-heading">

            <div>

                <h2>Product Inventory</h2>

                <p>
                    View and update the stock of every product variant.
                </p>

            </div>

        </div>


        <form method="GET" action="stock.php" class="stock-filter-form">

            <input
                type="search"
                name="search"
                value="<?= stockEscape($search) ?>"
                placeholder="Search product, SKU or colour..."
            >


            <select name="stock">

                <option value="all" <?= $stockFilter === "all" ? "selected" : "" ?>>
                    All Stock
                </option>

                <option value="low" <?= $stockFilter === "low" ? "selected" : "" ?>>
                    Low Stock (1–5)
                </option>

                <option value="out" <?= $stockFilter === "out" ? "selected" : "" ?>>
                    Out of Stock
                </option>

            </select>


            <button type="submit">FILTER</button>

            <a href="stock.php">Reset</a>

        </form>


        <div class="stock-table-wrapper">

            <table class="stock-table">

                <thead>

                    <tr>
                        <th>Product</th>
                        <th>Size</th>
                        <th>Colour</th>
                        <th>SKU</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>

                </thead>


                <tbody>

                    <?php if ($stockRows->num_rows > 0): ?>

                        <?php while ($row = $stockRows->fetch_assoc()): ?>

                            <?php

                            $quantity = (int)$row["stock_quantity"];

                            $displayPrice = $row["price_override"] !== null
                                ? (float)$row["price_override"]
                                : (float)$row["base_price"];

                            ?>

                            <tr>

                                <td class="product-cell">
                                    <?= stockEscape($row["product_name"]) ?>
                                </td>


                                <td><?= stockEscape($row["size"]) ?></td>


                                <td><?= stockEscape($row["colour"]) ?></td>


                                <td class="sku-cell">
                                    <?= stockEscape($row["sku"]) ?>
                                </td>


                                <td class="price-cell">
                                    LKR <?= number_format($displayPrice, 2) ?>
                                </td>


                                <td class="quantity-cell">
                                    <?= number_format($quantity) ?>
                                </td>


                                <td>

                                    <?php if ($quantity === 0): ?>

                                        <span class="stock-status out">
                                            Out of Stock
                                        </span>

                                    <?php elseif ($quantity <= 5): ?>

                                        <span class="stock-status low">
                                            Low Stock
                                        </span>

                                    <?php else: ?>

                                        <span class="stock-status available">
                                            In Stock
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <td>

                                    <div class="stock-actions">

                                        <a
                                            href="stock.php?edit=<?= (int)$row["variant_id"] ?>"
                                            class="stock-edit-button"
                                        >
                                            Edit
                                        </a>


                                        <form
                                            method="POST"
                                            action="stock.php"
                                            onsubmit="return confirm('Delete this product variant?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= stockEscape($csrfToken) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete"
                                            >

                                            <input
                                                type="hidden"
                                                name="variant_id"
                                                value="<?= (int)$row["variant_id"] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="stock-delete-button"
                                            >
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="8" class="empty-stock">
                                No matching product variants found.
                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


    <footer class="stock-footer">

        &copy; <?= date("Y") ?> StyleHub. Administration Panel.

    </footer>

</main>

</body>
</html>
