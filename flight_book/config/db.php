<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!extension_loaded("mysqli")) {
    http_response_code(500);
    exit("<h1>PHP MySQLi extension is not enabled</h1><p>Enable the mysqli extension in your XAMPP PHP configuration, then restart Apache.</p>");
}
mysqli_report(MYSQLI_REPORT_OFF);
$dbHost = "localhost";
$dbUser = "root";
$dbPassword = "";
$dbName = "flight_booking_v2";
$dbPort = 3309;

$conn = @mysqli_connect($dbHost, $dbUser, $dbPassword, null, $dbPort);

if (!$conn) {
    http_response_code(500);
    exit("<h1>MySQL connection failed</h1><p>Start MySQL in XAMPP and make sure it is configured to use port 3309.</p><p>Details: " . htmlspecialchars(mysqli_connect_error(), ENT_QUOTES, "UTF-8") . "</p>");
}
$createDatabase = "CREATE DATABASE IF NOT EXISTS " . $dbName . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
if (!mysqli_query($conn, $createDatabase)) {
    http_response_code(500);
    exit("<h1>Could not create the project database</h1><p>Make sure your MySQL user can create databases.</p><p>Details: " . htmlspecialchars(mysqli_error($conn), ENT_QUOTES, "UTF-8") . "</p>");
}
if (!mysqli_select_db($conn, $dbName)) {
    http_response_code(500);
    exit("<h1>Could not select the project database.</h1>");
}
mysqli_set_charset($conn, "utf8mb4");
date_default_timezone_set("Africa/Cairo");
?>