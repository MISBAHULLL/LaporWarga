<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

requireAuthenticatedApiUser();
requireRequestMethod('POST');

function getDeleteComplaintPostString(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

function getDeleteComplaintPhotoAbsolutePath(?string $storedPath): ?string
{
    if (
        $storedPath === null
        || preg_match(
            '#^uploads/complaints/[a-f0-9]{32}\.(jpg|png|webp)$#i',
            $storedPath
        ) !== 1
    ) {
        return null;
    }

    return __DIR__ . '/../../uploads/complaints/' . basename($storedPath);
}

$csrfToken = getDeleteComplaintPostString('csrf_token');

if (!verifyCsrfToken($csrfToken)) {
    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Token keamanan tidak valid. Muat ulang halaman.',
        ],
        403
    );
}

$submittedId = getDeleteComplaintPostString('id');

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
            'message' => 'ID pengaduan tidak valid.',
            'errors' => [
                'id' => 'ID pengaduan harus berupa bilangan bulat positif.',
            ],
        ],
        422
    );
}

$complaintId = (int) $submittedId;
$existingComplaint = null;

try {
    $pdo->beginTransaction();

    $existingStatement = $pdo->prepare(
        'SELECT id, title, photo
         FROM complaints
         WHERE id = :id
         LIMIT 1
         FOR UPDATE'
    );
    $existingStatement->execute([
        'id' => $complaintId,
    ]);
    $existingComplaint = $existingStatement->fetch(PDO::FETCH_ASSOC);

    if ($existingComplaint === false) {
        $pdo->rollBack();

        sendJsonResponse(
            [
                'success' => false,
                'message' => 'Pengaduan tidak ditemukan.',
            ],
            404
        );
    }

    $deleteStatement = $pdo->prepare(
        'DELETE FROM complaints
         WHERE id = :id'
    );
    $deleteStatement->execute([
        'id' => $complaintId,
    ]);

    if ($deleteStatement->rowCount() !== 1) {
        throw new RuntimeException('Tidak ada pengaduan yang dihapus.');
    }

    $pdo->commit();

    $storedPhotoPath = is_string($existingComplaint['photo'] ?? null)
        ? $existingComplaint['photo']
        : null;
    $absolutePhotoPath = getDeleteComplaintPhotoAbsolutePath(
        $storedPhotoPath
    );

    if ($absolutePhotoPath !== null && is_file($absolutePhotoPath)) {
        if (!@unlink($absolutePhotoPath)) {
            error_log(
                'Data pengaduan berhasil dihapus, tetapi foto gagal dihapus: '
                . $absolutePhotoPath
            );
        }
    }

    sendJsonResponse(
        [
            'success' => true,
            'message' => 'Pengaduan berhasil dihapus.',
            'data' => [
                'id' => $complaintId,
                'title' => $existingComplaint['title'],
            ],
        ]
    );
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($exception->getMessage());

    if ($exception->getCode() === '23000') {
        sendJsonResponse(
            [
                'success' => false,
                'message' => 'Pengaduan masih digunakan data lain dan tidak dapat dihapus.',
            ],
            409
        );
    }

    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Terjadi kesalahan saat menghapus pengaduan.',
        ],
        500
    );
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($exception->getMessage());

    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Terjadi kesalahan pada server.',
        ],
        500
    );
}
