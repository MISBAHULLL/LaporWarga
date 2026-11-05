<?php

declare(strict_types=1);

# memuat konfigurasi aplikasi
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/session.php';

# array global $_SESSION memeriksa user yang sudah login
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

# memanggil pesan erorr login
$loginError = $_SESSION['login_error'] ?? null;
$oldEmail = $_SESSION['old_email'] ?? '';

# menghapus flash data key dari array session    
unset($_SESSION['login_error'], $_SESSION['old_email']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <main class="setup-page">
        <section class="login-card">
    <div class="login-header">
        <h1>Silakan Login</h1>

        <p>
            Gunakan akun petugas untuk mengakses pengelolaan pengaduan warga.
        </p>
    </div>

    <?php if ($loginError !== null): ?>
        <div class="login-alert" role="alert">
            <?= htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form
        class="login-form"
        action="auth/login-process.php"
        method="POST"
    >
        <div class="form-group">
            <label for="email">Email</label>

            <input
                type="email"
                id="email"
                name="email"
                value="<?= htmlspecialchars($oldEmail, ENT_QUOTES, 'UTF-8') ?>"
                placeholder="Masukkan email"
                maxlength="100"
                autocomplete="username"
                required
            >
        </div>

        <div class="form-group">
            <label for="password">Password</label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Masukkan password"
                autocomplete="current-password"
                required
            >
        </div>

        <button class="login-button" type="submit">
            Masuk
        </button>
    </form>

    <a class="login-back" href="index.php">
        Kembali
    </a>
        </section>
    </main>
</body>
</html>