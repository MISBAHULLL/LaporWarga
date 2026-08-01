<?php

declare(strict_types=1);

$databaseHost = '127.0.0.1';
$databasePort = '3306';
$databaseName = 'warga_lapor';
$databaseUser = 'root';
$databasePassword = '';
$databaseCharset = 'utf8mb4';

$dsn = "mysql:host={$databaseHost};port={$databasePort};dbname={$databaseName};charset={$databaseCharset}";

$pdoOptions = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $databaseUser, $databasePassword, $pdoOptions);
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    exit('Koneksi database gagal. Pastikan MySQL aktif dan database sudah diimpor.');
}

