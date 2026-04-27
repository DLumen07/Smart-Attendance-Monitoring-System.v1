<?php

declare(strict_types=1);

final class Database
{
    /**
     * @param array<string, mixed> $databaseConfig
     */
    public static function connect(array $databaseConfig): PDO
    {
        $host = (string) ($databaseConfig['host'] ?? '127.0.0.1');
        $port = (int) ($databaseConfig['port'] ?? 3306);
        $dbName = (string) ($databaseConfig['database'] ?? 'sams');
        $charset = (string) ($databaseConfig['charset'] ?? 'utf8mb4');
        $collation = (string) ($databaseConfig['collation'] ?? 'utf8mb4_unicode_ci');
        $username = (string) ($databaseConfig['username'] ?? 'root');
        $password = (string) ($databaseConfig['password'] ?? '');

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $dbName, $charset);

        /** @var array<int, mixed> $options */
        $options = (array) ($databaseConfig['options'] ?? []);
        if ($options === []) {
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
        }

        $pdo = new PDO($dsn, $username, $password, $options);
        $pdo->exec(sprintf("SET NAMES %s COLLATE %s", $charset, $collation));
        $pdo->exec("SET time_zone = '+00:00'");

        return $pdo;
    }
}
