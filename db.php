<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/EnvLoader.php';
EnvLoader::load(__DIR__ . '/.env');

// Retrieve variables safely using getenv()
$db_host = getenv('DB_HOST');
$db_user = getenv('DB_USER');
$db_pass = getenv('DB_PASS');
$db_name = getenv('DB_NAME');

// Initialize structural mysqli database engine link connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Handle configuration failure diagnostic warnings
if ($conn->connect_error) {
    die("Database architectural connection failed: " . $conn->connect_error);
}

// Enforce modern clean UTF-8 unicode encoding character standard parameters
$conn->set_charset("utf8mb4");
?>