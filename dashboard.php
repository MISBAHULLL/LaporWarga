<?php

declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/auth/auth-check.php';

$pageTitle = 'Dashboard';
$activePage = 'dashboard';

$userName = $_SESSION['user_name'];
$userEmail = $_SESSION['user_email'];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>
<div class="app-main">
    <?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <main class="app-content">
        <section class="setup-card">
            <h2>
                Selamat datang,
                <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>
            </h2>

            <p>
                Anda masuk menggunakan email
                <?= htmlspecialchars($userEmail, ENT_QUOTES, 'UTF-8') ?>.
            </p>

            <div class="setup-status">
                Login dan proteksi halaman berhasil dijalankan.
            </div>
        </section>
    </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>