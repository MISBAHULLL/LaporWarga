<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

requireAuthenticatedApiUser();
requireRequestMethod('POST');

function getPostString(string $key, bool $shouldTrim = true): string
{
    $value = $_POST[$key] ?? '';

    if (!is_string($value)) {
        return '';
    }

    return $shouldTrim ? trim($value) : $value;
}

function getInputLength(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }

    return strlen($value);
}

$csrfToken = getPostString('csrf_token');

if (!verifyCsrfToken($csrfToken)) {
    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Token keamanan tidak valid. Muat ulang halaman.',
        ],
        403
    );
}

$name = getPostString('name');
$email = strtolower(getPostString('email'));
$phone = getPostString('phone');
$password = getPostString('password', false);
$passwordConfirmation = getPostString(
    'password_confirmation',
    false
);
$status = getPostString('status');

// ARRAY VALIDASI:
// Menyimpan pesan error berdasarkan nama field agar frontend dapat menampilkannya.
$errors = [];

$nameLength = getInputLength($name);
$emailLength = getInputLength($email);
$phoneLength = getInputLength($phone);
$passwordLength = getInputLength($password);

if ($name === '') {
    $errors['name'] = 'Nama wajib diisi.';
} elseif ($nameLength < 3 || $nameLength > 100) {
    $errors['name'] = 'Nama harus terdiri dari 3 sampai 100 karakter.';
}

if ($email === '') {
    $errors['email'] = 'Email wajib diisi.';
} elseif (
    $emailLength > 100
    || filter_var($email, FILTER_VALIDATE_EMAIL) === false
) {
    $errors['email'] = 'Format email tidak valid.';
}

if ($phoneLength > 20) {
    $errors['phone'] = 'Nomor telepon maksimal 20 karakter.';
}

if ($password === '') {
    $errors['password'] = 'Password wajib diisi.';
} elseif ($passwordLength < 8) {
    $errors['password'] = 'Password minimal 8 karakter.';
} elseif ($passwordLength > 255) {
    $errors['password'] = 'Password maksimal 255 karakter.';
}

if ($passwordConfirmation === '') {
    $errors['password_confirmation'] =
        'Konfirmasi password wajib diisi.';
} elseif ($passwordConfirmation !== $password) {
    $errors['password_confirmation'] =
        'Konfirmasi password tidak sama.';
}

if (!in_array($status, ['active', 'inactive'], true)) {
    $errors['status'] = 'Status pengguna tidak valid.';
}

if (!isset($errors['email'])) {
    $emailStatement = $pdo->prepare(
        'SELECT id
         FROM users
         WHERE email = :email
         LIMIT 1'
    );

    $emailStatement->execute([
        'email' => $email,
    ]);

    if ($emailStatement->fetch() !== false) {
        $errors['email'] = 'Email sudah digunakan.';
    }
}

if ($errors !== []) {
    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Data pengguna belum valid.',
            'errors' => $errors,
        ],
        422
    );
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);

if ($passwordHash === false) {
    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Password gagal diproses.',
        ],
        500
    );
}

try {
    $insertStatement = $pdo->prepare(
        'INSERT INTO users (
            name,
            email,
            phone,
            password,
            status
         ) VALUES (
            :name,
            :email,
            :phone,
            :password,
            :status
         )'
    );

    $insertStatement->execute([
        'name' => $name,
        'email' => $email,
        'phone' => $phone !== '' ? $phone : null,
        'password' => $passwordHash,
        'status' => $status,
    ]);

    $createdUserId = (int) $pdo->lastInsertId();

    $detailStatement = $pdo->prepare(
        'SELECT id, name, email, phone, status, created_at
         FROM users
         WHERE id = :id
         LIMIT 1'
    );

    $detailStatement->execute([
        'id' => $createdUserId,
    ]);

    $createdUser = $detailStatement->fetch(PDO::FETCH_ASSOC);

    if ($createdUser === false) {
        throw new RuntimeException(
            'Data pengguna yang baru dibuat tidak ditemukan.'
        );
    }

    $createdUser['id'] = (int) $createdUser['id'];

    sendJsonResponse(
        [
            'success' => true,
            'message' => 'Pengguna berhasil ditambahkan.',
            'data' => $createdUser,
        ],
        201
    );
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        sendJsonResponse(
            [
                'success' => false,
                'message' => 'Data pengguna belum valid.',
                'errors' => [
                    'email' => 'Email sudah digunakan.',
                ],
            ],
            422
        );
    }

    error_log($exception->getMessage());

    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Terjadi kesalahan saat menyimpan pengguna.',
        ],
        500
    );
} catch (Throwable $exception) {
    error_log($exception->getMessage());

    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Terjadi kesalahan pada server.',
        ],
        500
    );
}
