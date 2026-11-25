
<?php

// ==========================================
// STYLEHUB ADMIN - CATEGORY MANAGEMENT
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

function categoryEscape($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

// ==========================================
// FORM DEFAULTS
// ==========================================

$categoryId = 0;
$categoryName = "";
$description = "";
$imagePath = "";

// ==========================================
// EDIT MODE
// ==========================================

$editId = filter_input(INPUT_GET, "edit", FILTER_VALIDATE_INT);

if ($editId && $editId > 0) {

    $stmt = $conn->prepare(
        "SELECT category_id, category_name, description, image_path
         FROM categories
         WHERE category_id = ?
         LIMIT 1"
    );

    $stmt->bind_param("i", $editId);
    $stmt->execute();

    $editCategory = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if ($editCategory) {

        $categoryId = (int)$editCategory["category_id"];
        $categoryName = $editCategory["category_name"];
        $description = $editCategory["description"] ?? "";
        $imagePath = $editCategory["image_path"] ?? "";

    } else {

        $errors[] = "The selected category could not be found.";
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
        // ADD / UPDATE CATEGORY
        // ==================================

        if ($action === "save") {

            $categoryId = filter_var(
                $_POST["category_id"] ?? 0,
                FILTER_VALIDATE_INT
            );

            if (!$categoryId || $categoryId < 0) {
                $categoryId = 0;
            }

            $categoryName = trim($_POST["category_name"] ?? "");
            $description = trim($_POST["description"] ?? "");
            $imagePath = trim($_POST["image_path"] ?? "");

            // Name validation
            if (
                $categoryName === "" ||
                strlen($categoryName) > 100
            ) {
                $errors[] = "Enter a category name between 1 and 100 characters.";
            }

            // Description validation
            if (strlen($description) > 10000) {
                $errors[] = "The description is too long.";
            }

            // Image URL validation
            if ($imagePath !== "") {

                $scheme = strtolower(
                    (string)parse_url($imagePath, PHP_URL_SCHEME)
                );

                if (
                    !filter_var($imagePath, FILTER_VALIDATE_URL) ||
                    !in_array($scheme, ["http", "https"], true) ||
                    strlen($imagePath) > 255
                ) {
                    $errors[] = "Enter a valid HTTP or HTTPS image URL (maximum 255 characters).";
                }
            }

            if (empty($errors)) {

                try {

                    if ($categoryId > 0) {

                        // Update existing category
                        $stmt = $conn->prepare(
                            "UPDATE categories
                             SET
                                category_name = ?,
                                description = ?,
                                image_path = ?
                             WHERE category_id = ?"
                        );

                        $stmt->bind_param(
                            "sssi",
                            $categoryName,
                            $description,
                            $imagePath,
                            $categoryId
                        );

                        $stmt->execute();
                        $stmt->close();

                        header("Location: categories.php?updated=1");
                        exit;

                    } else {

                        // Create new category
                        $stmt = $conn->prepare(
                            "INSERT INTO categories
                                (category_name, description, image_path)
                             VALUES (?, ?, ?)"
                        );

                        $stmt->bind_param(
                            "sss",
                            $categoryName,
                            $description,
                            $imagePath
                        );

                        $stmt->execute();
                        $stmt->close();

                        header("Location: categories.php?created=1");
                        exit;
                    }

                } catch (mysqli_sql_exception $exception) {

                    if ($exception->getCode() === 1062) {

                        $errors[] = "A category with this name already exists.";

                    } else {

                        error_log(
                            "StyleHub category error: " . $exception->getMessage()
                        );

                        $errors[] = "Unable to save the category. Please try again.";
                    }
                }
            }
        }

        // ==================================
        // DELETE CATEGORY
        // ==================================

        elseif ($action === "delete") {

            $deleteId = filter_var(
                $_POST["category_id"] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$deleteId || $deleteId < 1) {

                $errors[] = "Invalid category selected.";

            } else {

                // Check whether products use this category
                $checkStmt = $conn->prepare(
                    "SELECT COUNT(*) AS total
                     FROM products
                     WHERE category_id = ?"
                );

                $checkStmt->bind_param("i", $deleteId);
                $checkStmt->execute();

                $assignedProducts = (int)$checkStmt
                    ->get_result()
                    ->fetch_assoc()["total"];

                $checkStmt->close();

                if ($assignedProducts > 0) {

                    $errors[] = "This category cannot be deleted because $assignedProducts product(s) are assigned to it. Reassign those products first.";

                } else {

                    $deleteStmt = $conn->prepare(
                        "DELETE FROM categories
                         WHERE category_id = ?"
                    );

                    $deleteStmt->bind_param("i", $deleteId);
                    $deleteStmt->execute();

                    $deleted = $deleteStmt->affected_rows;

                    $deleteStmt->close();

                    if ($deleted === 1) {

                        header("Location: categories.php?deleted=1");
                        exit;

                    } else {

                        $errors[] = "Category not found.";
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
    $successMessage = "Category created successfully.";
}

if (isset($_GET["updated"])) {
    $successMessage = "Category updated successfully.";
}

if (isset($_GET["deleted"])) {
    $successMessage = "Category deleted successfully.";
}

// ==========================================
// GET CATEGORY LIST
// ==========================================

$categories = $conn->query(
    "SELECT
        c.category_id,
        c.category_name,
        c.description,
        c.image_path,
        COUNT(p.product_id) AS product_count

     FROM categories c

     LEFT JOIN products p
        ON p.category_id = c.category_id

     GROUP BY
        c.category_id,
        c.category_name,
        c.description,
        c.image_path

     ORDER BY c.category_id ASC"
);

$totalCategories = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM categories"
)->fetch_assoc()["total"];

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>
        <link rel="stylesheet" href="assets/admin.css">

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Category Management | StyleHub Admin</title>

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
            margin-bottom: 28px;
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

        /* Summary */

        .category-summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 25px;
            padding: 20px 23px;
            background: #ffffff;
            border: 1px solid #eadfe0;
            border-radius: 7px;
        }

        .category-summary span {
            color: #817276;
            font-size: 12px;
        }

        .category-summary strong {
            display: block;
            margin-top: 5px;
            font-size: 27px;
        }

        /* Layout */

        .category-layout {
            display: grid;
            grid-template-columns: minmax(280px, 0.85fr) minmax(0, 1.6fr);
            align-items: start;
            gap: 22px;
        }

        .panel {
            background: #ffffff;
            border: 1px solid #eadfe0;
            border-radius: 7px;
            overflow: hidden;
        }

        .panel-heading {
            padding: 20px 22px;
            border-bottom: 1px solid #f0e8e9;
        }

        .panel-heading h2 {
            margin: 0;
            font-size: 15px;
        }

        .panel-body {
            padding: 22px;
        }

        /* Form */

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 7px;
            margin-bottom: 17px;
        }

        .form-group label {
            color: #66565b;
            font-size: 11px;
            font-weight: 600;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #e5d9db;
            border-radius: 4px;
            color: #382a2d;
            font-family: inherit;
            font-size: 12px;
            outline: none;
        }

        .form-group textarea {
            min-height: 105px;
            resize: vertical;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #bd737e;
        }

        .form-help {
            color: #a18e92;
            font-size: 10px;
        }

        .form-actions {
            display: flex;
            gap: 9px;
            flex-wrap: wrap;
        }

        .save-button {
            padding: 11px 17px;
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
            padding: 10px 15px;
            border: 1px solid #e5d9db;
            border-radius: 4px;
            color: #817276;
            font-size: 11px;
            text-decoration: none;
        }

        /* Alerts */

        .alert {
            margin-bottom: 18px;
            padding: 12px 15px;
            border-radius: 4px;
            font-size: 11px;
            line-height: 1.7;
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

        /* Table */

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .category-table {
            width: 100%;
            min-width: 490px;
            border-collapse: collapse;
        }

        .category-table th {
            padding: 14px 15px;
            background: #fbf8f8;
            color: #927f83;
            font-size: 10px;
            text-align: left;
            text-transform: uppercase;
        }

        .category-table td {
            padding: 15px;
            border-top: 1px solid #f0e8e9;
            font-size: 11px;
            vertical-align: middle;
        }

        .category-name {
            font-weight: 600;
            color: #382a2d;
        }

        .category-description {
            display: block;
            margin-top: 4px;
            max-width: 230px;
            color: #927f83;
            font-size: 10px;
            line-height: 1.5;
        }

        .count-label {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 20px;
            background: #f5e9eb;
            color: #a65d69;
            font-size: 10px;
            font-weight: 600;
            white-space: nowrap;
        }

        .action-group {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .edit-button {
            display: inline-block;
            padding: 7px 10px;
            border: 1px solid #e5d9db;
            border-radius: 4px;
            color: #80656b;
            font-size: 10px;
            text-decoration: none;
        }

        .edit-button:hover {
            background: #f8eff0;
        }

        .delete-button {
            padding: 7px 10px;
            border: 1px solid #f1c7ca;
            border-radius: 4px;
            background: #fff0f0;
            color: #b02a37;
            font-family: inherit;
            font-size: 10px;
            cursor: pointer;
        }

        .delete-button:hover {
            background: #dc3545;
            color: #ffffff;
        }

        .empty-state {
            padding: 35px 20px;
            text-align: center;
            color: #927f83;
            font-size: 12px;
        }

        .page-footer {
            margin-top: 30px;
            text-align: center;
            color: #a18e92;
            font-size: 10px;
        }

        /* Responsive */

        @media (max-width: 1100px) {

            .category-layout {
                grid-template-columns: 1fr;
            }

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

            .page-heading h1 {
                font-size: 28px;
            }

            .panel-body {
                padding: 17px;
            }

        }

    </style>

</head>

<body>

<?php
$activePage = "categories";
include "includes/sidebar.php";
?>

<main class="admin-content">

    <section class="page-heading">

        <span class="eyebrow">STORE ORGANISATION</span>

        <h1>Category Management</h1>

        <p>
            Create, update and organise your StyleHub product categories.
        </p>

    </section>


    <section class="category-summary">

        <div>

            <span>Total Categories</span>

            <strong>
                <?= number_format($totalCategories) ?>
            </strong>

        </div>

    </section>


    <?php if ($successMessage !== ""): ?>

        <div class="alert alert-success">
            <?= categoryEscape($successMessage) ?>
        </div>

    <?php endif; ?>


    <?php if (!empty($errors)): ?>

        <div class="alert alert-error">

            <?php foreach ($errors as $error): ?>

                <div><?= categoryEscape($error) ?></div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>


    <section class="category-layout">


        <!-- ADD / EDIT FORM -->

        <div class="panel">

            <div class="panel-heading">

                <h2>
                    <?= $categoryId > 0 ? "Edit Category" : "Add New Category" ?>
                </h2>

            </div>


            <div class="panel-body">

                <form method="POST" action="categories.php<?= $categoryId > 0 ? "?edit=" . $categoryId : "" ?>">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= categoryEscape($csrfToken) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="save"
                    >

                    <input
                        type="hidden"
                        name="category_id"
                        value="<?= (int)$categoryId ?>"
                    >


                    <div class="form-group">

                        <label for="category_name">
                            Category Name *
                        </label>

                        <input
                            type="text"
                            id="category_name"
                            name="category_name"
                            maxlength="100"
                            value="<?= categoryEscape($categoryName) ?>"
                            placeholder="Example: Footwear"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="description">
                            Description
                        </label>

                        <textarea
                            id="description"
                            name="description"
                            maxlength="10000"
                            placeholder="Describe this category..."
                        ><?= categoryEscape($description) ?></textarea>

                    </div>


                    <div class="form-group">

                        <label for="image_path">
                            Category Image URL
                        </label>

                        <input
                            type="url"
                            id="image_path"
                            name="image_path"
                            maxlength="255"
                            value="<?= categoryEscape($imagePath) ?>"
                            placeholder="https://example.com/category.jpg"
                        >

                        <span class="form-help">
                            Optional. Use a valid HTTP or HTTPS image URL.
                        </span>

                    </div>


                    <div class="form-actions">

                        <button type="submit" class="save-button">

                            <?= $categoryId > 0 ? "SAVE CHANGES" : "CREATE CATEGORY" ?>

                        </button>


                        <?php if ($categoryId > 0): ?>

                            <a href="categories.php" class="cancel-button">
                                Cancel
                            </a>

                        <?php endif; ?>

                    </div>

                </form>

            </div>

        </div>


        <!-- CATEGORY LIST -->

        <div class="panel">

            <div class="panel-heading">

                <h2>Existing Categories</h2>

            </div>


            <?php if ($categories->num_rows > 0): ?>

                <div class="table-wrapper">

                    <table class="category-table">

                        <thead>

                            <tr>
                                <th>Category</th>
                                <th>Products</th>
                                <th>Actions</th>
                            </tr>

                        </thead>


                        <tbody>

                            <?php while ($category = $categories->fetch_assoc()): ?>

                                <tr>

                                    <td>

                                        <span class="category-name">

                                            <?= categoryEscape($category["category_name"]) ?>

                                        </span>

                                        <?php if (!empty($category["description"])): ?>

                                            <span class="category-description">

                                                <?= categoryEscape($category["description"]) ?>

                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <td>

                                        <span class="count-label">

                                            <?= (int)$category["product_count"] ?>

                                            Products

                                        </span>

                                    </td>


                                    <td>

                                        <div class="action-group">

                                            <a
                                                href="categories.php?edit=<?= (int)$category["category_id"] ?>"
                                                class="edit-button"
                                            >
                                                Edit
                                            </a>


                                            <?php if ((int)$category["product_count"] === 0): ?>

                                                <form
                                                    method="POST"
                                                    action="categories.php"
                                                    onsubmit="return confirm('Permanently delete this category? This cannot be undone.');"
                                                >

                                                    <input
                                                        type="hidden"
                                                        name="csrf_token"
                                                        value="<?= categoryEscape($csrfToken) ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="action"
                                                        value="delete"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="category_id"
                                                        value="<?= (int)$category["category_id"] ?>"
                                                    >

                                                    <button
                                                        type="submit"
                                                        class="delete-button"
                                                    >
                                                        Delete
                                                    </button>

                                                </form>

                                            <?php endif; ?>

                                        </div>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="empty-state">
                    No categories found.
                </div>

            <?php endif; ?>

        </div>

    </section>


    <footer class="page-footer">

        &copy; <?= date("Y") ?> StyleHub. Administration Panel.

    </footer>

</main>

</body>
</html>
