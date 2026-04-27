<?php

declare(strict_types=1);

final class ApiResponder
{
    /**
     * @param array<string, mixed> $payload
     */
    public static function send(int $statusCode, array $payload): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * @param mixed $data
     */
    public static function success(int $statusCode, string $message, $data): void
    {
        self::send($statusCode, [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ]);
    }

    /**
     * @param array<string, array<int, string>> $errors
     */
    public static function error(int $statusCode, string $message, string $code, array $errors = []): void
    {
        $payload = [
            'success' => false,
            'message' => $message,
            'code' => $code,
        ];

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        self::send($statusCode, $payload);
    }
}
