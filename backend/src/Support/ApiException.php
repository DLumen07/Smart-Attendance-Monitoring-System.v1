<?php

declare(strict_types=1);

final class ApiException extends RuntimeException
{
    private int $statusCode;

    /** @var array<string, array<int, string>> */
    private array $errors;

    /**
     * @param array<string, array<int, string>> $errors
     */
    public function __construct(int $statusCode, string $message, string $codeKey, array $errors = [])
    {
        parent::__construct($message);
        $this->statusCode = $statusCode;
        $this->errors = $errors;
        $this->code = 0;
        $this->codeKey = $codeKey;
    }

    private string $codeKey;

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getCodeKey(): string
    {
        return $this->codeKey;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
