<?php
// Database & Application Configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'vaccination_db');
define('DB_PORT', 3306);

// Base application URL
define('BASE_URL', '/vaccination');
define('APP_NAME', 'VAXORA');
define('APP_TAGLINE', 'The Future of Child Immunization');

// MySQLi Connection with error suppression
$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

if ($conn->connect_error) {
    die("Database Connection Failed: " . htmlspecialchars($conn->connect_error));
}

$conn->set_charset('utf8mb4');
