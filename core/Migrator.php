<?php

declare(strict_types=1);

namespace Core;

use PDO;
use RuntimeException;

/**
 * Ordered PHP migration runner with batch tracking and strict test-only fresh guard.
 */
final class Migrator
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $migrationsPath,
        private readonly string $databaseName = '',
    ) {
    }

    public function ensureMigrationsTable(): void
    {
        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $this->pdo->exec(
                'CREATE TABLE IF NOT EXISTS migrations (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    name VARCHAR(255) NOT NULL UNIQUE,
                    batch INTEGER NOT NULL,
                    ran_at DATETIME NOT NULL
                )'
            );
            return;
        }

        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS migrations (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL UNIQUE,
                batch INT UNSIGNED NOT NULL,
                ran_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    /**
     * @return list<string> Names of executed migrations
     */
    public function up(): array
    {
        $this->ensureMigrationsTable();
        $ran = $this->ranMap();
        $files = $this->discoverMigrations();

        $pending = array_values(array_filter(
            $files,
            static fn (string $file): bool => !isset($ran[basename($file, '.php')])
        ));

        if ($pending === []) {
            return [];
        }

        $batch = $this->nextBatchNumber();
        $executed = [];

        foreach ($pending as $file) {
            $name = basename($file, '.php');
            $migration = $this->loadMigration($file);
            $migration->up($this->pdo);

            $stmt = $this->pdo->prepare('INSERT INTO migrations (name, batch, ran_at) VALUES (:name, :batch, :ran_at)');
            $stmt->execute([
                'name' => $name,
                'batch' => $batch,
                'ran_at' => gmdate('Y-m-d H:i:s'),
            ]);
            $executed[] = $name;
        }

        return $executed;
    }

    /**
     * @return list<array{name: string, ran: bool, batch: ?int, ran_at: ?string}>
     */
    public function status(): array
    {
        $this->ensureMigrationsTable();
        $ran = $this->ranMap();
        $files = $this->discoverMigrations();
        $rows = [];

        foreach ($files as $file) {
            $name = basename($file, '.php');
            $entry = $ran[$name] ?? null;
            $rows[] = [
                'name' => $name,
                'ran' => $entry !== null,
                'batch' => $entry !== null ? (int) $entry['batch'] : null,
                'ran_at' => $entry !== null ? (string) $entry['ran_at'] : null,
            ];
        }

        return $rows;
    }

    /**
     * Drop all tables and re-run all migrations. Strictly restricted to test databases.
     *
     * @return list<string>
     */
    public function fresh(bool $isTestEnvironment): array
    {
        if (!$isTestEnvironment || !self::isTestDatabaseName($this->databaseName)) {
            throw new RuntimeException('Refusing fresh migration on non-test database.');
        }

        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $tables = $this->pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name != 'sqlite_sequence'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                $this->pdo->exec('DROP TABLE IF EXISTS "' . str_replace('"', '', (string) $table) . '"');
            }
            return $this->up();
        }

        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            $tables = $this->pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                $safe = str_replace('`', '', (string) $table);
                $this->pdo->exec("DROP TABLE IF EXISTS `{$safe}`");
            }
        } finally {
            $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }

        return $this->up();
    }

    public static function isTestDatabaseName(string $dbName): bool
    {
        return $dbName !== '' && (str_ends_with($dbName, '_test') || str_contains($dbName, 'test'));
    }

    /**
     * @return list<string>
     */
    private function discoverMigrations(): array
    {
        $pattern = rtrim($this->migrationsPath, '/\\') . DIRECTORY_SEPARATOR . '[0-9][0-9][0-9][0-9]_*.php';
        $files = glob($pattern) ?: [];
        sort($files, SORT_STRING);
        return $files;
    }

    private function loadMigration(string $file): MigrationInterface
    {
        $instance = require $file;
        if (!$instance instanceof MigrationInterface) {
            throw new RuntimeException("Migration {$file} must return an instance of Core\\MigrationInterface.");
        }
        return $instance;
    }

    /**
     * @return array<string, array{batch: int|string, ran_at: string}>
     */
    private function ranMap(): array
    {
        $rows = $this->pdo->query('SELECT name, batch, ran_at FROM migrations ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['name']] = [
                'batch' => $row['batch'],
                'ran_at' => (string) $row['ran_at'],
            ];
        }
        return $map;
    }

    private function nextBatchNumber(): int
    {
        $max = $this->pdo->query('SELECT MAX(batch) FROM migrations')->fetchColumn();
        return ((int) $max) + 1;
    }
}
