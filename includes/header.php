<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';

$pageTitle = $pageTitle ?? APP_NAME;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>
        |
        <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?>
    </title>

    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/app.js" defer></script>
</head>
<body class="app-body">
    <div class="app-shell">