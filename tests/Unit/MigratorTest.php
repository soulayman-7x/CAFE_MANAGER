<?php

declare(strict_types=1);

namespace Tests\Unit;

use Core\Migrator;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MigratorTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cafe_mgr_test_' . bin2hex(random_bytes(4));
        mkdir($this->tempDir, 0777, true);

        file_put_contents(
            $this->tempDir . '/0001_create_alpha.php',
            <<<'PHP'
<?php
declare(strict_types=1);
return new class implements \Core\MigrationInterface {
    public function up(\PDO $pdo): void {
        $pdo->exec('CREATE TABLE alpha (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL)');
    }
    public function down(\PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS alpha');
    }
};
PHP
        );
    }

    protected function tearDown(): void
    {
        foreach (glob($this->tempDir . '/*.php') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->tempDir);
    }

    public function testRunsPendingMigrationsIdempotentlyWithBatches(): void
    {
        $pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $migrator = new Migrator($pdo, $this->tempDir, 'cafe_manager_test');

        $first = $migrator->up();
        $this->assertSame(['0001_create_alpha'], $first);

        // Second call is idempotent
        $this->assertSame([], $migrator->up());

        // Add second migration -> runs in batch 2
        file_put_contents(
            $this->tempDir . '/0002_create_beta.php',
            <<<'PHP'
<?php
declare(strict_types=1);
return new class implements \Core\MigrationInterface {
    public function up(\PDO $pdo): void {
        $pdo->exec('CREATE TABLE beta (id INTEGER PRIMARY KEY AUTOINCREMENT)');
    }
    public function down(\PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS beta');
    }
};
PHP
        );

        $second = $migrator->up();
        $this->assertSame(['0002_create_beta'], $second);

        $status = $migrator->status();
        $this->assertCount(2, $status);
        $this->assertSame(1, $status[0]['batch']);
        $this->assertSame(2, $status[1]['batch']);
    }

    public function testRefusesFreshOnNonTestDatabase(): void
    {
        $pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $migrator = new Migrator($pdo, $this->tempDir, 'cafe_manager');

        $this->expectException(RuntimeException::class);
        $migrator->fresh(false);
    }

    public function testFreshWorksOnTestDatabase(): void
    {
        $pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $migrator = new Migrator($pdo, $this->tempDir, 'cafe_manager_test');
        $migrator->up();
        $pdo->exec("INSERT INTO alpha (name) VALUES ('sample')");

        $executed = $migrator->fresh(true);
        $this->assertSame(['0001_create_alpha'], $executed);
        $count = (int) $pdo->query('SELECT COUNT(*) FROM alpha')->fetchColumn();
        $this->assertSame(0, $count);
    }
}
