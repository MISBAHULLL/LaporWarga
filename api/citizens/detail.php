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
            'message' => 'ID warga tidak valid.',
            'errors' => [
                'id' => 'ID warga harus berupa bilangan bulat positif.',
            ],
        ],
        422
    );
}

$citizenId = (int) $submittedId;

$statement = $pdo->prepare(
    'SELECT
        id,
        identity_number,
        name,
        gender,
        phone,
        hamlet,
        address,
        created_at
     FROM citizens
     WHERE id = :id
     LIMIT 1'
);

$statement->execute([
    'id' => $citizenId,
]);

$citizen = $statement->fetch(PDO::FETCH_ASSOC);

if ($citizen === false) {
    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Warga tidak ditemukan.',
        ],
        404
    );
}

$citizen['id'] = (int) $citizen['id'];

sendJsonResponse(
    [
        'success' => true,
        'message' => 'Detail warga berhasil diambil.',
        'data' => $citizen,
    ]
);
