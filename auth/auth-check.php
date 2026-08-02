<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/session.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

if (!isset($_SESSION['user_id'])) {
    $_SESSION['login_error'] = 'Silakan login untuk mengakses halaman tersebut.';

    header('Location: login.php');
    exit;
}