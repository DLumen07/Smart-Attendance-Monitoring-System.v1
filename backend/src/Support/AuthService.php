<?php

declare(strict_types=1);

final class AuthService
{
    private PDO $pdo;

    private string $tokenSecret;

    private int $accessTokenTtlSeconds;

    /**
     * @param array<string, mixed> $appConfig
     */
    public function __construct(PDO $pdo, array $appConfig)
    {
        $this->pdo = $pdo;
        $this->accessTokenTtlSeconds = (int) ($appConfig['auth']['access_token_ttl_seconds'] ?? 900);

        $secret = getenv('API_TOKEN_SECRET');
        if (!is_string($secret) || trim($secret) === '') {
            $appName = (string) ($appConfig['app_name'] ?? 'SAMS API');
            $apiVersion = (string) ($appConfig['api_version'] ?? 'v1');
            $secret = hash('sha256', $appName . '|' . $apiVersion . '|local-dev-secret');
        }

        $this->tokenSecret = $secret;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function login(array $payload): array
    {
        $email = trim((string) ($payload['email'] ?? ''));
        $password = (string) ($payload['password'] ?? '');

        $errors = [];
        if ($email === '') {
            $errors['email'] = ['Email is required.'];
        }
        if ($password === '') {
            $errors['password'] = ['Password is required.'];
        }

        if ($errors !== []) {
            throw new ApiException(422, 'Validation failed', 'VALIDATION_ERROR', $errors);
        }

        $stmt = $this->pdo->prepare('SELECT user_id, email, password_hash, first_name, last_name, status FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();

        if (!is_array($row) || !isset($row['password_hash']) || !is_string($row['password_hash']) || $row['password_hash'] === '') {
            throw new ApiException(401, 'Invalid credentials', 'UNAUTHENTICATED');
        }

        if ((string) ($row['status'] ?? 'inactive') !== 'active') {
            throw new ApiException(403, 'Account is not active', 'FORBIDDEN');
        }

        if (!password_verify($password, $row['password_hash'])) {
            throw new ApiException(401, 'Invalid credentials', 'UNAUTHENTICATED');
        }

        $userId = (int) $row['user_id'];
        $roles = $this->fetchRoles($userId);
        $token = $this->issueAccessToken($userId);

        $this->pdo->prepare('UPDATE users SET last_login_at = UTC_TIMESTAMP() WHERE user_id = :userId')
            ->execute(['userId' => $userId]);

        return [
            'accessToken' => $token,
            'refreshToken' => null,
            'expiresIn' => $this->accessTokenTtlSeconds,
            'user' => [
                'userId' => $userId,
                'email' => (string) $row['email'],
                'firstName' => (string) $row['first_name'],
                'lastName' => (string) $row['last_name'],
                'roles' => $roles,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function requireUser(Request $request): array
    {
        $token = $request->bearerToken();
        if ($token === null || $token === '') {
            throw new ApiException(401, 'Authentication required', 'UNAUTHENTICATED');
        }

        $payload = $this->validateAccessToken($token);
        $userId = (int) ($payload['sub'] ?? 0);
        if ($userId <= 0) {
            throw new ApiException(401, 'Invalid token payload', 'UNAUTHENTICATED');
        }

        $user = $this->findUserById($userId);
        if ($user === null) {
            throw new ApiException(401, 'User account not found', 'UNAUTHENTICATED');
        }

        return $user;
    }

    /**
     * @param array<int, string> $requiredRoles
     * @return array<string, mixed>
     */
    public function requireRole(Request $request, array $requiredRoles): array
    {
        $user = $this->requireUser($request);
        $roles = $user['roles'] ?? [];
        if (!is_array($roles)) {
            $roles = [];
        }

        $intersection = array_values(array_intersect($requiredRoles, $roles));
        if ($intersection === []) {
            throw new ApiException(403, 'Operation not allowed', 'FORBIDDEN');
        }

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    public function me(Request $request): array
    {
        $user = $this->requireUser($request);

        return [
            'userId' => $user['userId'],
            'email' => $user['email'],
            'firstName' => $user['firstName'],
            'lastName' => $user['lastName'],
            'roles' => $user['roles'],
        ];
    }

    private function issueAccessToken(int $userId): string
    {
        $now = time();
        $payload = [
            'sub' => $userId,
            'iat' => $now,
            'exp' => $now + $this->accessTokenTtlSeconds,
            'jti' => bin2hex(random_bytes(8)),
        ];

        $payloadEncoded = $this->base64UrlEncode((string) json_encode($payload, JSON_UNESCAPED_SLASHES));
        $signature = hash_hmac('sha256', $payloadEncoded, $this->tokenSecret);

        return $payloadEncoded . '.' . $signature;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAccessToken(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            throw new ApiException(401, 'Invalid token', 'UNAUTHENTICATED');
        }

        [$payloadEncoded, $signature] = $parts;
        $expectedSignature = hash_hmac('sha256', $payloadEncoded, $this->tokenSecret);

        if (!hash_equals($expectedSignature, $signature)) {
            throw new ApiException(401, 'Invalid token signature', 'UNAUTHENTICATED');
        }

        $payloadRaw = $this->base64UrlDecode($payloadEncoded);
        $payload = json_decode($payloadRaw, true);
        if (!is_array($payload)) {
            throw new ApiException(401, 'Invalid token payload', 'UNAUTHENTICATED');
        }

        $exp = (int) ($payload['exp'] ?? 0);
        if ($exp <= time()) {
            throw new ApiException(401, 'Token expired', 'TOKEN_EXPIRED');
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findUserById(int $userId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT user_id, email, first_name, last_name, status FROM users WHERE user_id = :userId LIMIT 1');
        $stmt->execute(['userId' => $userId]);
        $row = $stmt->fetch();

        if (!is_array($row)) {
            return null;
        }

        if ((string) ($row['status'] ?? 'inactive') !== 'active') {
            return null;
        }

        return [
            'userId' => (int) $row['user_id'],
            'email' => (string) $row['email'],
            'firstName' => (string) $row['first_name'],
            'lastName' => (string) $row['last_name'],
            'roles' => $this->fetchRoles((int) $row['user_id']),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function fetchRoles(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT r.role_key
             FROM user_roles ur
             INNER JOIN roles r ON r.role_id = ur.role_id
             WHERE ur.user_id = :userId
             ORDER BY r.role_key ASC'
        );
        $stmt->execute(['userId' => $userId]);

        $roles = [];
        while (($row = $stmt->fetch()) !== false) {
            if (is_array($row) && isset($row['role_key']) && is_string($row['role_key'])) {
                $roles[] = $row['role_key'];
            }
        }

        return $roles;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): string
    {
        $padding = 4 - (strlen($value) % 4);
        if ($padding < 4) {
            $value .= str_repeat('=', $padding);
        }

        $decoded = base64_decode(strtr($value, '-_', '+/'), true);
        if (!is_string($decoded)) {
            throw new ApiException(401, 'Invalid token encoding', 'UNAUTHENTICATED');
        }

        return $decoded;
    }
}
