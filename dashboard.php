<?php

declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/auth/auth-check.php';

$userName = $_SESSION['user_name'];
$userEmail = $_SESSION['user_email'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <main class="setup-page">
        <section class="setup-card">
            <h1>Dashboard <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></h1>

            <p>
                Selamat datang,
                <strong>
                    <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>
                </strong>.
            </p>

            <p>
                Anda masuk menggunakan email
                <?= htmlspecialchars($userEmail, ENT_QUOTES, 'UTF-8') ?>.
            </p>

            <div class="setup-status">
                Login dan proteksi halaman berhasil dijalankan.
            <form action="logout.php" method="POST">
                <button type="submit">Logout</button>
            </form>
            </div>
        </section>
    </main>
</body>
</html>