<?php
// connections.php - unified connection used throughout the app
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'mydb'; // <-- make sure this is the database that contains products, categories, user_preferences, orders, etc.

$connections = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

// Proper connection check for OO mysqli
if ($connections->connect_error) {
    // log error and stop
    error_log('DB connect error: ' . $connections->connect_error);
    die('Database connection error. Check server logs.');
}

// set charset
$connections->set_charset('utf8mb4');