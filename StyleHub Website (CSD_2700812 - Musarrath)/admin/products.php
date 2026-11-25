
<?php

// ==========================================
// STYLEHUB ADMIN - PRODUCT MANAGEMENT
// ==========================================

require_once "auth.php";
require_once "../config/database.php";

// Ensure admin CSRF token exists
if (empty($_SESSION["admin_csrf_token"])) {
    $_SESSION["admin_csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["admin_csrf_token"];

$errors = [];
$successMessage = "";
if (isset($_GET["saved"]) && $_GET["saved"] === "1") {
    $successMessage = "Product saved successfully.";
}

// ==========================================
// ACTIVATE / DEACTIVATE PRODUCT
// ==========================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submittedToken = $_POST["csrf_token"] ?? "";
    $productId = filter_input(INPUT_POST, "product_id", FILTER_VALIDATE_INT);

    if (
        !is_string($submittedToken) ||
        !hash_equals($csrfToken, $submittedToken)
    ) {
        $errors[] = "Security verification failed. Please refresh the page.";

    } elseif (!$productId || $productId < 1) {

        $errors[] = "Invalid product selected.";

    } else {

        $stmt = $conn->prepare(
            "UPDATE products
             SET is_active = IF(is_active = 1, 0, 1)
             WHERE product_id = ?"
        );

        $stmt->bind_param("i", $productId);
        $stmt->execute();

        if ($stmt->affected_rows === 1) {
            $successMessage = "Product status updated successfully.";
        } else {
            $errors[] = "Product not found or its status could not be changed.";
        }

        $stmt->close();
    }
}

// ==========================================
// SEARCH AND FILTERS
// ==========================================

$search = trim($_GET["search"] ?? "");
$categoryId = filter_input(INPUT_GET, "category", FILTER_VALIDATE_INT);
$status = $_GET["status"] ?? "all";

if (!$categoryId || $categoryId < 0) {
    $categoryId = 0;
}

if (!in_array($status, ["all", "active", "inactive"], true)) {
    $status = "all";
}

// ==========================================
// GET CATEGORIES
// ==========================================

$categories = [];

$categoryResult = $conn->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_name ASC"
);

while ($row = $categoryResult->fetch_assoc()) {
    $categories[] = $row;
}

// ==========================================
// BUILD PRODUCT QUERY
// ==========================================

$sql = "
    SELECT
        p.product_id,
        p.product_name,
        p.description,
        p.base_price,
        p.is_featured,
        p.is_active,
        p.created_at,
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
        ) AS image_path,

        (
            SELECT pi.alt_text
            FROM product_images pi
            WHERE pi.product_id = p.product_id
            ORDER BY
                pi.is_primary DESC,
                pi.display_order ASC,
                pi.image_id ASC
            LIMIT 1
        ) AS image_alt,

        (
            SELECT COUNT(*)
            FROM product_variants pv
            WHERE pv.product_id = p.product_id
        ) AS variant_count

    FROM products p

    INNER JOIN categories c
        ON p.category_id = c.category_id

    WHERE 1 = 1
";

$params = [];
$types = "";

// Search by product name or description
if ($search !== "") {

    $sql .= "
        AND (
            p.product_name LIKE ?
            OR p.description LIKE ?
        )
    ";

    $searchTerm = "%" . $search . "%";

    $params[] = $searchTerm;
    $params[] = $searchTerm;

    $types .= "ss";
}

// Category filter
if ($categoryId > 0) {

    $sql .= " AND p.category_id = ? ";

    $params[] = $categoryId;

    $types .= "i";
}

// Product status filter
if ($status === "active") {

    $sql .= " AND p.is_active = 1 ";

} elseif ($status === "inactive") {

    $sql .= " AND p.is_active = 0 ";

}

$sql .= " ORDER BY p.product_id DESC ";

$stmt = $conn->prepare($sql);

if (!empty($params)) {

    $bindParams = [$types];

    foreach ($params as $key => $value) {
        $bindParams[] = &$params[$key];
    }

    call_user_func_array(
        [$stmt, "bind_param"],
        $bindParams
    );
}

$stmt->execute();

$result = $stmt->get_result();

$products = $result->fetch_all(MYSQLI_ASSOC);

$stmt->close();

// ==========================================
// PRODUCT COUNTS
// ==========================================

$totalProducts = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM products"
)->fetch_assoc()["total"];

$activeProducts = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM products WHERE is_active = 1"
)->fetch_assoc()["total"];

$inactiveProducts = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM products WHERE is_active = 0"
)->fetch_assoc()["total"];

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>


    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Product Management | StyleHub Admin</title>

    <link rel="stylesheet" href="assets/admin.css">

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
            min-height: calc(100vh - 70px);
        }

        .page-heading {
            margin-bottom: 30px;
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

        /* Summary cards */

        .product-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 28px;
        }

        .product-stat {
            background: #ffffff;
            padding: 20px 22px;
            border: 1px solid #eadfe0;
            border-radius: 7px;
        }

        .product-stat span {
            color: #817276;
            font-size: 12px;
        }

        .product-stat strong {
            display: block;
            margin-top: 8px;
            font-size: 26px;
        }

        /* Main panel */

        .product-panel {
            background: #ffffff;
            border: 1px solid #eadfe0;
            border-radius: 7px;
            overflow: hidden;
        }

        .panel-heading {
            padding: 22px 24px;
            border-bottom: 1px solid #f0e8e9;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .panel-heading h2 {
            margin: 0;
            font-size: 16px;
        }

        .product-count {
            color: #927f83;
            font-size: 11px;
        }

        /* Filters */

        .filter-form {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto;
            gap: 12px;
            padding: 20px 24px;
            border-bottom: 1px solid #f0e8e9;
        }

        .filter-form input,
        .filter-form select {
            width: 100%;
            min-width: 0;
            padding: 11px 12px;
            border: 1px solid #e5d9db;
            border-radius: 4px;
            background: #ffffff;
            color: #514246;
            font-family: inherit;
            font-size: 11px;
            outline: none;
        }

        .filter-form input:focus,
        .filter-form select:focus {
            border-color: #bd737e;
        }

        .filter-button {
            padding: 11px 18px;
            background: #b96f7b;
            border: none;
            border-radius: 4px;
            color: #ffffff;
            font-family: inherit;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
        }

        .filter-button:hover {
            background: #a65d69;
        }

        .reset-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px;
            color: #927f83;
            font-size: 11px;
            text-decoration: none;
        }

        /* Alerts */

        .alert {
            margin: 18px 24px 0;
            padding: 12px 15px;
            border-radius: 4px;
            font-size: 12px;
        }

        .alert-success {
            background: #edf8f0;
            color: #246b3b;
            border: 1px solid #c8e7d0;
        }

        .alert-error {
            background: #fff0f0;
            color: #a52d38;
            border: 1px solid #f1c7ca;
        }

        /* Product table */

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .product-table {
            width: 100%;
            min-width: 850px;
            border-collapse: collapse;
        }

        .product-table th {
            padding: 15px 18px;
            background: #fbf8f8;
            color: #927f83;
            font-size: 10px;
            font-weight: 700;
            text-align: left;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }

        .product-table td {
            padding: 14px 18px;
            border-top: 1px solid #f0e8e9;
            font-size: 11px;
            vertical-align: middle;
        }

        .product-table tr:hover td {
            background: #fdfafa;
        }

        .product-image {
            width: 53px;
            height: 62px;
            object-fit: cover;
            border-radius: 4px;
            background: #f5eeee;
        }

        .product-name {
            display: block;
            max-width: 220px;
            color: #382a2d;
            font-weight: 600;
        }

        .product-id {
            display: block;
            margin-top: 5px;
            color: #a18e92;
            font-size: 10px;
        }

        .price {
            white-space: nowrap;
            font-weight: 600;
        }

        .status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            white-space: nowrap;
        }

        .status-active {
            background: #edf8f0;
            color: #32774b;
        }

        .status-inactive {
            background: #f5e9e9;
            color: #a65d69;
        }

        .featured-label {
            display: inline-block;
            margin-top: 5px;
            color: #a77942;
            font-size: 9px;
        }

        .action-form {
            margin: 0;
        }

        .toggle-button {
            padding: 7px 11px;
            border: 1px solid #ead5d9;
            border-radius: 4px;
            background: #f8eff0;
            color: #a65d69;
            font-family: inherit;
            font-size: 10px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
        }

        .toggle-button:hover {
            background: #b96f7b;
            border-color: #b96f7b;
            color: #ffffff;
        }

        .empty-state {
            padding: 55px 20px;
            text-align: center;
            color: #927f83;
            font-size: 13px;
        }

        .page-footer {
            margin-top: 30px;
            text-align: center;
            color: #a18e92;
            font-size: 10px;
        }

        /* Responsive */

        @media (max-width: 900px) {

            .admin-content {
                width: calc(100% - 205px);
                margin-left: 205px;
                padding: 30px 20px;
            }

            .filter-form {
                grid-template-columns: 1fr 1fr;
            }

        }

        @media (max-width: 600px) {

            .admin-content {
                width: 100%;
                margin-left: 0;
                padding: 25px 16px;
            }

            .page-heading h1 {
                font-size: 28px;
            }

            .product-stats {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .filter-form {
                grid-template-columns: 1fr;
                padding: 16px;
            }

            .panel-heading {
                padding: 18px;
            }

        }

    </style>

</head>

<body>

<?php
$activePage = "products";
include "includes/sidebar.php";
?>

<main class="admin-content">

    <section class="page-heading">

        <span class="eyebrow">INVENTORY MANAGEMENT</span>

        <h1>Product Management</h1>

        <p>
            Manage your StyleHub products, prices, categories and availability.
        </p>

    </section>


    <!-- Product Summary -->

    <section class="product-stats">

        <div class="product-stat">

            <span>Total Products</span>

            <strong>
                <?= number_format($totalProducts) ?>
            </strong>

        </div>


        <div class="product-stat">

            <span>Active Products</span>

            <strong style="color:#718b78;">
                <?= number_format($activeProducts) ?>
            </strong>

        </div>


        <div class="product-stat">

            <span>Inactive Products</span>

            <strong style="color:#b96f7b;">
                <?= number_format($inactiveProducts) ?>
            </strong>

        </div>

    </section>


    <!-- Product Management Table -->

    <section class="product-panel">

<div class="panel-heading">

    <div>
        <h2>All Products</h2>

        <span class="product-count">
            <?= count($products) ?> products found
        </span>
    </div>

    <a href="product-form.php"
       style="display:inline-block;padding:11px 17px;background:#b96f7b;color:#fff;border-radius:4px;font-size:11px;font-weight:600;text-decoration:none;">
        + ADD NEW PRODUCT
    </a>

</div>


        <?php if ($successMessage !== ""): ?>

            <div class="alert alert-success">
                <?= htmlspecialchars($successMessage, ENT_QUOTES, "UTF-8") ?>
            </div>

        <?php endif; ?>


        <?php if (!empty($errors)): ?>

            <div class="alert alert-error">

                <?php foreach ($errors as $error): ?>

                    <p>
                        <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
                    </p>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <!-- Search and Filters -->

        <form method="GET" action="products.php" class="filter-form">

            <input
                type="search"
                name="search"
                placeholder="Search product name..."
                value="<?= htmlspecialchars($search, ENT_QUOTES, "UTF-8") ?>"
            >


            <select name="category">

                <option value="0">All Categories</option>

                <?php foreach ($categories as $category): ?>

                    <option
                        value="<?= (int)$category["category_id"] ?>"
                        <?= $categoryId === (int)$category["category_id"] ? "selected" : "" ?>
                    >
                        <?= htmlspecialchars($category["category_name"], ENT_QUOTES, "UTF-8") ?>
                    </option>

                <?php endforeach; ?>

            </select>


            <select name="status">

                <option value="all" <?= $status === "all" ? "selected" : "" ?>>
                    All Status
                </option>

                <option value="active" <?= $status === "active" ? "selected" : "" ?>>
                    Active
                </option>

                <option value="inactive" <?= $status === "inactive" ? "selected" : "" ?>>
                    Inactive
                </option>

            </select>


            <button type="submit" class="filter-button">
                FILTER
            </button>

            <a href="products.php" class="reset-link">
                Reset filters
            </a>

        </form>


        <!-- Products Table -->

        <?php if (!empty($products)): ?>

            <div class="table-wrapper">

                <table class="product-table">

                    <thead>

                        <tr>

                            <th>Image</th>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Variants</th>
                            <th>Status</th>
                            <th>Actions</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($products as $product): ?>

                            <tr>

                                <td>

                                    <?php if (!empty($product["image_path"])): ?>

                                        <img
                                            src="<?= htmlspecialchars($product["image_path"], ENT_QUOTES, "UTF-8") ?>"
                                            alt="<?= htmlspecialchars($product["image_alt"] ?? $product["product_name"], ENT_QUOTES, "UTF-8") ?>"
                                            class="product-image"
                                            loading="lazy"
                                        >

                                    <?php else: ?>

                                        <div class="product-image"></div>

                                    <?php endif; ?>

                                </td>


                                <td>

                                    <span class="product-name">
                                        <?= htmlspecialchars($product["product_name"], ENT_QUOTES, "UTF-8") ?>
                                    </span>

                                    <span class="product-id">
                                        ID: #<?= (int)$product["product_id"] ?>
                                    </span>

                                    <?php if ((int)$product["is_featured"] === 1): ?>

                                        <span class="featured-label">
                                            ★ FEATURED
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <td>
                                    <?= htmlspecialchars($product["category_name"], ENT_QUOTES, "UTF-8") ?>
                                </td>


                                <td class="price">
                                    LKR <?= number_format((float)$product["base_price"], 2) ?>
                                </td>


                                <td>
                                    <?= (int)$product["variant_count"] ?>
                                </td>


                                <td>

                                    <?php if ((int)$product["is_active"] === 1): ?>

                                        <span class="status status-active">
                                            Active
                                        </span>

                                    <?php else: ?>

                                        <span class="status status-inactive">
                                            Inactive
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <td>

    <div style="display:flex;gap:7px;align-items:center;">

        <a
            href="product-form.php?id=<?= (int)$product["product_id"] ?>"
            style="padding:7px 11px;border:1px solid #e5d9db;border-radius:4px;color:#80656b;font-size:10px;text-decoration:none;"
        >
            Edit
        </a>

        <form
            method="POST"
            action="products.php"
            class="action-form"
            onsubmit="return confirm('Are you sure you want to change this product status?');"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>"
            >

            <input
                type="hidden"
                name="product_id"
                value="<?= (int)$product["product_id"] ?>"
            >

            <button type="submit" class="toggle-button">

                <?= (int)$product["is_active"] === 1
                    ? "Deactivate"
                    : "Activate" ?>

            </button>

        </form>

    </div>

</td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty-state">

                <h3>No Products Found</h3>

                <p>
                    Try another search term or change your filters.
                </p>

            </div>

        <?php endif; ?>

    </section>


    <footer class="page-footer">

        &copy; <?= date("Y") ?> StyleHub. Administration Panel.

    </footer>

</main>

</body>
</html>
