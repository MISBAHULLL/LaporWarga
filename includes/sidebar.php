<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';

$activePage = $activePage ?? '';

// ARRAY PENTING:
// Menyimpan konfigurasi menu sebelum dibuat menjadi link melalui foreach.
$navigationItems = [
    [
        'key' => 'dashboard',
        'label' => 'Dashboard',
        'href' => 'dashboard.php',
    ],
    [
        'key' => 'users',
        'label' => 'Data Pengguna',
        'href' => 'users.php',
    ],
    [
        'key' => 'citizens',
        'label' => 'Data Warga',
        'href' => 'citizens.php',
    ],
    [
        'key' => 'complaints',
        'label' => 'Data Pengaduan',
        'href' => 'complaints.php',
    ],
];
?>
<aside class="app-sidebar" id="app-sidebar">
    <a class="sidebar-brand" href="dashboard.php">
        <span class="sidebar-brand-mark" aria-hidden="true">WL</span>

        <span class="sidebar-brand-text">
            <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?>
        </span>
    </a>

    <nav class="sidebar-navigation" aria-label="Navigasi utama">
        <?php foreach ($navigationItems as $item): ?>
            <?php $isActive = $item['key'] === $activePage; ?>

            <a
                class="sidebar-link<?= $isActive ? ' is-active' : '' ?>"
                href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>"
                <?= $isActive ? 'aria-current="page"' : '' ?>
            >
                <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endforeach; ?>
    </nav>
</aside>
