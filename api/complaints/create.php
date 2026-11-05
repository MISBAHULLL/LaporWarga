<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

requireAuthenticatedApiUser();
requireRequestMethod('POST');

const MAX_COMPLAINT_PHOTO_SIZE = 2 * 1024 * 1024;

function getCreateComplaintPostString(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

function getCreateComplaintInputLength(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }

    return strlen($value);
}

function parseComplaintDate(string $dateValue): ?DateTimeImmutable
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

function removeFailedComplaintPhoto(?string $absolutePath): void
{
    if ($absolutePath !== null && is_file($absolutePath)) {
        unlink($absolutePath);
    }
}

$csrfToken = getCreateComplaintPostString('csrf_token');

if (!verifyCsrfToken($csrfToken)) {
    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Token keamanan tidak valid. Muat ulang halaman.',
        ],
        403
    );
}

$submittedCitizenId = getCreateComplaintPostString('citizen_id');
$title = getCreateComplaintPostString('title');
$category = getCreateComplaintPostString('category');
$location = getCreateComplaintPostString('location');
$description = getCreateComplaintPostString('description');
$complaintDate = getCreateComplaintPostString('complaint_date');
// ARRAY VALIDASI:
// Menampung error warga, teks, tanggal, dan foto untuk respons 422.
$errors = [];

if (
    filter_var(
        $submittedCitizenId,
        FILTER_VALIDATE_INT,
        [
            'options' => [
                'min_range' => 1,
            ],
        ]
    ) === false
) {
    $errors['citizen_id'] = 'Warga pelapor wajib dipilih.';
}

$titleLength = getCreateComplaintInputLength($title);
$categoryLength = getCreateComplaintInputLength($category);
$locationLength = getCreateComplaintInputLength($location);
$descriptionLength = getCreateComplaintInputLength($description);

if ($title === '') {
    $errors['title'] = 'Judul wajib diisi.';
} elseif ($titleLength > 150) {
    $errors['title'] = 'Judul maksimal 150 karakter.';
}

if ($category === '') {
    $errors['category'] = 'Kategori wajib diisi.';
} elseif ($categoryLength > 100) {
    $errors['category'] = 'Kategori maksimal 100 karakter.';
}

if ($location === '') {
    $errors['location'] = 'Lokasi wajib diisi.';
} elseif ($locationLength > 200) {
    $errors['location'] = 'Lokasi maksimal 200 karakter.';
}

if ($description === '') {
    $errors['description'] = 'Deskripsi wajib diisi.';
} elseif ($descriptionLength > 5000) {
    $errors['description'] = 'Deskripsi maksimal 5000 karakter.';
}

$parsedComplaintDate = parseComplaintDate($complaintDate);

if ($parsedComplaintDate === null) {
    $errors['complaint_date'] = 'Tanggal pengaduan tidak valid.';
} elseif ($parsedComplaintDate > new DateTimeImmutable('today')) {
    $errors['complaint_date'] = 'Tanggal pengaduan tidak boleh di masa depan.';
}

$citizenId = isset($errors['citizen_id']) ? 0 : (int) $submittedCitizenId;
$citizen = false;

if (!isset($errors['citizen_id'])) {
    $citizenStatement = $pdo->prepare(
        'SELECT id, name
         FROM citizens
         WHERE id = :id
         LIMIT 1'
    );

    $citizenStatement->execute([
        'id' => $citizenId,
    ]);

    $citizen = $citizenStatement->fetch(PDO::FETCH_ASSOC);

    if ($citizen === false) {
        $errors['citizen_id'] = 'Warga pelapor tidak ditemukan.';
    }
}

$photo = $_FILES['photo'] ?? null;
$photoExtension = null;
$photoTemporaryPath = null;

if ($photo !== null) {
    $hasValidPhotoShape = is_array($photo)
        && isset($photo['error'], $photo['size'], $photo['tmp_name'])
        && is_int($photo['error'])
        && is_int($photo['size'])
        && is_string($photo['tmp_name']);

    if (!$hasValidPhotoShape) {
        $errors['photo'] = 'Data upload foto tidak valid.';
    } elseif ($photo['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($photo['error'] !== UPLOAD_ERR_OK) {
            $errors['photo'] = 'Foto gagal diunggah. Silakan coba kembali.';
        } elseif (
            $photo['size'] <= 0
            || $photo['size'] > MAX_COMPLAINT_PHOTO_SIZE
        ) {
            $errors['photo'] = 'Ukuran foto maksimal 2 MB.';
        } elseif (!is_uploaded_file($photo['tmp_name'])) {
            $errors['photo'] = 'Sumber file foto tidak valid.';
        } else {
            $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file(
                $photo['tmp_name']
            );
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

$complaintCode = sprintf(
    'PGD-%s-%s',
    date('Ymd'),
    strtoupper(bin2hex(random_bytes(4)))
);
$storedPhotoPath = null;
$absolutePhotoPath = null;

try {
    $pdo->beginTransaction();

    if ($photoExtension !== null && $photoTemporaryPath !== null) {
        $uploadDirectory = __DIR__ . '/../../uploads/complaints';

        if (!is_dir($uploadDirectory) || !is_writable($uploadDirectory)) {
            throw new RuntimeException('Direktori upload foto tidak tersedia.');
        }

        $photoFileName = bin2hex(random_bytes(16)) . '.' . $photoExtension;
        $absolutePhotoPath = $uploadDirectory . DIRECTORY_SEPARATOR . $photoFileName;

        if (!move_uploaded_file($photoTemporaryPath, $absolutePhotoPath)) {
            throw new RuntimeException('Foto gagal disimpan.');
        }

        $storedPhotoPath = 'uploads/complaints/' . $photoFileName;
    }

    $insertStatement = $pdo->prepare(
        'INSERT INTO complaints (
            complaint_code,
            citizen_id,
            title,
            category,
            location,
            description,
            complaint_date,
            photo
         ) VALUES (
            :complaint_code,
            :citizen_id,
            :title,
            :category,
            :location,
            :description,
            :complaint_date,
            :photo
         )'
    );

    $insertStatement->execute([
        'complaint_code' => $complaintCode,
        'citizen_id' => $citizenId,
        'title' => $title,
        'category' => $category,
        'location' => $location,
        'description' => $description,
        'complaint_date' => $complaintDate,
        'photo' => $storedPhotoPath,
    ]);

    $createdComplaintId = (int) $pdo->lastInsertId();

    $detailStatement = $pdo->prepare(
        'SELECT
            complaints.id,
            complaints.complaint_code,
            complaints.title,
            complaints.category,
            complaints.location,
            complaints.complaint_date,
            complaints.status,
            complaints.created_at,
            citizens.name AS citizen_name
         FROM complaints
         INNER JOIN citizens
             ON citizens.id = complaints.citizen_id
         WHERE complaints.id = :id
         LIMIT 1'
    );

    $detailStatement->execute([
        'id' => $createdComplaintId,
    ]);

    $createdComplaint = $detailStatement->fetch(PDO::FETCH_ASSOC);

    if ($createdComplaint === false) {
        throw new RuntimeException(
            'Data pengaduan yang baru dibuat tidak ditemukan.'
        );
    }

    $createdComplaint['id'] = (int) $createdComplaint['id'];

    $pdo->commit();

    sendJsonResponse(
        [
            'success' => true,
            'message' => 'Pengaduan berhasil ditambahkan.',
            'data' => $createdComplaint,
        ],
        201
    );
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    removeFailedComplaintPhoto($absolutePhotoPath);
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
            'message' => 'Terjadi kesalahan saat menyimpan pengaduan.',
        ],
        500
    );
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    removeFailedComplaintPhoto($absolutePhotoPath);
    error_log($exception->getMessage());

    sendJsonResponse(
        [
            'success' => false,
            'message' => 'Terjadi kesalahan pada server.',
        ],
        500
    );
}
