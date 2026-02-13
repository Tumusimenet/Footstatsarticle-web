<?php
// db_connection.php
$host = 'localhost';
$db   = 'bloger'; // REPLACE THIS
$user = 'root';     // REPLACE THIS
$pass = '';     // REPLACE THIS
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // Log the error message for debugging (never display to users in production)
    error_log("Database connection error: " . $e->getMessage());
    // Friendly message for the user
    die("A database connection error occurred. Please try again later.");
}
?>