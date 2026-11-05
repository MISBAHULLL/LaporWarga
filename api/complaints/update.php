<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

requireAuthenticatedApiUser();
requireRequestMethod('POST');

const MAX_UPDATE_COMPLAINT_PHOTO_SIZE = 2 * 1024 * 1024;
const COMPLAINT_STATUSES = [
    'Diajukan',
    'Diverifikasi',
    'Diproses',
    'Selesai',
    'Ditolak',
];

function getUpdateComplaintPostString(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

function getUpdateComplaintInputLength(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }

    return strlen($value);
}

function parseUpdateComplaintDate(string $dateValue): ?DateTimeImmutable
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dateValue);
    $dateErrors = DateTimeImmutable::getLastErrors();
    $hasDateErrors = is_array($dateErrors)
        && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0);

    if (
        $date === false
        || $hasDateErrors
        || $date->format('Y-m-d') !== $dateValue
    ) {
        return null;
    }

    return $date;
}

function removeNewUpdateComplaintPhoto(?string $absolutePath): void
{
    if ($absolutePath !== null && is_file($absolutePath)) {
        unlink($absolutePath);
    }
}

function getComplaintPhotoAbsolutePath(?string $storedPath): ?string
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

$csrfToken = getUpdateComplaintPostString('csrf_token');

if (!verifyCsrfToken($csrfToken)) {
    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Token keamanan tidak valid. Muat ulang halaman.',
        ],
        403
    );
}

$submittedId = getUpdateComplaintPostString('id');
$submittedCitizenId = getUpdateComplaintPostString('citizen_id');
$title = getUpdateComplaintPostString('title');
$category = getUpdateComplaintPostString('category');
$location = getUpdateComplaintPostString('location');
$description = getUpdateComplaintPostString('description');
$complaintDate = getUpdateComplaintPostString('complaint_date');
$status = getUpdateComplaintPostString('status');
$responseText = getUpdateComplaintPostString('response');
$removePhoto = getUpdateComplaintPostString('remove_photo') === '1';
// ARRAY VALIDASI:
// Menampung error setiap field sebelum database diubah.
$errors = [];

if (
    filter_var(
        $submittedId,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    ) === false
) {
    $errors['id'] = 'ID pengaduan harus berupa bilangan bulat positif.';
}

if (
    filter_var(
        $submittedCitizenId,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    ) === false
) {
    $errors['citizen_id'] = 'Warga pelapor wajib dipilih.';
}

if ($title === '') {
    $errors['title'] = 'Judul wajib diisi.';
} elseif (getUpdateComplaintInputLength($title) > 150) {
    $errors['title'] = 'Judul maksimal 150 karakter.';
}

if ($category === '') {
    $errors['category'] = 'Kategori wajib diisi.';
} elseif (getUpdateComplaintInputLength($category) > 100) {
    $errors['category'] = 'Kategori maksimal 100 karakter.';
}

if ($location === '') {
    $errors['location'] = 'Lokasi wajib diisi.';
} elseif (getUpdateComplaintInputLength($location) > 200) {
    $errors['location'] = 'Lokasi maksimal 200 karakter.';
}

if ($description === '') {
    $errors['description'] = 'Deskripsi wajib diisi.';
} elseif (getUpdateComplaintInputLength($description) > 5000) {
    $errors['description'] = 'Deskripsi maksimal 5000 karakter.';
}

$parsedComplaintDate = parseUpdateComplaintDate($complaintDate);

if ($parsedComplaintDate === null) {
    $errors['complaint_date'] = 'Tanggal pengaduan tidak valid.';
} elseif ($parsedComplaintDate > new DateTimeImmutable('today')) {
    $errors['complaint_date'] = 'Tanggal pengaduan tidak boleh di masa depan.';
}

if (!in_array($status, COMPLAINT_STATUSES, true)) {
    $errors['status'] = 'Status pengaduan tidak valid.';
}

if (getUpdateComplaintInputLength($responseText) > 5000) {
    $errors['response'] = 'Respons maksimal 5000 karakter.';
}

$complaintId = isset($errors['id']) ? 0 : (int) $submittedId;
$citizenId = isset($errors['citizen_id']) ? 0 : (int) $submittedCitizenId;
$existingComplaint = false;

if (!isset($errors['id'])) {
    $existingStatement = $pdo->prepare(
        'SELECT id, photo
         FROM complaints
         WHERE id = :id
         LIMIT 1'
    );
    $existingStatement->execute(['id' => $complaintId]);
    $existingComplaint = $existingStatement->fetch(PDO::FETCH_ASSOC);

    if ($existingComplaint === false) {
        sendJsonResponse(
            [
                'success' => false,
                'message' => 'Pengaduan tidak ditemukan.',
            ],
            404
        );
    }
}

if (!isset($errors['citizen_id'])) {
    $citizenStatement = $pdo->prepare(
        'SELECT id FROM citizens WHERE id = :id LIMIT 1'
    );
    $citizenStatement->execute(['id' => $citizenId]);

    if ($citizenStatement->fetch(PDO::FETCH_ASSOC) === false) {
        $errors['citizen_id'] = 'Warga pelapor tidak ditemukan.';
    }
}

$photo = $_FILES['photo'] ?? null;
$photoExtension = null;
$photoTemporaryPath = null;
$hasNewPhoto = false;

if ($photo !== null) {
    $hasValidPhotoShape = is_array($photo)
        && isset($photo['error'], $photo['size'], $photo['tmp_name'])
        && is_int($photo['error'])
        && is_int($photo['size'])
        && is_string($photo['tmp_name']);

    if (!$hasValidPhotoShape) {
        $errors['photo'] = 'Data upload foto tidak valid.';
    } elseif ($photo['error'] !== UPLOAD_ERR_NO_FILE) {
        $hasNewPhoto = true;

        if ($photo['error'] !== UPLOAD_ERR_OK) {
            $errors['photo'] = 'Foto gagal diunggah. Silakan coba kembali.';
        } elseif (
            $photo['size'] <= 0
            || $photo['size'] > MAX_UPDATE_COMPLAINT_PHOTO_SIZE
        ) {
            $errors['photo'] = 'Ukuran foto maksimal 2 MB.';
        } elseif (!is_uploaded_file($photo['tmp_name'])) {
            $errors['photo'] = 'Sumber file foto tidak valid.';
        } else {
            $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($photo['tmp_name']);
            $allowedMimeTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
            ];

            if (
                !is_string($mimeType)
                || !array_key_exists($mimeType, $allowedMimeTypes)
            ) {
                $errors['photo'] = 'Foto harus berformat JPEG, PNG, atau WebP.';
            } else {
                $photoExtension = $allowedMimeTypes[$mimeType];
                $photoTemporaryPath = $photo['tmp_name'];
            }
        }
    }
}

if ($hasNewPhoto && $removePhoto) {
    $errors['photo'] = 'Pilih salah satu: ganti foto atau hapus foto lama.';
}

if ($errors !== []) {
    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Data pengaduan belum valid.',
            'errors' => $errors,
        ],
        422
    );
}

$oldStoredPhotoPath = is_string($existingComplaint['photo'] ?? null)
    ? $existingComplaint['photo']
    : null;
$finalStoredPhotoPath = $removePhoto ? null : $oldStoredPhotoPath;
$newAbsolutePhotoPath = null;

try {
    if ($photoExtension !== null && $photoTemporaryPath !== null) {
        $uploadDirectory = __DIR__ . '/../../uploads/complaints';

        if (!is_dir($uploadDirectory) || !is_writable($uploadDirectory)) {
            throw new RuntimeException('Direktori upload foto tidak tersedia.');
        }

        $photoFileName = bin2hex(random_bytes(16)) . '.' . $photoExtension;
        $newAbsolutePhotoPath = $uploadDirectory
            . DIRECTORY_SEPARATOR
            . $photoFileName;

        if (!move_uploaded_file($photoTemporaryPath, $newAbsolutePhotoPath)) {
            throw new RuntimeException('Foto gagal disimpan.');
        }

        $finalStoredPhotoPath = 'uploads/complaints/' . $photoFileName;
    }

    $pdo->beginTransaction();

    $updateStatement = $pdo->prepare(
        'UPDATE complaints
         SET citizen_id = :citizen_id,
             title = :title,
             category = :category,
             location = :location,
             description = :description,
             complaint_date = :complaint_date,
             photo = :photo,
             status = :status,
             response = :response
         WHERE id = :id'
    );
    $updateStatement->execute([
        'citizen_id' => $citizenId,
        'title' => $title,
        'category' => $category,
        'location' => $location,
        'description' => $description,
        'complaint_date' => $complaintDate,
        'photo' => $finalStoredPhotoPath,
        'status' => $status,
        'response' => $responseText === '' ? null : $responseText,
        'id' => $complaintId,
    ]);

    $detailStatement = $pdo->prepare(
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
         INNER JOIN citizens ON citizens.id = complaints.citizen_id
         WHERE complaints.id = :id
         LIMIT 1'
    );
    $detailStatement->execute(['id' => $complaintId]);
    $updatedComplaint = $detailStatement->fetch(PDO::FETCH_ASSOC);

    if ($updatedComplaint === false) {
        throw new RuntimeException('Data pengaduan yang diperbarui tidak ditemukan.');
    }

    $updatedComplaint['id'] = (int) $updatedComplaint['id'];
    $updatedComplaint['citizen_id'] = (int) $updatedComplaint['citizen_id'];

    $pdo->commit();

    if (
        $oldStoredPhotoPath !== null
        && $oldStoredPhotoPath !== $finalStoredPhotoPath
    ) {
        $oldAbsolutePhotoPath = getComplaintPhotoAbsolutePath(
            $oldStoredPhotoPath
        );

        if ($oldAbsolutePhotoPath !== null && is_file($oldAbsolutePhotoPath)) {
            unlink($oldAbsolutePhotoPath);
        }
    }

    sendJsonResponse(
        [
            'success' => true,
            'message' => 'Pengaduan berhasil diperbarui.',
            'data' => $updatedComplaint,
        ]
    );
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    removeNewUpdateComplaintPhoto($newAbsolutePhotoPath);
    error_log($exception->getMessage());

    if ($exception->getCode() === '23000') {
        sendJsonResponse(
            [
                'success' => false,
                'message' => 'Data pengaduan berkonflik dengan data lain. Muat ulang halaman.',
            ],
            409
        );
    }

    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Terjadi kesalahan saat memperbarui pengaduan.',
        ],
        500
    );
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    removeNewUpdateComplaintPhoto($newAbsolutePhotoPath);
    error_log($exception->getMessage());

    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Terjadi kesalahan pada server.',
        ],
        500
    );
}
