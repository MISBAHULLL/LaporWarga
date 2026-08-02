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
            'message' => 'ID pengaduan tidak valid.',
            'errors' => [
                'id' => 'ID pengaduan harus berupa bilangan bulat positif.',
            ],
        ],
        422
    );
}

$complaintId = (int) $submittedId;

$statement = $pdo->prepare(
    'SELECT
        complaints.id,
        complaints.complaint_code,
        complaints.citizen_id,
        complaints.title,
        complaints.category,
        complaints.location,
        complaints.description,
        complaints.complaint_date,
        complaints.photo,
        complaints.status,
        complaints.response,
        complaints.created_at,
        complaints.updated_at,
        citizens.identity_number,
        citizens.name AS citizen_name
     FROM complaints
     INNER JOIN citizens
         ON citizens.id = complaints.citizen_id
     WHERE complaints.id = :id
     LIMIT 1'
);

$statement->execute([
    'id' => $complaintId,
]);

$complaint = $statement->fetch(PDO::FETCH_ASSOC);

if ($complaint === false) {
    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Pengaduan tidak ditemukan.',
        ],
        404
    );
}

$complaint['id'] = (int) $complaint['id'];
$complaint['citizen_id'] = (int) $complaint['citizen_id'];

sendJsonResponse(
    [
        'success' => true,
        'message' => 'Detail pengaduan berhasil diambil.',
        'data' => $complaint,
    ]
);
