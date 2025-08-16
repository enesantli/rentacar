<?php
@date_default_timezone_set('Europe/Istanbul');

$DB_HOST = '127.0.0.1';
$DB_PORT = '3306';
$DB_NAME = 'rentacars';
$DB_USER = 'root';        // sende hangi kullanıcıysa yaz
$DB_PASS = 'Admin!1234';  // sende hangi şifreyse yaz
$DB_CHAR = 'utf8mb4';

$dsn = "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset={$DB_CHAR}";
$options = [
  PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  PDO::ATTR_EMULATE_PREPARES   => false,
];

try { $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options); }
catch (Throwable $e) { http_response_code(500); exit; } // sessiz kal (JSON’u bozma)
