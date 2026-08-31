<?php

declare(strict_types=1);

$dbHost = getenv('JERSEY_DB_HOST') ?: '127.0.0.1';
$dbName = getenv('JERSEY_DB_NAME') ?: 'jerseydoko';
$dbUser = getenv('JERSEY_DB_USER') ?: 'root';
$dbPass = getenv('JERSEY_DB_PASS') ?: '';

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection failed. Create the database by importing database/schema.sql in phpMyAdmin, then verify credentials in config/db.php.');
}
