<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

requireAuthenticatedApiUser();
requireRequestMethod('POST');

function getUpdateCitizenPostString(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

function getUpdateCitizenInputLength(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }

    return strlen($value);
}

$csrfToken = getUpdateCitizenPostString('csrf_token');

if (!verifyCsrfToken($csrfToken)) {
    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Token keamanan tidak valid. Muat ulang halaman.',
        ],
        403
    );
}

$submittedId = getUpdateCitizenPostString('id');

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
    'SELECT id
     FROM citizens
     WHERE id = :id
     LIMIT 1'
);

$existingStatement->execute([
    'id' => $citizenId,
]);

if ($existingStatement->fetch() === false) {
    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Warga tidak ditemukan.',
        ],
        404
    );
}

$identityNumber = getUpdateCitizenPostString('identity_number');
$name = getUpdateCitizenPostString('name');
$gender = getUpdateCitizenPostString('gender');
$phone = getUpdateCitizenPostString('phone');
$hamlet = getUpdateCitizenPostString('hamlet');
$address = getUpdateCitizenPostString('address');
// ARRAY VALIDASI:
// Menyimpan seluruh kesalahan input warga berdasarkan nama field.
$errors = [];

$identityNumberLength = getUpdateCitizenInputLength($identityNumber);
$nameLength = getUpdateCitizenInputLength($name);
$phoneLength = getUpdateCitizenInputLength($phone);
$hamletLength = getUpdateCitizenInputLength($hamlet);
$addressLength = getUpdateCitizenInputLength($address);

if ($identityNumberLength > 30) {
    $errors['identity_number'] = 'NIK maksimal 30 karakter.';
}

if ($name === '') {
    $errors['name'] = 'Nama wajib diisi.';
} elseif ($nameLength < 3 || $nameLength > 100) {
    $errors['name'] = 'Nama harus terdiri dari 3 sampai 100 karakter.';
}

if (!in_array($gender, ['Laki-laki', 'Perempuan'], true)) {
    $errors['gender'] = 'Jenis kelamin tidak valid.';
}

if ($phoneLength > 20) {
    $errors['phone'] = 'Nomor telepon maksimal 20 karakter.';
}

if ($hamletLength > 100) {
    $errors['hamlet'] = 'Nama dusun maksimal 100 karakter.';
}

if ($address === '') {
    $errors['address'] = 'Alamat wajib diisi.';
} elseif ($addressLength > 1000) {
    $errors['address'] = 'Alamat maksimal 1000 karakter.';
}

if ($identityNumber !== '' && !isset($errors['identity_number'])) {
    $identityStatement = $pdo->prepare(
        'SELECT id
         FROM citizens
         WHERE identity_number = :identity_number
           AND id <> :id
         LIMIT 1'
    );

    $identityStatement->execute([
        'identity_number' => $identityNumber,
        'id' => $citizenId,
    ]);

    if ($identityStatement->fetch() !== false) {
        $errors['identity_number'] = 'NIK sudah terdaftar.';
    }
}

if ($errors !== []) {
    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Data warga belum valid.',
            'errors' => $errors,
        ],
        422
    );
}

try {
    $updateStatement = $pdo->prepare(
        'UPDATE citizens
         SET identity_number = :identity_number,
             name = :name,
             gender = :gender,
             phone = :phone,
             hamlet = :hamlet,
             address = :address
         WHERE id = :id'
    );

    $updateStatement->execute([
        'identity_number' => $identityNumber !== '' ? $identityNumber : null,
        'name' => $name,
        'gender' => $gender,
        'phone' => $phone !== '' ? $phone : null,
        'hamlet' => $hamlet !== '' ? $hamlet : null,
        'address' => $address,
        'id' => $citizenId,
    ]);

    $detailStatement = $pdo->prepare(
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

    $detailStatement->execute([
        'id' => $citizenId,
    ]);

    $updatedCitizen = $detailStatement->fetch(PDO::FETCH_ASSOC);

    if ($updatedCitizen === false) {
        throw new RuntimeException(
            'Data warga yang diperbarui tidak ditemukan.'
        );
    }

    $updatedCitizen['id'] = (int) $updatedCitizen['id'];

    sendJsonResponse(
        [
            'success' => true,
            'message' => 'Warga berhasil diperbarui.',
            'data' => $updatedCitizen,
        ]
    );
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        sendJsonResponse(
            [
                'success' => false,
                'message' => 'Data warga belum valid.',
                'errors' => [
                    'identity_number' => 'NIK sudah terdaftar.',
                ],
            ],
            422
        );
    }

    error_log($exception->getMessage());

    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Terjadi kesalahan saat memperbarui warga.',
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
