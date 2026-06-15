<?php


// Start session securely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Error reporting (Set to 0 for production, E_ALL for development)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Global Constants
define('BASE_URL', 'https://darkorchid-stork-494472.hostingersite.com/'); // Adjust this to your local server path
define('DB_HOST', 'localhost'); // Default XAMPP host
define('DB_USER', ' '); // Default XAMPP user
define('DB_PASS', '');     // Default XAMPP password
define('DB_NAME', ''); // Default XAMPP database name

// Establish MySQLi Connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// Set charset to UTF-8
$conn->set_charset("utf8mb4");
