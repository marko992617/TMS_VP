<?php
// db.php
$DB_HOST = 'localhost';
$DB_NAME = 'vaspot_tms';
$DB_USER = 'vaspot_tms';
$DB_PASS = '1324vaspotrcko';
$DB_CHAR = 'utf8mb4';

$dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset={$DB_CHAR}";
$opt = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];
try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $opt);
} catch (Exception $e) {
    http_response_code(500);
    echo "DB connection error.";
    exit;
}