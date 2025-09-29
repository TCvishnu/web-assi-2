<?php
require_once 'env.php';
loadEnv(__DIR__ . '/.env');

$host   = getenv('DB_HOST') ?: '127.0.0.1';
$port   = getenv('DB_PORT') ?: 3306;
$db     = getenv('DB_NAME') ?: 'elearning';
$user   = getenv('DB_USER') ?: 'root';
$pass   = getenv('DB_PASS') ?: '';
$socket = getenv('DB_SOCKET') ?: '';

if ($socket) {
    $dsn = "mysql:unix_socket=$socket;dbname=$db;charset=utf8mb4";
} else {
    $dsn = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";
}

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    // echo "Connected successfully"; // optional for testing
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
