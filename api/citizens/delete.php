<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

requireAuthenticatedApiUser();
requireRequestMethod('POST');

function getDeleteCitizenPostString(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

$csrfToken = getDeleteCitizenPostString('csrf_token');

if (!verifyCsrfToken($csrfToken)) {
    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Token keamanan tidak valid. Muat ulang halaman.',
        ],
        403
    );
}

$submittedId = getDeleteCitizenPostString('id');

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
            'message' => 'ID warga tidak valid.',
            'errors' => [
                'id' => 'ID warga harus berupa bilangan bulat positif.',
            ],
        ],
        422
    );
}

$citizenId = (int) $submittedId;

$existingStatement = $pdo->prepare(
    'SELECT id, name
     FROM citizens
     WHERE id = :id
     LIMIT 1'
);

$existingStatement->execute([
    'id' => $citizenId,
]);

$existingCitizen = $existingStatement->fetch(PDO::FETCH_ASSOC);

if ($existingCitizen === false) {
    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Warga tidak ditemukan.',
        ],
        404
    );
}

try {
    $deleteStatement = $pdo->prepare(
        'DELETE FROM citizens
         WHERE id = :id'
    );

    $deleteStatement->execute([
        'id' => $citizenId,
    ]);

    if ($deleteStatement->rowCount() !== 1) {
        throw new RuntimeException('Tidak ada warga yang dihapus.');
    }

    sendJsonResponse(
        [
            'success' => true,
            'message' => 'Warga berhasil dihapus.',
            'data' => [
                'id' => $citizenId,
                'name' => $existingCitizen['name'],
            ],
        ]
    );
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        sendJsonResponse(
            [
                'success' => false,
                'message' => 'Warga masih memiliki data pengaduan dan tidak dapat dihapus.',
            ],
            409
        );
    }

    error_log($exception->getMessage());

    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Terjadi kesalahan saat menghapus warga.',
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
