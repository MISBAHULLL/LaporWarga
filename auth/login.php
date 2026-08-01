<?php

declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/session.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$loginError = $_SESSION['login_error'] ?? null;
$oldEmail = $_SESSION['old_email'] ?? '';

unset($_SESSION['login_error'], $_SESSION['old_email']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login — <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <main class="setup-page">
        <section class="setup-card">
            <h1>Masuk ke <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></h1>

            <p>
                Gunakan akun petugas untuk mengakses pengelolaan pengaduan warga.
            </p>

            <?php if ($loginError !== null): ?>
                <div role="alert">
                    <?= htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form action="auth/login-process.php" method="POST">
                <div>
                    <label for="email">Email</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= htmlspecialchars($oldEmail, ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="100"
                        autocomplete="username"
                        required
                    >
                </div>

                <div>
                    <label for="password">Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit">Masuk</button>
            </form>
        </section>
    </main>
</body>
</html>