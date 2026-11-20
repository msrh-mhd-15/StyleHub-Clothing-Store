
<?php

// Enable MySQLi error reporting
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// MySQL connection settings
$db_host = "127.0.0.1";
$db_port = 3306;
$db_name = "stylehub_db";
$db_user = "root";
$db_pass = "Msr@Mhd-1044";

try {

    // Create database connection
    $conn = new mysqli(
        $db_host,
        $db_user,
        $db_pass,
        $db_name,
        $db_port
    );

    // Set character encoding
    $conn->set_charset("utf8mb4");

} catch (mysqli_sql_exception $e) {

    // Stop execution if connection fails
    http_response_code(500);

    exit(
        "Database connection failed. " .
        "Check your MySQL server, database name, username, password and port."
    );
}
?>
