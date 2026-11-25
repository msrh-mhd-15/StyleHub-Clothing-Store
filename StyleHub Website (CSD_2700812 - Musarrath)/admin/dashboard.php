
<?php

// ==========================================
// STYLEHUB ADMIN DASHBOARD
// ==========================================

require_once "auth.php";
require_once "../config/database.php";

// Get dashboard statistics
$customers = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM users"
)->fetch_assoc()["total"];

$products = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM products"
)->fetch_assoc()["total"];

$orders = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM orders"
)->fetch_assoc()["total"];

$messages = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM contact_messages"
)->fetch_assoc()["total"];

// Additional statistics
$pendingOrders = (int)$conn->query(
    "SELECT COUNT(*) AS total
     FROM orders
     WHERE order_status = 'pending'"
)->fetch_assoc()["total"];

$newMessages = (int)$conn->query(
    "SELECT COUNT(*) AS total
     FROM contact_messages
     WHERE status = 'new'"
)->fetch_assoc()["total"];


// ==========================================
// DASHBOARD CHART DATA
// ==========================================

// 1. ORDER VALUE - LAST 7 DAYS
// Excludes cancelled orders.
// This represents order value, not necessarily collected payments.

$dailyOrderValues = [];

for ($i = 6; $i >= 0; $i--) {

    $date = date("Y-m-d", strtotime("-$i days"));

    $dailyOrderValues[$date] = 0;

}

$salesStmt = $conn->prepare(
    "SELECT
        DATE(created_at) AS order_date,
        SUM(total_amount) AS total_value
     FROM orders
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
       AND order_status != 'cancelled'
     GROUP BY DATE(created_at)
     ORDER BY order_date"
);

$salesStmt->execute();

$salesResult = $salesStmt->get_result();

while ($row = $salesResult->fetch_assoc()) {

    $dailyOrderValues[$row["order_date"]] =
        (float)$row["total_value"];

}

$salesStmt->close();

$salesLabels = [];

$salesValues = [];

foreach ($dailyOrderValues as $date => $value) {

    $salesLabels[] = date("D", strtotime($date));

    $salesValues[] = $value;

}


// 2. ORDER STATUS DISTRIBUTION

$orderStatusCounts = [

    "pending" => 0,
    "confirmed" => 0,
    "shipped" => 0,
    "delivered" => 0,
    "cancelled" => 0

];

$statusResult = $conn->query(
    "SELECT order_status, COUNT(*) AS total
     FROM orders
     GROUP BY order_status"
);

while ($row = $statusResult->fetch_assoc()) {

    if (array_key_exists($row["order_status"], $orderStatusCounts)) {

        $orderStatusCounts[$row["order_status"]] =
            (int)$row["total"];

    }

}


// 3. STOCK OVERVIEW - PRODUCT VARIANTS

$stockCounts = [

    "Out of Stock" => 0,
    "Low Stock" => 0,
    "Available" => 0

];

$stockResult = $conn->query(
    "SELECT
        SUM(CASE WHEN stock_quantity = 0 THEN 1 ELSE 0 END) AS out_of_stock,
        SUM(CASE WHEN stock_quantity BETWEEN 1 AND 5 THEN 1 ELSE 0 END) AS low_stock,
        SUM(CASE WHEN stock_quantity > 5 THEN 1 ELSE 0 END) AS available
     FROM product_variants"
);

$stockRow = $stockResult->fetch_assoc();

$stockCounts["Out of Stock"] = (int)($stockRow["out_of_stock"] ?? 0);

$stockCounts["Low Stock"] = (int)($stockRow["low_stock"] ?? 0);

$stockCounts["Available"] = (int)($stockRow["available"] ?? 0);


// 4. PREPARE DATA FOR JAVASCRIPT CHARTS

$salesLabelsJSON = json_encode(
    $salesLabels,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);

$salesValuesJSON = json_encode(
    $salesValues,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);

$orderStatusJSON = json_encode(
    array_values($orderStatusCounts),
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);

$stockCountsJSON = json_encode(
    array_values($stockCounts),
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);


$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>
<link rel="stylesheet" href="assets/admin.css">
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | StyleHub</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Poppins:wght@400;500;600;700&display=swap"
          rel="stylesheet">

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            background: #f8f3f2;
            font-family: "Poppins", sans-serif;
            color: #382a2d;
        }

        .topbar {
            min-height: 75px;
            padding: 15px 5%;
            background: #ffffff;
            border-bottom: 1px solid #eadfe0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            width: auto;
        }

        .brand {
            font-family: "Playfair Display", serif;
            font-size: 28px;
            font-weight: 700;
            color: #382a2d;
            text-decoration: none;
        }

        .brand span {
            color: #bd737e;
        }

        .admin-info {
            text-align: right;
            font-size: 12px;
            color: #817276;
        }

        .admin-info strong {
            display: block;
            color: #382a2d;
            font-size: 13px;
        }

        .dashboard-container {
            max-width: 1250px;
            margin: 0 auto;
            padding: 45px 25px;
        }

        .welcome-section {
            margin-bottom: 35px;
        }

        .eyebrow {
            color: #b96f7b;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        h1 {
            font-family: "Playfair Display", serif;
            font-size: 36px;
            margin: 8px 0;
        }

        .welcome-section p {
            color: #817276;
            font-size: 14px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }

        .stat-card {
            background: #ffffff;
            border: 1px solid #eadfe0;
            border-radius: 7px;
            padding: 25px;
            min-height: 145px;
            box-shadow: 0 5px 20px rgba(56, 42, 45, 0.035);
        }

        .stat-label {
            color: #817276;
            font-size: 13px;
            font-weight: 500;
        }

        .stat-number {
            display: block;
            margin-top: 12px;
            font-size: 32px;
            font-weight: 700;
            color: #382a2d;
        }

        .stat-card:nth-child(2) .stat-number {
            color: #b96f7b;
        }

        .stat-card:nth-child(3) .stat-number {
            color: #92745e;
        }

        .stat-card:nth-child(4) .stat-number {
            color: #718b78;
        }

        .overview-section {
            margin-top: 35px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .overview-card {
            background: #ffffff;
            border: 1px solid #eadfe0;
            border-radius: 7px;
            padding: 25px;
        }

        .overview-card h2 {
            font-size: 16px;
            margin-bottom: 18px;
        }

        .overview-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            padding: 13px 0;
            border-top: 1px solid #f0e8e9;
            font-size: 13px;
        }

        .overview-item strong {
            color: #b96f7b;
            font-size: 17px;
        }

        .dashboard-note {
            margin-top: 30px;
            padding: 18px 20px;
            background: #f1e9e9;
            border-radius: 5px;
            color: #75676a;
            font-size: 12px;
            line-height: 1.7;
        }

        .footer {
            text-align: center;
            padding: 25px;
            color: #9a898d;
            font-size: 11px;
        }

        @media (max-width: 900px) {

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

        }

        @media (max-width: 600px) {

            .topbar {
                padding: 15px 20px;
                align-items: flex-start;
            }

            .brand {
                font-size: 23px;
            }

            .admin-info {
                font-size: 10px;
            }

            .dashboard-container {
                padding: 30px 18px;
            }

            h1 {
                font-size: 29px;
            }

            .stats-grid,
            .overview-section {
                grid-template-columns: 1fr;
            }

        }

        .admin-info form {
    margin-top: 8px;
}

.logout-button {
    padding: 7px 16px;
    background: #dc3545;
    color: #ffffff;
    border: none;
    border-radius: 4px;
    font-family: inherit;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.3s ease;
}

.logout-button:hover {
    background: #b02a37;
}


/* ==========================================
   DASHBOARD ANALYTICS CHARTS
========================================== */

.dashboard-charts {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 20px;
    margin-top: 25px;
}

.chart-card {
    min-width: 0;
    padding: 25px;
    background: #ffffff;
    border: 1px solid #eadfe0;
    border-radius: 7px;
    box-shadow: 0 5px 20px rgba(56, 42, 45, 0.035);
}

.chart-heading {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 22px;
}

.chart-heading h2 {
    margin: 0;
    font-size: 15px;
    color: #382a2d;
}

.chart-heading p {
    margin-top: 6px;
    color: #a18e92;
    font-size: 10px;
}

.chart-tag {
    padding: 6px 10px;
    border-radius: 4px;
    background: #f5e9eb;
    color: #a65d69;
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 0.5px;
}

.chart-container {
    position: relative;
    width: 100%;
    height: 280px;
}

.doughnut-container {
    height: 280px;
    max-width: 360px;
    margin: 0 auto;
}

.stock-chart-card {
    grid-column: 1 / -1;
}

.stock-chart-card .chart-container {
    height: 260px;
}

.stock-chart-note {
    margin-top: 12px;
    color: #a18e92;
    font-size: 10px;
}

@media (max-width: 900px) {

    .dashboard-charts {
        grid-template-columns: 1fr;
    }

    .stock-chart-card {
        grid-column: auto;
    }

}

@media (max-width: 600px) {

    .chart-card {
        padding: 18px;
    }

    .chart-container {
        height: 230px;
    }

    .doughnut-container {
        height: 250px;
    }

}


    </style>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
</head>

<body>
    <?php
$activePage = "dashboard";
include "includes/sidebar.php";
?>

    <header class="topbar">

        <a href="dashboard.php" class="brand">
            STYLE<span>HUB.</span>
        </a>

        <div class="admin-info">

    <strong>
        <?= htmlspecialchars($_SESSION["admin_name"], ENT_QUOTES, "UTF-8") ?>
    </strong>

    <span>Administrator</span>

    <form action="logout.php" method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION["admin_csrf_token"], ENT_QUOTES, "UTF-8") ?>"
        >

        <button type="submit" class="logout-button">
            Logout
        </button>

    </form>

</div>

    </header>


    <main class="dashboard-container">

        <section class="welcome-section">

            <span class="eyebrow">
                ADMINISTRATION
            </span>

            <h1>Dashboard Overview</h1>

            <p>
                Welcome back, <?= htmlspecialchars($_SESSION["admin_name"], ENT_QUOTES, "UTF-8") ?>.
                Here is your StyleHub store overview.
            </p>
            
        </section>


        <!-- Dashboard Statistics -->

        <section class="stats-grid">

            <div class="stat-card">

                <span class="stat-label">
                    Total Customers
                </span>

                <strong class="stat-number">
                    <?= number_format($customers) ?>
                </strong>

            </div>


            <div class="stat-card">

                <span class="stat-label">
                    Total Products
                </span>

                <strong class="stat-number">
                    <?= number_format($products) ?>
                </strong>

            </div>


            <div class="stat-card">

                <span class="stat-label">
                    Total Orders
                </span>

                <strong class="stat-number">
                    <?= number_format($orders) ?>
                </strong>

            </div>


            <div class="stat-card">

                <span class="stat-label">
                    Contact Messages
                </span>

                <strong class="stat-number">
                    <?= number_format($messages) ?>
                </strong>

            </div>

        </section>


        <!-- Additional Overview -->

        <section class="overview-section">

            <div class="overview-card">

                <h2>Order Overview</h2>

                <div class="overview-item">

                    <span>Pending Orders</span>

                    <strong>
                        <?= number_format($pendingOrders) ?>
                    </strong>

                </div>

                <div class="overview-item">

                    <span>All Orders</span>

                    <strong>
                        <?= number_format($orders) ?>
                    </strong>

                </div>

            </div>


            <div class="overview-card">

                <h2>Message Overview</h2>

                <div class="overview-item">

                    <span>New Messages</span>

                    <strong>
                        <?= number_format($newMessages) ?>
                    </strong>

                </div>

                <div class="overview-item">

                    <span>All Messages</span>

                    <strong>
                        <?= number_format($messages) ?>
                    </strong>

                </div>

            </div>

        </section>


<!-- ==========================================
     DASHBOARD ANALYTICS
========================================== -->

<section class="dashboard-charts">

    <!-- ORDER VALUE CHART -->

    <div class="chart-card sales-chart-card">

        <div class="chart-heading">

            <div>
                <h2>Order Value Overview</h2>
                <p>Non-cancelled order totals · Last 7 days</p>
            </div>

            <span class="chart-tag">WEEKLY</span>

        </div>

        <div class="chart-container">
            <canvas id="salesChart"></canvas>
        </div>

    </div>


    <!-- ORDER STATUS DOUGHNUT -->

    <div class="chart-card">

        <div class="chart-heading">

            <div>
                <h2>Order Status</h2>
                <p>Distribution of all orders</p>
            </div>

        </div>

        <div class="chart-container doughnut-container">
            <canvas id="orderStatusChart"></canvas>
        </div>

    </div>


    <!-- STOCK OVERVIEW -->

    <div class="chart-card stock-chart-card">

        <div class="chart-heading">

            <div>
                <h2>Inventory Overview</h2>
                <p>Product variant stock availability</p>
            </div>

        </div>

        <div class="chart-container">
            <canvas id="stockChart"></canvas>
        </div>

        <p class="stock-chart-note">
            Low stock means 1–5 units remaining.
        </p>

    </div>

</section>


        <div class="dashboard-note">

            <strong>Dashboard information:</strong>

            These figures are retrieved directly from your
            StyleHub MySQL database. Management sections
            will be added in the following steps.

        </div>

    </main>


    <footer class="footer">

        &copy; <?= date("Y") ?> StyleHub. Administration Panel.

    </footer>

<script>

// ==========================================
// STYLEHUB DASHBOARD CHARTS
// ==========================================

const chartFont = {
    family: "Poppins",
    size: 10
};

const chartGrid = "#f0e8e9";


// 1. ORDER VALUE LINE CHART

const salesCanvas = document.getElementById("salesChart");

new Chart(salesCanvas, {

    type: "line",

    data: {

        labels: <?= $salesLabelsJSON ?>,

        datasets: [{

            label: "Order Value (LKR)",

            data: <?= $salesValuesJSON ?>,

            borderColor: "#bd737e",

            backgroundColor: "rgba(189, 115, 126, 0.12)",

            borderWidth: 3,

            fill: true,

            tension: 0.4,

            pointRadius: 4,

            pointBackgroundColor: "#bd737e",

            pointBorderColor: "#ffffff",

            pointBorderWidth: 2

        }]

    },

    options: {

        responsive: true,

        maintainAspectRatio: false,

        plugins: {

            legend: {
                display: false
            },

            tooltip: {

                callbacks: {

                    label: function(context) {

                        return "LKR " +
                            Number(context.raw).toLocaleString("en-LK", {
                                minimumFractionDigits: 2
                            });

                    }

                }

            }

        },

        scales: {

            x: {

                grid: {
                    display: false
                },

                ticks: {
                    font: chartFont,
                    color: "#817276"
                }

            },

            y: {

                beginAtZero: true,

                grid: {
                    color: chartGrid
                },

                ticks: {

                    font: chartFont,

                    color: "#817276",

                    callback: function(value) {
                        return "LKR " + Number(value).toLocaleString("en-LK");
                    }

                }

            }

        }

    }

});


// 2. ORDER STATUS DOUGHNUT CHART

const statusCanvas = document.getElementById("orderStatusChart");

new Chart(statusCanvas, {

    type: "doughnut",

    data: {

        labels: [
            "Pending",
            "Confirmed",
            "Shipped",
            "Delivered",
            "Cancelled"
        ],

        datasets: [{

            data: <?= $orderStatusJSON ?>,

            backgroundColor: [
                "#bd737e",
                "#92745e",
                "#8ca6bd",
                "#718b78",
                "#d88d85"
            ],

            borderWidth: 3,

            borderColor: "#ffffff",

            hoverOffset: 7

        }]

    },

    options: {

        responsive: true,

        maintainAspectRatio: false,

        cutout: "68%",

        plugins: {

            legend: {

                position: "bottom",

                labels: {
                    font: chartFont,
                    color: "#817276",
                    usePointStyle: true,
                    padding: 15
                }

            }

        }

    }

});


// 3. INVENTORY BAR CHART

const stockCanvas = document.getElementById("stockChart");

new Chart(stockCanvas, {

    type: "bar",

    data: {

        labels: [
            "Out of Stock",
            "Low Stock",
            "Available"
        ],

        datasets: [{

            label: "Product Variants",

            data: <?= $stockCountsJSON ?>,

            backgroundColor: [
                "#d88d85",
                "#c49a68",
                "#718b78"
            ],

            borderRadius: 5,

            maxBarThickness: 65

        }]

    },

    options: {

        responsive: true,

        maintainAspectRatio: false,

        plugins: {

            legend: {
                display: false
            }

        },

        scales: {

            x: {

                grid: {
                    display: false
                },

                ticks: {
                    font: chartFont,
                    color: "#817276"
                }

            },

            y: {

                beginAtZero: true,

                ticks: {
                    precision: 0,
                    font: chartFont,
                    color: "#817276"
                },

                grid: {
                    color: chartGrid
                }

            }

        }

    }

});

</script>


</body>

</html>
