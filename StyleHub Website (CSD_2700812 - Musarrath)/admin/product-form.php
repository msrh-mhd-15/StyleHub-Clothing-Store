
<?php

// ==========================================
// STYLEHUB ADMIN - ADD / EDIT PRODUCT
// ==========================================

require_once "auth.php";
require_once "../config/database.php";

if (empty($_SESSION["admin_csrf_token"])) {
    $_SESSION["admin_csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["admin_csrf_token"];

$errors = [];
$success = "";

// ==========================================
// HELPERS
// ==========================================

function productFormEscape($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

// ==========================================
// DETERMINE ADD OR EDIT MODE
// ==========================================

$productId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$productId || $productId < 1) {
    $productId = 0;
}

$isEdit = $productId > 0;

// Default form values
$product = [
    "product_name" => "",
    "category_id" => "",
    "description" => "",
    "base_price" => "",
    "is_featured" => 0,
    "image_path" => "",
    "image_alt" => ""
];

// ==========================================
// LOAD EXISTING PRODUCT
// ==========================================

if ($isEdit) {

    $stmt = $conn->prepare(
        "SELECT
            p.product_id,
            p.product_name,
            p.category_id,
            p.description,
            p.base_price,
            p.is_featured,
            pi.image_path,
            pi.alt_text AS image_alt

         FROM products p

         LEFT JOIN product_images pi
            ON pi.product_id = p.product_id
            AND pi.is_primary = 1

         WHERE p.product_id = ?
         LIMIT 1"
    );

    $stmt->bind_param("i", $productId);
    $stmt->execute();

    $existingProduct = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (!$existingProduct) {
        http_response_code(404);
        exit("Product not found.");
    }

    $product = array_merge($product, $existingProduct);
}

// ==========================================
// LOAD CATEGORIES
// ==========================================

$categories = [];

$categoryResult = $conn->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_name ASC"
);

while ($category = $categoryResult->fetch_assoc()) {
    $categories[] = $category;
}

// ==========================================
// FORM VALUES
// ==========================================

$name = $product["product_name"];
$description = $product["description"] ?? "";
$selectedCategory = (int)$product["category_id"];
$price = $product["base_price"];
$featured = (int)$product["is_featured"];
$imageURL = $product["image_path"] ?? "";
$imageAlt = $product["image_alt"] ?? "";

// Initial variant fields are only used for new products
$size = "";
$colour = "";
$sku = "";
$stock = "0";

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

        $name = trim($_POST["product_name"] ?? "");
        $description = trim($_POST["description"] ?? "");

        $selectedCategory = filter_var(
            $_POST["category_id"] ?? null,
            FILTER_VALIDATE_INT
        );

        $priceInput = trim($_POST["base_price"] ?? "");

        $imageURL = trim($_POST["image_url"] ?? "");
        $imageAlt = trim($_POST["image_alt"] ?? "");

        $featured = isset($_POST["is_featured"]) ? 1 : 0;

        // New product variant fields
        $size = trim($_POST["size"] ?? "");
        $colour = trim($_POST["colour"] ?? "");
        $sku = strtoupper(trim($_POST["sku"] ?? ""));
        $stock = trim($_POST["stock_quantity"] ?? "0");

        // ==================================
        // VALIDATION
        // ==================================

        if ($name === "" || strlen($name) > 150) {
            $errors[] = "Enter a product name between 1 and 150 characters.";
        }

        if (
            !$selectedCategory ||
            $selectedCategory < 1
        ) {
            $errors[] = "Please select a valid category.";
        }

        if (
            $priceInput === "" ||
            !is_numeric($priceInput) ||
            (float)$priceInput <= 0 ||
            (float)$priceInput > 99999999.99
        ) {
            $errors[] = "Enter a valid product price greater than zero.";
        }

        if (strlen($description) > 10000) {
            $errors[] = "The product description is too long.";
        }

        if ($imageURL === "" && !$isEdit) {
            $errors[] = "Enter a primary product image URL.";
        }

        if ($imageURL !== "") {

            $validURL = filter_var($imageURL, FILTER_VALIDATE_URL);

            $scheme = strtolower(
                (string)parse_url($imageURL, PHP_URL_SCHEME)
            );

            if (
                !$validURL ||
                !in_array($scheme, ["http", "https"], true) ||
                strlen($imageURL) > 255
            ) {
                $errors[] = "Enter a valid HTTP or HTTPS image URL (maximum 255 characters).";
            }
        }

        if ($imageAlt === "") {
            $imageAlt = $name;
        }

        if (strlen($imageAlt) > 255) {
            $errors[] = "Image alternative text must not exceed 255 characters.";
        }

        // Check category exists
        if ($selectedCategory && $selectedCategory > 0) {

            $categoryCheck = $conn->prepare(
                "SELECT category_id
                 FROM categories
                 WHERE category_id = ?
                 LIMIT 1"
            );

            $categoryCheck->bind_param("i", $selectedCategory);
            $categoryCheck->execute();

            $categoryExists = $categoryCheck->get_result()->num_rows === 1;

            $categoryCheck->close();

            if (!$categoryExists) {
                $errors[] = "The selected category does not exist.";
            }
        }

        // A new product requires one initial variant
        if (!$isEdit) {

            if ($size === "" || strlen($size) > 20) {
                $errors[] = "Enter a size (maximum 20 characters).";
            }

            if ($colour === "" || strlen($colour) > 50) {
                $errors[] = "Enter a colour (maximum 50 characters).";
            }

            if ($sku === "" || strlen($sku) > 80) {
                $errors[] = "Enter a unique SKU (maximum 80 characters).";
            }

            if (
                $stock === "" ||
                !ctype_digit($stock) ||
                (int)$stock > 2147483647
            ) {
                $errors[] = "Enter a valid stock quantity.";
            }
        }

        // ==================================
        // SAVE PRODUCT
        // ==================================

        if (empty($errors)) {

            $conn->begin_transaction();

            try {

                $priceValue = (float)$priceInput;

                if ($isEdit) {

                    // Update product information only
                    $updateStmt = $conn->prepare(
                        "UPDATE products
                         SET
                            product_name = ?,
                            category_id = ?,
                            description = ?,
                            base_price = ?,
                            is_featured = ?
                         WHERE product_id = ?"
                    );

                    $updateStmt->bind_param(
                        "sisdii",
                        $name,
                        $selectedCategory,
                        $description,
                        $priceValue,
                        $featured,
                        $productId
                    );

                    $updateStmt->execute();
                    $updateStmt->close();

                } else {

                    // Create new product
                    $insertStmt = $conn->prepare(
                        "INSERT INTO products
                            (
                                category_id,
                                product_name,
                                description,
                                base_price,
                                is_featured,
                                is_active
                            )
                         VALUES (?, ?, ?, ?, ?, 1)"
                    );

                    $insertStmt->bind_param(
                        "issdi",
                        $selectedCategory,
                        $name,
                        $description,
                        $priceValue,
                        $featured
                    );

                    $insertStmt->execute();

                    $productId = (int)$conn->insert_id;

                    $insertStmt->close();

                    // Create the first variant
                    $stockValue = (int)$stock;

                    $variantStmt = $conn->prepare(
                        "INSERT INTO product_variants
                            (
                                product_id,
                                size,
                                colour,
                                sku,
                                stock_quantity,
                                price_override
                            )
                         VALUES (?, ?, ?, ?, ?, NULL)"
                    );

                    $variantStmt->bind_param(
                        "isssi",
                        $productId,
                        $size,
                        $colour,
                        $sku,
                        $stockValue
                    );

                    $variantStmt->execute();
                    $variantStmt->close();
                }

                // ==================================
                // SAVE PRIMARY IMAGE
                // ==================================

                if ($imageURL !== "") {

                    $imageCheck = $conn->prepare(
                        "SELECT image_id
                         FROM product_images
                         WHERE product_id = ?
                           AND is_primary = 1
                         ORDER BY image_id ASC
                         LIMIT 1"
                    );

                    $imageCheck->bind_param("i", $productId);
                    $imageCheck->execute();

                    $existingImage = $imageCheck->get_result()->fetch_assoc();

                    $imageCheck->close();

                    if ($existingImage) {

                        $imageId = (int)$existingImage["image_id"];

                        $imageUpdate = $conn->prepare(
                            "UPDATE product_images
                             SET image_path = ?, alt_text = ?
                             WHERE image_id = ?"
                        );

                        $imageUpdate->bind_param(
                            "ssi",
                            $imageURL,
                            $imageAlt,
                            $imageId
                        );

                        $imageUpdate->execute();
                        $imageUpdate->close();

                    } else {

                        $imageInsert = $conn->prepare(
                            "INSERT INTO product_images
                                (
                                    product_id,
                                    image_path,
                                    alt_text,
                                    is_primary,
                                    display_order
                                )
                             VALUES (?, ?, ?, 1, 1)"
                        );

                        $imageInsert->bind_param(
                            "iss",
                            $productId,
                            $imageURL,
                            $imageAlt
                        );

                        $imageInsert->execute();
                        $imageInsert->close();
                    }
                }

                $conn->commit();

                header("Location: products.php?saved=1");
                exit;

            } catch (mysqli_sql_exception $exception) {

                $conn->rollback();

                if ($exception->getCode() === 1062) {

                    $errors[] = "This SKU or product variant already exists. Use a different SKU or size/colour combination.";

                } else {

                    error_log(
                        "StyleHub product save error: " . $exception->getMessage()
                    );

                    $errors[] = "The product could not be saved. Check the information and try again.";
                }
            }
        }
    }
}

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <link rel="stylesheet" href="assets/admin.css">

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        <?= $isEdit ? "Edit Product" : "Add Product" ?> | StyleHub Admin
    </title>

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Poppins:wght@400;500;600;700&display=swap"
          rel="stylesheet">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f8f3f2;
            color: #382a2d;
            font-family: "Poppins", sans-serif;
        }

        .admin-content {
            width: calc(100% - 245px);
            margin-left: 245px;
            padding: 42px 35px;
            min-height: 100vh;
        }

        .page-heading {
            margin-bottom: 25px;
        }

        .eyebrow {
            color: #b96f7b;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 2px;
        }

        .page-heading h1 {
            margin: 8px 0;
            font-family: "Playfair Display", serif;
            font-size: 34px;
        }

        .page-heading p {
            color: #817276;
            font-size: 13px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #a65d69;
            font-size: 12px;
            text-decoration: none;
        }

        .form-panel {
            max-width: 950px;
            padding: 28px;
            background: #ffffff;
            border: 1px solid #eadfe0;
            border-radius: 7px;
        }

        .form-section {
            margin-bottom: 28px;
        }

        .form-section h2 {
            margin: 0 0 18px;
            padding-bottom: 12px;
            border-bottom: 1px solid #f0e8e9;
            font-size: 15px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-group label {
            color: #66565b;
            font-size: 11px;
            font-weight: 600;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 13px;
            border: 1px solid #e5d9db;
            border-radius: 4px;
            background: #ffffff;
            color: #382a2d;
            font-family: inherit;
            font-size: 12px;
            outline: none;
        }

        .form-group textarea {
            min-height: 115px;
            resize: vertical;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #bd737e;
        }

        .form-help {
            color: #a18e92;
            font-size: 10px;
        }

        .featured-option {
            display: flex;
            align-items: center;
            gap: 9px;
            color: #66565b;
            font-size: 12px;
        }

        .featured-option input {
            accent-color: #b96f7b;
        }

        .image-preview {
            width: 110px;
            height: 125px;
            object-fit: cover;
            border-radius: 4px;
            background: #f5eeee;
            border: 1px solid #eadfe0;
        }

        .existing-variant-note {
            padding: 13px 15px;
            border: 1px solid #eadfe0;
            border-radius: 4px;
            background: #fbf8f8;
            color: #817276;
            font-size: 11px;
            line-height: 1.7;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            padding-top: 20px;
            border-top: 1px solid #f0e8e9;
        }

        .save-button {
            padding: 12px 24px;
            border: none;
            border-radius: 4px;
            background: #b96f7b;
            color: #ffffff;
            font-family: inherit;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
        }

        .save-button:hover {
            background: #a65d69;
        }

        .cancel-button {
            display: inline-flex;
            align-items: center;
            padding: 12px 20px;
            border: 1px solid #e5d9db;
            border-radius: 4px;
            color: #817276;
            font-size: 11px;
            text-decoration: none;
        }

        .alert-error {
            margin-bottom: 20px;
            padding: 13px 16px;
            border: 1px solid #f1c7ca;
            border-radius: 4px;
            background: #fff0f0;
            color: #a52d38;
            font-size: 12px;
        }

        .page-footer {
            margin-top: 30px;
            text-align: center;
            color: #a18e92;
            font-size: 10px;
        }

        @media (max-width: 900px) {

            .admin-content {
                width: calc(100% - 205px);
                margin-left: 205px;
                padding: 30px 20px;
            }

        }

        @media (max-width: 600px) {

            .admin-content {
                width: 100%;
                margin-left: 0;
                padding: 25px 16px;
            }

            .form-panel {
                padding: 18px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
            }

            .page-heading h1 {
                font-size: 28px;
            }

            .form-actions {
                flex-direction: column;
            }

            .save-button,
            .cancel-button {
                justify-content: center;
                text-align: center;
            }

        }


/* Featured Product Checkbox Fix */

.featured-option {
    display: inline-flex !important;
    flex-direction: row;
    align-items: center;
    justify-content: flex-start;
    gap: 10px;
    width: fit-content;
    cursor: pointer;
}

.featured-option input[type="checkbox"] {
    appearance: auto;
    -webkit-appearance: checkbox;
    width: 18px !important;
    height: 18px !important;
    min-width: 18px;
    margin: 0;
    padding: 0;
    flex-shrink: 0;
    accent-color: #b96f7b;
    cursor: pointer;
}

.featured-option input[type="checkbox"]:focus-visible {
    outline: 2px solid #b96f7b;
    outline-offset: 3px;
}


    </style>

</head>

<body>

<?php
$activePage = "products";
include "includes/sidebar.php";
?>

<main class="admin-content">

    <a href="products.php" class="back-link">
        ← Back to Products
    </a>

    <section class="page-heading">

        <span class="eyebrow">PRODUCT MANAGEMENT</span>

        <h1>
            <?= $isEdit ? "Edit Product" : "Add New Product" ?>
        </h1>

        <p>
            <?= $isEdit
                ? "Update the selected product information."
                : "Add a new product to your StyleHub collection." ?>
        </p>

    </section>


    <section class="form-panel">

        <?php if (!empty($errors)): ?>

            <div class="alert-error">

                <?php foreach ($errors as $error): ?>

                    <p>
                        <?= productFormEscape($error) ?>
                    </p>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <form method="POST" action="" id="productForm">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= productFormEscape($csrfToken) ?>"
            >


            <!-- PRODUCT INFORMATION -->

            <div class="form-section">

                <h2>Product Information</h2>

                <div class="form-grid">

                    <div class="form-group full">

                        <label for="product_name">
                            Product Name *
                        </label>

                        <input
                            type="text"
                            id="product_name"
                            name="product_name"
                            maxlength="150"
                            value="<?= productFormEscape($name) ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="category_id">
                            Category *
                        </label>

                        <select
                            id="category_id"
                            name="category_id"
                            required
                        >

                            <option value="">
                                Select Category
                            </option>

                            <?php foreach ($categories as $category): ?>

                                <option
                                    value="<?= (int)$category["category_id"] ?>"
                                    <?= $selectedCategory === (int)$category["category_id"] ? "selected" : "" ?>
                                >
                                    <?= productFormEscape($category["category_name"]) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="form-group">

                        <label for="base_price">
                            Base Price (LKR) *
                        </label>

                        <input
                            type="number"
                            id="base_price"
                            name="base_price"
                            min="0.01"
                            max="99999999.99"
                            step="0.01"
                            value="<?= productFormEscape($price) ?>"
                            required
                        >

                    </div>


                    <div class="form-group full">

                        <label for="description">
                            Product Description
                        </label>

                        <textarea
                            id="description"
                            name="description"
                            maxlength="10000"
                            placeholder="Write a short product description..."
                        ><?= productFormEscape($description) ?></textarea>

                    </div>


                    <div class="form-group full">

                        <label class="featured-option">

                            <input
                                type="checkbox"
                                name="is_featured"
                                value="1"
                                <?= $featured === 1 ? "checked" : "" ?>
                            >

                            Mark as Featured Product

                        </label>

                        <span class="form-help">
                            Featured products may appear in highlighted store sections.
                        </span>

                    </div>

                </div>

            </div>


            <!-- PRODUCT IMAGE -->

            <div class="form-section">

                <h2>Primary Product Image</h2>

                <div class="form-grid">

                    <?php if ($isEdit && $imageURL !== ""): ?>

                        <div class="form-group full">

                            <label>Current Primary Image</label>

                            <img
                                src="<?= productFormEscape($imageURL) ?>"
                                alt="Current product image"
                                class="image-preview"
                            >

                        </div>

                    <?php endif; ?>


                    <div class="form-group full">

                        <label for="image_url">
                            Image URL <?= $isEdit ? "" : "*" ?>
                        </label>

                        <input
                            type="url"
                            id="image_url"
                            name="image_url"
                            maxlength="255"
                            value="<?= productFormEscape($imageURL) ?>"
                            placeholder="https://example.com/product-image.jpg"
                            <?= $isEdit ? "" : "required" ?>
                        >

                        <span class="form-help">
                            Enter an HTTP or HTTPS image URL. Leave blank when editing to keep the current image.
                        </span>

                    </div>


                    <div class="form-group full">

                        <label for="image_alt">
                            Image Alternative Text
                        </label>

                        <input
                            type="text"
                            id="image_alt"
                            name="image_alt"
                            maxlength="255"
                            value="<?= productFormEscape($imageAlt) ?>"
                            placeholder="Describe the product image"
                        >

                    </div>

                </div>

            </div>


            <!-- INITIAL VARIANT -->

            <?php if (!$isEdit): ?>

                <div class="form-section">

                    <h2>Initial Product Variant</h2>

                    <p class="form-help" style="margin-bottom:18px;">
                        A product needs at least one size/colour variant to be purchasable.
                    </p>

                    <div class="form-grid">

                        <div class="form-group">

                            <label for="size">
                                Size *
                            </label>

                            <input
                                type="text"
                                id="size"
                                name="size"
                                maxlength="20"
                                placeholder="Example: M or One Size"
                                value="<?= productFormEscape($size) ?>"
                                required
                            >

                        </div>


                        <div class="form-group">

                            <label for="colour">
                                Colour *
                            </label>

                            <input
                                type="text"
                                id="colour"
                                name="colour"
                                maxlength="50"
                                placeholder="Example: Black"
                                value="<?= productFormEscape($colour) ?>"
                                required
                            >

                        </div>


                        <div class="form-group">

                            <label for="sku">
                                SKU *
                            </label>

                            <input
                                type="text"
                                id="sku"
                                name="sku"
                                maxlength="80"
                                placeholder="Example: SH-NEW-M-BLK"
                                value="<?= productFormEscape($sku) ?>"
                                required
                            >

                        </div>


                        <div class="form-group">

                            <label for="stock_quantity">
                                Initial Stock Quantity *
                            </label>

                            <input
                                type="number"
                                id="stock_quantity"
                                name="stock_quantity"
                                min="0"
                                max="2147483647"
                                step="1"
                                value="<?= productFormEscape($stock) ?>"
                                required
                            >

                        </div>

                    </div>

                </div>

            <?php else: ?>

                <div class="form-section">

                    <h2>Product Variants and Stock</h2>

                    <div class="existing-variant-note">

                        Existing sizes, colours, SKUs and stock quantities
                        are preserved when editing this product.

                        <br>

                        To manage those values, use the Stock Management
                        section in the administration menu.

                    </div>

                </div>

            <?php endif; ?>


            <!-- FORM BUTTONS -->

            <div class="form-actions">

                <button type="submit" class="save-button">

                    <?= $isEdit ? "SAVE CHANGES" : "CREATE PRODUCT" ?>

                </button>

                <a href="products.php" class="cancel-button">
                    Cancel
                </a>

            </div>

        </form>

    </section>


    <footer class="page-footer">

        &copy; <?= date("Y") ?> StyleHub. Administration Panel.

    </footer>

</main>

</body>
</html>
