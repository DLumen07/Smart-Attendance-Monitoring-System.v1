<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Support/ApiException.php';
require_once __DIR__ . '/../src/Support/ApiResponder.php';
require_once __DIR__ . '/../src/Support/Request.php';
require_once __DIR__ . '/../src/Support/Database.php';
require_once __DIR__ . '/../src/Support/AuthService.php';
require_once __DIR__ . '/../src/Modules/Attendance/AttendanceService.php';
require_once __DIR__ . '/../src/Modules/Reports/ReportsService.php';

/** @var array<string, mixed> $appConfig */
$appConfig = require __DIR__ . '/../config/app.php';
/** @var array<string, mixed> $databaseConfig */
$databaseConfig = require __DIR__ . '/../config/database.php';

date_default_timezone_set((string) ($appConfig['timezone'] ?? 'UTC'));

$request = Request::fromGlobals();

$corsConfig = $appConfig['cors'] ?? [];
if (!is_array($corsConfig)) {
    $corsConfig = [];
}

$origin = $request->headers['origin'] ?? null;
$allowedOrigins = $corsConfig['allowed_origins'] ?? [];
if (!is_array($allowedOrigins)) {
    $allowedOrigins = [];
}

if (is_string($origin) && in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
} elseif ($allowedOrigins !== []) {
    $fallback = $allowedOrigins[0] ?? '*';
    if (is_string($fallback)) {
        header('Access-Control-Allow-Origin: ' . $fallback);
    }
}

header('Vary: Origin');
header('Access-Control-Allow-Credentials: true');

$allowedMethods = $corsConfig['allowed_methods'] ?? ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'];
if (!is_array($allowedMethods)) {
    $allowedMethods = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'];
}
$allowedHeaders = $corsConfig['allowed_headers'] ?? ['Content-Type', 'Authorization'];
if (!is_array($allowedHeaders)) {
    $allowedHeaders = ['Content-Type', 'Authorization'];
}

header('Access-Control-Allow-Methods: ' . implode(', ', $allowedMethods));
header('Access-Control-Allow-Headers: ' . implode(', ', $allowedHeaders));

if ($request->method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

try {
    $pdo = Database::connect($databaseConfig);
    $authService = new AuthService($pdo, $appConfig);
    $attendanceService = new AttendanceService($pdo, $appConfig);
    $reportsService = new ReportsService($pdo);
    $attendanceService->autoCloseExpiredSessions();

    $apiPrefix = (string) ($appConfig['api_prefix'] ?? '/api/v1');
    $healthPaths = ['/health', '/api/health', $apiPrefix . '/health'];

    if ($request->method === 'GET' && in_array($request->path, $healthPaths, true)) {
        ApiResponder::success(200, 'SAMS API is healthy', [
            'service' => 'sams-api',
            'version' => (string) ($appConfig['api_version'] ?? 'v1'),
            'timestamp' => gmdate('c'),
        ]);
    }

    if ($request->method === 'POST' && $request->path === $apiPrefix . '/auth/login') {
        $result = $authService->login($request->jsonBody());
        ApiResponder::success(200, 'Login successful', $result);
    }

    if ($request->method === 'GET' && $request->path === $apiPrefix . '/auth/me') {
        $result = $authService->me($request);
        ApiResponder::success(200, 'Request completed', $result);
    }

    if ($request->method === 'POST' && preg_match('#^' . preg_quote($apiPrefix, '#') . '/instructor/classes/(\d+)/sessions$#', $request->path, $matches) === 1) {
        $user = $authService->requireRole($request, ['instructor']);
        $classId = (int) $matches[1];
        $result = $attendanceService->openSession((int) $user['userId'], $classId, $request->jsonBody());
        ApiResponder::success(201, 'Session opened', $result);
    }

    if ($request->method === 'GET' && preg_match('#^' . preg_quote($apiPrefix, '#') . '/instructor/sessions/(\d+)/qr/current$#', $request->path, $matches) === 1) {
        $user = $authService->requireRole($request, ['instructor']);
        $result = $attendanceService->getCurrentQr((int) $user['userId'], (int) $matches[1]);
        ApiResponder::success(200, 'Request completed', $result);
    }

    if ($request->method === 'POST' && preg_match('#^' . preg_quote($apiPrefix, '#') . '/instructor/sessions/(\d+)/close$#', $request->path, $matches) === 1) {
        $user = $authService->requireRole($request, ['instructor']);
        $result = $attendanceService->closeSession((int) $user['userId'], (int) $matches[1], $request->jsonBody());
        ApiResponder::success(200, 'Session closed', $result);
    }

    if ($request->method === 'GET' && preg_match('#^' . preg_quote($apiPrefix, '#') . '/instructor/sessions/(\d+)/attendance$#', $request->path, $matches) === 1) {
        $user = $authService->requireRole($request, ['instructor']);
        $result = $attendanceService->getSessionAttendance((int) $user['userId'], (int) $matches[1]);
        ApiResponder::success(200, 'Request completed', $result);
    }

    if ($request->method === 'GET' && preg_match('#^' . preg_quote($apiPrefix, '#') . '/instructor/sessions/(\d+)/verification-events$#', $request->path, $matches) === 1) {
        $user = $authService->requireRole($request, ['instructor']);
        $result = $attendanceService->getVerificationEvents((int) $user['userId'], (int) $matches[1]);
        ApiResponder::success(200, 'Request completed', $result);
    }

    if ($request->method === 'POST' && $request->path === $apiPrefix . '/student/check-in') {
        $user = $authService->requireRole($request, ['student']);
        $result = $attendanceService->studentCheckIn((int) $user['userId'], $request->jsonBody());
        ApiResponder::success(200, 'Check-in successful', $result);
    }

    if ($request->method === 'POST' && preg_match('#^' . preg_quote($apiPrefix, '#') . '/student/remote-sessions/(\d+)/join$#', $request->path, $matches) === 1) {
        $user = $authService->requireRole($request, ['student']);
        $result = $attendanceService->remoteJoin((int) $user['userId'], (int) $matches[1]);
        ApiResponder::success(200, 'Remote session joined', $result);
    }

    if ($request->method === 'POST' && preg_match('#^' . preg_quote($apiPrefix, '#') . '/student/remote-sessions/(\d+)/heartbeat$#', $request->path, $matches) === 1) {
        $user = $authService->requireRole($request, ['student']);
        $result = $attendanceService->remoteHeartbeat((int) $user['userId'], (int) $matches[1]);
        ApiResponder::success(200, 'Heartbeat accepted', $result);
    }

    if ($request->method === 'POST' && preg_match('#^' . preg_quote($apiPrefix, '#') . '/student/remote-sessions/(\d+)/prompts/([a-zA-Z0-9-]+)/response$#', $request->path, $matches) === 1) {
        $user = $authService->requireRole($request, ['student']);
        $result = $attendanceService->respondPrompt((int) $user['userId'], (int) $matches[1], (string) $matches[2], $request->jsonBody());
        ApiResponder::success(200, 'Prompt response recorded', $result);
    }

    if ($request->method === 'GET' && $request->path === $apiPrefix . '/reports/overview') {
        $user = $authService->requireRole($request, ['admin', 'instructor']);
        $result = $reportsService->getOverview(
            $request->query('startDate'),
            $request->query('endDate'),
            $user
        );
        ApiResponder::success(200, 'Request completed', $result);
    }

    if ($request->method === 'GET' && $request->path === $apiPrefix . '/reports/attendance') {
        $user = $authService->requireRole($request, ['admin', 'instructor']);
        $classIdRaw = $request->query('classId');
        $classId = null;
        if ($classIdRaw !== null && $classIdRaw !== '') {
            $classId = (int) $classIdRaw;
            if ($classId <= 0) {
                throw new ApiException(422, 'Validation failed', 'VALIDATION_ERROR', [
                    'classId' => ['classId must be a positive integer.'],
                ]);
            }
        }

        $result = $reportsService->getAttendanceReport(
            $request->query('startDate'),
            $request->query('endDate'),
            $classId,
            $user
        );
        ApiResponder::success(200, 'Request completed', $result);
    }

    ApiResponder::error(404, 'Route not found', 'ROUTE_NOT_FOUND');
} catch (ApiException $exception) {
    ApiResponder::error(
        $exception->getStatusCode(),
        $exception->getMessage(),
        $exception->getCodeKey(),
        $exception->getErrors()
    );
} catch (Throwable $exception) {
    ApiResponder::error(500, 'Unexpected server-side failure', 'INTERNAL_ERROR');
}
