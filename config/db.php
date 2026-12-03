<?php
// Database connection (XAMPP defaults: user root, no password)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli('localhost', 'root', '', 'docqueue');
$conn->set_charset('utf8mb4');
