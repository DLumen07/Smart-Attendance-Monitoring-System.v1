<?php

declare(strict_types=1);

final class Request
{
    public string $method;

    public string $path;

    /** @var array<string, string> */
    public array $headers;

    private string $rawBody;

    /** @var array<string, mixed>|null */
    private ?array $jsonBody = null;

    private function __construct(string $method, string $path, array $headers, string $rawBody)
    {
        $this->method = strtoupper($method);
        $this->path = $path;
        $this->headers = $headers;
        $this->rawBody = $rawBody;
    }

    public static function fromGlobals(): self
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $pathInfo = $_SERVER['PATH_INFO'] ?? '';
        $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
        $uriPath = parse_url($requestUri, PHP_URL_PATH);

        if (!is_string($uriPath) || $uriPath === '') {
            $uriPath = '/';
        }

        $path = $pathInfo !== '' ? $pathInfo : $uriPath;
        $normalized = preg_replace('#^.*?/index\.php#', '', $path);
        if (!is_string($normalized)) {
            $normalized = $path;
        }

        $path = '/' . ltrim($normalized, '/');

        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (strpos($key, 'HTTP_') !== 0 || !is_string($value)) {
                continue;
            }

            $headerName = str_replace('_', '-', strtolower(substr($key, 5)));
            $headers[$headerName] = $value;
        }

        $contentType = $_SERVER['CONTENT_TYPE'] ?? null;
        if (is_string($contentType)) {
            $headers['content-type'] = $contentType;
        }

        $rawBody = file_get_contents('php://input') ?: '';

        return new self($method, $path, $headers, $rawBody);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonBody(): array
    {
        if ($this->jsonBody !== null) {
            return $this->jsonBody;
        }

        if ($this->rawBody === '') {
            $this->jsonBody = [];
            return $this->jsonBody;
        }

        $decoded = json_decode($this->rawBody, true);
        if (!is_array($decoded)) {
            throw new ApiException(400, 'Invalid JSON request body', 'VALIDATION_ERROR', [
                'body' => ['Request body must be valid JSON object.'],
            ]);
        }

        $this->jsonBody = $decoded;
        return $this->jsonBody;
    }

    public function bearerToken(): ?string
    {
        $authorization = $this->headers['authorization'] ?? '';
        if (!is_string($authorization) || $authorization === '') {
            return null;
        }

        if (preg_match('/^Bearer\s+(.+)$/i', $authorization, $matches) !== 1) {
            return null;
        }

        return trim($matches[1]);
    }
}
