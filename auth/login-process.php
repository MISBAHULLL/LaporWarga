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

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    redirectToLogin('Email dan password wajib diisi.', $email);
}

if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    redirectToLogin('Format email tidak valid.', $email);
}

$statement = $pdo->prepare(
    'SELECT id, name, email, password, status
     FROM users
     WHERE email = :email
     LIMIT 1'
);

$statement->execute([
    'email' => $email,
]);

$user = $statement->fetch();

if ($user === false || !password_verify($password, $user['password'])) {
    redirectToLogin('Email atau password salah.', $email);
}

if ($user['status'] !== 'active') {
    redirectToLogin('Akun Anda sedang tidak aktif.', $email);
}

session_regenerate_id(true);

$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['user_name'] = $user['name'];
$_SESSION['user_email'] = $user['email'];

unset($_SESSION['login_error'], $_SESSION['old_email']);

header('Location: ../dashboard.php');
exit;