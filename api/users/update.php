<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

requireAuthenticatedApiUser();
requireRequestMethod('POST');

function getUpdatePostString(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

function getUpdateInputLength(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }

    return strlen($value);
}

$csrfToken = getUpdatePostString('csrf_token');

if (!verifyCsrfToken($csrfToken)) {
    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Token keamanan tidak valid. Muat ulang halaman.',
        ],
        403
    );
}

$submittedId = getUpdatePostString('id');

if (
    filter_var(
        $submittedId,
        FILTER_VALIDATE_INT,
        [
            'options' => [
                'min_range' => 1,
            ],
        ]
    ) === false
) {
    sendJsonResponse(
        [
            'success' => false,
            'message' => 'ID pengguna tidak valid.',
            'errors' => [
                'id' => 'ID pengguna harus berupa bilangan bulat positif.',
            ],
        ],
        422
    );
}

$userId = (int) $submittedId;

$existingStatement = $pdo->prepare(
    'SELECT id
     FROM users
     WHERE id = :id
     LIMIT 1'
);

$existingStatement->execute([
    'id' => $userId,
]);

if ($existingStatement->fetch() === false) {
    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Pengguna tidak ditemukan.',
        ],
        404
    );
}

$name = getUpdatePostString('name');
$email = strtolower(getUpdatePostString('email'));
$phone = getUpdatePostString('phone');
$status = getUpdatePostString('status');
// ARRAY VALIDASI:
// Key array sama dengan nama input form yang mengalami error.
$errors = [];

$nameLength = getUpdateInputLength($name);
$emailLength = getUpdateInputLength($email);
$phoneLength = getUpdateInputLength($phone);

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

if (!in_array($status, ['active', 'inactive'], true)) {
    $errors['status'] = 'Status pengguna tidak valid.';
}

$isCurrentUser = $userId === $_SESSION['user_id'];

if ($isCurrentUser && $status === 'inactive') {
    $errors['status'] = 'Akun yang sedang digunakan tidak dapat dinonaktifkan.';
}

if (!isset($errors['email'])) {
    $emailStatement = $pdo->prepare(
        'SELECT id
         FROM users
         WHERE email = :email
           AND id <> :id
         LIMIT 1'
    );

    $emailStatement->execute([
        'email' => $email,
        'id' => $userId,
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

try {
    $updateStatement = $pdo->prepare(
        'UPDATE users
         SET name = :name,
             email = :email,
             phone = :phone,
             status = :status
         WHERE id = :id'
    );

    $updateStatement->execute([
        'name' => $name,
        'email' => $email,
        'phone' => $phone !== '' ? $phone : null,
        'status' => $status,
        'id' => $userId,
    ]);

    if ($isCurrentUser) {
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;
    }

    $detailStatement = $pdo->prepare(
        'SELECT id, name, email, phone, status, created_at
         FROM users
         WHERE id = :id
         LIMIT 1'
    );

    $detailStatement->execute([
        'id' => $userId,
    ]);

    $updatedUser = $detailStatement->fetch(PDO::FETCH_ASSOC);

    if ($updatedUser === false) {
        throw new RuntimeException('Data pengguna yang diperbarui tidak ditemukan.');
    }

    $updatedUser['id'] = (int) $updatedUser['id'];
    $updatedUser['is_current_user'] = $isCurrentUser;

    sendJsonResponse(
        [
            'success' => true,
            'message' => 'Pengguna berhasil diperbarui.',
            'data' => $updatedUser,
        ]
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
            'message' => 'Terjadi kesalahan saat memperbarui pengguna.',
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
