<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';

$pageTitle = $pageTitle ?? APP_NAME;
$currentUserName = $_SESSION['user_name'] ?? 'Petugas';
?>
<header class="app-navbar">
    <div class="navbar-heading">
        <button
            type="button"
            class="sidebar-toggle"
            id="sidebar-toggle"
            aria-controls="app-sidebar"
            aria-expanded="false"
            aria-label="Buka menu navigasi"
        >
            <span aria-hidden="true">&#9776;</span>
        </button>

        <div>
            <p class="navbar-eyebrow">
                <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?>
            </p>

            <h1 class="navbar-title">
                <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>
            </h1>
        </div>
    </div>

    <div class="navbar-user">
        <span class="navbar-user-name">
            <?= htmlspecialchars($currentUserName, ENT_QUOTES, 'UTF-8') ?>
        </span>

        <form action="logout.php" method="POST">
            <button type="submit" class="logout-button">
                Logout
            </button>
        </form>
    </div>
</header>