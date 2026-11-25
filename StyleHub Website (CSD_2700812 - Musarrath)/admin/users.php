
<?php

// ==========================================
// STYLEHUB ADMIN - CUSTOMER MANAGEMENT
// ==========================================

require_once "auth.php";
require_once "../config/database.php";

function customerEscape($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

// ==========================================
// SEARCH
// ==========================================

$search = trim($_GET["search"] ?? "");

if (strlen($search) > 100) {
    $search = substr($search, 0, 100);
}

// ==========================================
// PAGINATION
// ==========================================

$perPage = 10;

$page = filter_input(INPUT_GET, "page", FILTER_VALIDATE_INT);

if (!$page || $page < 1) {
    $page = 1;
}

$offset = ($page - 1) * $perPage;

// ==========================================
// COUNT CUSTOMERS
// ==========================================

if ($search !== "") {

    $countStmt = $conn->prepare(
        "SELECT COUNT(*) AS total
         FROM users
         WHERE full_name LIKE ?
            OR email LIKE ?
            OR phone LIKE ?"
    );

    $searchTerm = "%" . $search . "%";

    $countStmt->bind_param(
        "sss",
        $searchTerm,
        $searchTerm,
        $searchTerm
    );

} else {

    $countStmt = $conn->prepare(
        "SELECT COUNT(*) AS total FROM users"
    );

}

$countStmt->execute();

$totalCustomers = (int)$countStmt->get_result()->fetch_assoc()["total"];

$countStmt->close();

$totalPages = max(1, (int)ceil($totalCustomers / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

// ==========================================
// LOAD CUSTOMERS
// ==========================================

$sql = "
    SELECT
        u.user_id,
        u.full_name,
        u.email,
        u.phone,
        u.profile_image,
        u.created_at,

        (
            SELECT COUNT(*)
            FROM orders o
            WHERE o.user_id = u.user_id
        ) AS total_orders

    FROM users u
";

if ($search !== "") {

    $sql .= "
        WHERE u.full_name LIKE ?
           OR u.email LIKE ?
           OR u.phone LIKE ?
    ";

}

$sql .= "
    ORDER BY u.created_at DESC
    LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($sql);

if ($search !== "") {

    $stmt->bind_param(
        "sssii",
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $perPage,
        $offset
    );

} else {

    $stmt->bind_param(
        "ii",
        $perPage,
        $offset
    );

}

$stmt->execute();

$result = $stmt->get_result();

$customers = [];

while ($row = $result->fetch_assoc()) {
    $customers[] = $row;
}

$stmt->close();

$conn->close();

$startNumber = $totalCustomers > 0 ? $offset + 1 : 0;
$endNumber = min($offset + $perPage, $totalCustomers);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customers | StyleHub Admin</title>

    <!-- SHARED ADMIN STYLESHEET -->
    <link rel="stylesheet" href="assets/admin.css">

    <!-- CUSTOMER PAGE STYLESHEET -->
    <link rel="stylesheet" href="assets/users.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Poppins:wght@400;500;600;700&display=swap"
          rel="stylesheet">

</head>

<body>

<?php

$activePage = "customers";
include "includes/sidebar.php";

?>

<main class="admin-content">

    <!-- PAGE HEADING -->

    <section class="page-heading">

        <span class="eyebrow">CUSTOMER MANAGEMENT</span>

        <h1>Customers</h1>

        <p>
            View registered StyleHub customers and inspect their account information.
        </p>

    </section>


    <!-- SUMMARY CARD -->

    <section class="customer-summary">

        <div class="customer-summary-icon">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                <circle cx="10" cy="7" r="4"/>
                <path d="M20 21v-2a4 4 0 0 0-3-3.87"/>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
        </div>

        <div>
            <span>Total Registered Customers</span>
            <strong><?= number_format($totalCustomers) ?></strong>
        </div>

    </section>


    <!-- CUSTOMER TABLE PANEL -->

    <section class="customer-panel">

        <div class="customer-panel-heading">

            <div>
                <h2>Customer Directory</h2>
                <p>Search and view registered customer accounts.</p>
            </div>

        </div>


        <!-- SEARCH FORM -->

        <form method="GET" action="users.php" class="customer-search">

            <div class="search-input-wrapper">

                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"/>
                    <path d="m20 20-4-4"/>
                </svg>

                <input
                    type="search"
                    name="search"
                    value="<?= customerEscape($search) ?>"
                    placeholder="Search name, email or phone number..."
                >

            </div>

            <button type="submit" class="search-button">
                SEARCH
            </button>

            <?php if ($search !== ""): ?>

                <a href="users.php" class="clear-search">
                    Clear
                </a>

            <?php endif; ?>

        </form>


        <!-- CUSTOMER TABLE -->

        <div class="customer-table-wrapper">

            <table class="customer-table">

                <thead>

                    <tr>
                        <th>Customer</th>
                        <th>Contact Information</th>
                        <th>Registered Date</th>
                        <th>Orders</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if (empty($customers)): ?>

                        <tr>
                            <td colspan="5" class="empty-state">

                                <?php if ($search !== ""): ?>

                                    No customers found matching
                                    "<?= customerEscape($search) ?>".

                                <?php else: ?>

                                    No registered customers found.

                                <?php endif; ?>

                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($customers as $customer): ?>

                            <tr>

                                <!-- CUSTOMER -->

                                <td>

                                    <div class="customer-identity">

                                        <?php
                                        $imagePath = trim((string)($customer["profile_image"] ?? ""));

                                        $validImage = (
                                            $imagePath !== "" &&
                                            strpos($imagePath, "assets/images/profiles/") === 0
                                        );
                                        ?>

                                        <?php if ($validImage): ?>

                                            <img
                                                src="../<?= customerEscape($imagePath) ?>"
                                                alt="Customer profile"
                                                class="customer-avatar"
                                            >

                                        <?php else: ?>

                                            <div class="customer-avatar placeholder-avatar">
                                                <?= customerEscape(
                                                    strtoupper(substr($customer["full_name"], 0, 1))
                                                ) ?>
                                            </div>

                                        <?php endif; ?>


                                        <div>

                                            <strong>
                                                <?= customerEscape($customer["full_name"]) ?>
                                            </strong>

                                            <small>
                                                Customer #<?= (int)$customer["user_id"] ?>
                                            </small>

                                        </div>

                                    </div>

                                </td>


                                <!-- CONTACT -->

                                <td class="contact-cell">

                                    <span>
                                        <?= customerEscape($customer["email"]) ?>
                                    </span>

                                    <small>
                                        <?= customerEscape($customer["phone"] ?: "No phone number") ?>
                                    </small>

                                </td>


                                <!-- REGISTRATION DATE -->

                                <td>

                                    <?= customerEscape(
                                        date("d M Y", strtotime($customer["created_at"]))
                                    ) ?>

                                </td>


                                <!-- ORDERS -->

                                <td>

                                    <span class="order-count">
                                        <?= (int)$customer["total_orders"] ?>
                                    </span>

                                </td>


                                <!-- ACTION -->

                                <td>

                                    <a
                                        href="customer-details.php?id=<?= (int)$customer["user_id"] ?>"
                                        class="view-customer-button"
                                    >
                                        VIEW DETAILS
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>


        <!-- TABLE FOOTER -->

        <div class="customer-table-footer">

            <span>
                Showing <?= $startNumber ?>–<?= $endNumber ?>
                of <?= number_format($totalCustomers) ?> customers
            </span>


            <?php if ($totalPages > 1): ?>

                <div class="pagination">

                    <?php if ($page > 1): ?>

                        <a href="?<?= http_build_query([
                            "search" => $search,
                            "page" => $page - 1
                        ]) ?>">
                            Previous
                        </a>

                    <?php endif; ?>


                    <span>
                        Page <?= $page ?> of <?= $totalPages ?>
                    </span>


                    <?php if ($page < $totalPages): ?>

                        <a href="?<?= http_build_query([
                            "search" => $search,
                            "page" => $page + 1
                        ]) ?>">
                            Next
                        </a>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </div>

    </section>


    <footer class="customer-footer">
        &copy; <?= date("Y") ?> StyleHub. Administration Panel.
    </footer>

</main>

</body>
</html>
