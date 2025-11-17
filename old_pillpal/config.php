<?php
$host = "127.0.0.1";  // Use 127.0.0.1 to force TCP
$port = 3306;          // XAMPP's MySQL default port
$user = "root";
$pass = "";
$db   = "pillpal_db";

// Connect using MySQLi
$conn = new mysqli($host, $user, $pass, $db, $port);

// Check connection
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>
