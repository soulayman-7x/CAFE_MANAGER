<?php

declare(strict_types=1);

namespace Core;

use PDO;
use PDOException;
use PDOStatement;
use Throwable;

/**
 * Singleton-capable PDO database wrapper with UTC timezone, prepared statements, and deadlock-retry transactions.
 */
class Database
{
    private static ?self $instance = null;
    private ?PDO $pdo = null;
    private int $transactionDepth = 0;

    /**
     * @param array{
     *   host: string,
     *   port: int,
     *   database: string,
     *   username: string,
     *   password: string,
     *   charset?: string,
     *   collation?: string,
     *   timezone?: string
     * } $config
     */
    public function __construct(private readonly array $config)
    {
    }

    public static function getInstance(?array $config = null): self
    {
        if (self::$instance === null) {
            if ($config === null) {
                $config = require dirname(__DIR__) . '/config/database.php';
            }
            self::$instance = new self($config);
        }

        return self::$instance;
    }

    public static function setInstance(?self $database): void
    {
        self::$instance = $database;
    }

    public function pdo(): PDO
    {
        if ($this->pdo !== null) {
            return $this->pdo;
        }

        $charset = $this->config['charset'] ?? 'utf8mb4';
        $collation = $this->config['collation'] ?? 'utf8mb4_unicode_ci';
        $timezone = $this->config['timezone'] ?? '+00:00';

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $this->config['host'],
            (int) $this->config['port'],
            $this->config['database'],
            $charset
        );

        $this->pdo = new PDO(
            $dsn,
            $this->config['username'],
            $this->config['password'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]
        );

        $this->pdo->exec("SET NAMES '{$charset}' COLLATE '{$collation}'");
        $this->pdo->exec("SET time_zone = '{$timezone}'");

        return $this->pdo;
    }

    public function setPdo(PDO $pdo): void
    {
        $this->pdo = $pdo;
    }

    public function disconnect(): void
    {
        $this->pdo = null;
        $this->transactionDepth = 0;
    }

    /**
     * @param array<int|string, mixed> $params
     */
    public function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * @param array<int|string, mixed> $params
     * @return array<string, mixed>|null
     */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->query($sql, $params)->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<int|string, mixed> $params
     * @return list<array<string, mixed>>
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        $rows = $this->query($sql, $params)->fetchAll();
        return is_array($rows) ? $rows : [];
    }

    /**
     * @param array<int|string, mixed> $params
     */
    public function execute(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }

    public function lastInsertId(): string
    {
        return $this->pdo()->lastInsertId();
    }

    /**
     * Execute a callback inside a database transaction with deadlock retry on top-level transactions.
     *
     * @template T
     * @param callable(self): T $callback
     * @return T
     */
    public function transaction(callable $callback, int $maxRetries = 3): mixed
    {
        if ($this->transactionDepth > 0) {
            return $callback($this);
        }

        $attempt = 0;
        while (true) {
            $attempt++;
            $pdo = $this->pdo();
            $pdo->beginTransaction();
            $this->transactionDepth = 1;

            try {
                $result = $callback($this);
                if ($pdo->inTransaction()) {
                    $pdo->commit();
                }
                $this->transactionDepth = 0;
                return $result;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $this->transactionDepth = 0;

                if ($attempt < $maxRetries && $this->isRetryableDeadlock($e)) {
                    usleep(10000 * $attempt);
                    continue;
                }

                throw $e;
            }
        }
    }

    private function isRetryableDeadlock(Throwable $e): bool
    {
        if (!$e instanceof PDOException) {
            return false;
        }

        $sqlState = (string) $e->getCode();
        $driverCode = isset($e->errorInfo[1]) ? (int) $e->errorInfo[1] : 0;

        return $sqlState === '40001' || in_array($driverCode, [1205, 1213], true);
    }
}
