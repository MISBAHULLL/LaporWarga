<?php

declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';

$tableNames = ['users', 'citizens', 'complaints'];
$tableStatistics = [];

foreach ($tableNames as $tableName) {
    $statement = $pdo->query("SELECT COUNT(*) AS total FROM {$tableName}");
    $tableStatistics[$tableName] = (int) $statement->fetch()['total'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(APP_NAME) ?> — Pemeriksaan Awal</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/app.js" defer></script>
</head>
<body>
    <main class="setup-page">
        <section class="setup-card">
            <h1><?= htmlspecialchars(APP_NAME) ?></h1>
            <p><?= htmlspecialchars(APP_DESCRIPTION) ?></p>

            <div class="setup-status">
                Fondasi aplikasi dan koneksi database berhasil dijalankan.
            </div>

            <p>
                Data awal: <?= $tableStatistics['users'] ?> pengguna,
                <?= $tableStatistics['citizens'] ?> warga, dan
                <?= $tableStatistics['complaints'] ?> pengaduan.
            </p>
        </section>
    </main>
</body>
</html>

