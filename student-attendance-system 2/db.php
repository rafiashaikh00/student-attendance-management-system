<?php
// Database connection (XAMPP default: user root, empty password)
$conn = new mysqli("localhost", "root", "", "attendance_system_db");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
?>
