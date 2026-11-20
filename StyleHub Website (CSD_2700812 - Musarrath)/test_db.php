
<?php

require_once "config/database.php";

echo "<h1>StyleHub Database Connection Successful!</h1>";

echo "<p>PHP is successfully connected to MySQL.</p>";

echo "<p>Database: " . htmlspecialchars($conn->query("SELECT DATABASE()")->fetch_row()[0]) . "</p>";

$conn->close();

?>
