<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pathInfo = $_SERVER['PATH_INFO'] ?? '';
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$uriPath = parse_url($requestUri, PHP_URL_PATH);

if (!is_string($uriPath) || $uriPath === '') {
    $uriPath = '/';
}

$path = $pathInfo !== '' ? $pathInfo : $uriPath;
$normalized = preg_replace('#^.*?/index\\.php#', '', $path);
if (!is_string($normalized)) {
    $normalized = $path;
}

$path = '/' . ltrim($normalized, '/');

$healthPaths = ['/health', '/api/health', '/api/v1/health'];

if ($method === 'GET' && in_array($path, $healthPaths, true)) {
    respond(200, [
        'success' => true,
        'message' => 'SAMS API is healthy',
        'data' => [
            'service' => 'sams-api',
            'version' => 'v1',
            'timestamp' => gmdate('c'),
        ],
    ]);
}

respond(404, [
    'success' => false,
    'message' => 'Route not found',
    'code' => 'ROUTE_NOT_FOUND',
]);

function respond(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}
