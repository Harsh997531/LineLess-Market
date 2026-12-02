<?php
// Copy this file to db.php and configure your local database credentials.
$conn = new mysqli("localhost", "YOUR_DB_USERNAME", "YOUR_DB_PASSWORD", "lineless_market");
if ($conn->connect_error) {
    die("Database connection failed");
}
$conn->set_charset("utf8mb4");
?>
