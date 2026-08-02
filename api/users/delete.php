<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

requireAuthenticatedApiUser();
requireRequestMethod('POST');

function getDeletePostString(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

$csrfToken = getDeletePostString('csrf_token');

if (!verifyCsrfToken($csrfToken)) {
    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Token keamanan tidak valid. Muat ulang halaman.',
        ],
        403
    );
}

$submittedId = getDeletePostString('id');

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

if ($userId === $_SESSION['user_id']) {
    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Akun yang sedang digunakan tidak dapat dihapus.',
        ],
        422
    );
}

$existingStatement = $pdo->prepare(
    'SELECT id, name
     FROM users
     WHERE id = :id
     LIMIT 1'
);

$existingStatement->execute([
    'id' => $userId,
]);

$existingUser = $existingStatement->fetch(PDO::FETCH_ASSOC);

if ($existingUser === false) {
    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Pengguna tidak ditemukan.',
        ],
        404
    );
}

try {
    $deleteStatement = $pdo->prepare(
        'DELETE FROM users
         WHERE id = :id'
    );

    $deleteStatement->execute([
        'id' => $userId,
    ]);

    if ($deleteStatement->rowCount() !== 1) {
        throw new RuntimeException('Tidak ada pengguna yang dihapus.');
    }

    sendJsonResponse(
        [
            'success' => true,
            'message' => 'Pengguna berhasil dihapus.',
            'data' => [
                'id' => $userId,
                'name' => $existingUser['name'],
            ],
        ]
    );
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        sendJsonResponse(
            [
                'success' => false,
                'message' => 'Pengguna masih terhubung dengan data lain dan tidak dapat dihapus.',
            ],
            409
        );
    }

    error_log($exception->getMessage());

    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Terjadi kesalahan saat menghapus pengguna.',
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
