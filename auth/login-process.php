<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

function redirectToLogin(string $message, string $email = ''): never
{
    $_SESSION['login_error'] = $message;
    $_SESSION['old_email'] = $email;

    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit;
}

# menerima post request dari form login
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

# memeriksa apakah email kosong
if ($email === '' || $password === '') {
    redirectToLogin('Email dan password wajib diisi.', $email);
}

# validasi format email tidak valid
if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    redirectToLogin('Format email tidak valid.', $email);
}

# pdo untuk objek koneksi php ke mysql statement objek yg mewakili satu query sql yg sudah disiapkan
$statement = $pdo->prepare(
    'SELECT id, name, email, password, status
     FROM users
     WHERE email = :email
     LIMIT 1'
);

# menjalankan query yg sudah disiapkan
$statement->execute([
    'email' => $email,
]);

# 1 baris query
// ARRAY DATA USER:
// Satu baris hasil login berisi id, nama, email, hash password, dan status.
$user = $statement->fetch();

# pemeriksaan email dan password
if ($user === false || !password_verify($password, $user['password'])) {
    redirectToLogin('Email atau password salah.', $email);
}

if ($user['status'] !== 'active') {
    redirectToLogin('Akun Anda sedang tidak aktif.', $email);
}

# membuat session id baru dan mempertahankan data session yang sudah ada
session_regenerate_id(true);

$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['user_name'] = $user['name'];
$_SESSION['user_email'] = $user['email'];

unset($_SESSION['login_error'], $_SESSION['old_email']);

header('Location: ../dashboard.php');
exit;
