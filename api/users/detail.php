<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

requireAuthenticatedApiUser();
requireRequestMethod('GET');

$submittedId = $_GET['id'] ?? null;

if (
    !is_string($submittedId)
    || filter_var(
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

$statement = $pdo->prepare(
    'SELECT id, name, email, phone, status, created_at
     FROM users
     WHERE id = :id
     LIMIT 1'
);

$statement->execute([
    'id' => $userId,
]);

$user = $statement->fetch(PDO::FETCH_ASSOC);

if ($user === false) {
    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Pengguna tidak ditemukan.',
        ],
        404
    );
}

$user['id'] = (int) $user['id'];

sendJsonResponse(
    [
        'success' => true,
        'message' => 'Detail pengguna berhasil diambil.',
        'data' => $user,
    ]
);