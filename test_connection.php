<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$dsn = 'mysql:host=localhost;dbname=checking;charset=utf8mb4';
$dbUser = 'root';
$dbPassword = ''; // Adjust if needed

try {
    $pdo = new PDO($dsn, $dbUser, $dbPassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    echo "Database connection successful!";
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
