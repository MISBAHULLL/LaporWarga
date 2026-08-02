<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/csrf.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

function sendJsonResponse(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);

    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

function requireAuthenticatedApiUser(): void
{
    if (
        !isset($_SESSION['user_id'])
        || !is_int($_SESSION['user_id'])
        || $_SESSION['user_id'] <= 0
    ) {
        sendJsonResponse(
            [
                'success' => false,
                'message' => 'Sesi Anda telah berakhir. Silakan login kembali.',
            ],
            401
        );
    }
}

function requireRequestMethod(string $expectedMethod): void
{
    $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($requestMethod !== $expectedMethod) {
        header('Allow: ' . $expectedMethod);

        sendJsonResponse(
            [
                'success' => false,
                'message' => 'Metode request tidak diizinkan.',
            ],
            405
        );
    }
}