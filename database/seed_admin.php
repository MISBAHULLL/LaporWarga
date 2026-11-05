<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);

    exit('Seeder hanya dapat dijalankan melalui terminal.');
}

require_once __DIR__ . '/../config/database.php';

$adminName = 'Administrator WargaLapor';
$adminEmail = 'admin@wargalapor.test';
$adminPassword = 'admin12345';
$adminPhone = '081234567890';

$checkStatement = $pdo->prepare(
    'SELECT id
     FROM users
     WHERE email = :email
     LIMIT 1'
);

$checkStatement->execute([
    'email' => $adminEmail,
]);

$existingAdmin = $checkStatement->fetch(PDO::FETCH_ASSOC);

if ($existingAdmin !== false) {
    echo 'Akun administrator sudah tersedia.' . PHP_EOL;

    exit;
}

$hashedPassword = password_hash(
    $adminPassword,
    PASSWORD_DEFAULT
);

$insertStatement = $pdo->prepare(
    'INSERT INTO users (
        name,
        email,
        password,
        phone,
        status
     ) VALUES (
        :name,
        :email,
        :password,
        :phone,
        :status
     )'
);

$insertStatement->execute([
    'name' => $adminName,
    'email' => $adminEmail,
    'password' => $hashedPassword,
    'phone' => $adminPhone,
    'status' => 'active',
]);

echo 'Akun administrator berhasil dibuat.' . PHP_EOL;
echo 'Email: ' . $adminEmail . PHP_EOL;
echo 'Password: ' . $adminPassword . PHP_EOL;