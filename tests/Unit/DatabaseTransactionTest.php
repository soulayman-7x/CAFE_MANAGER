<?php

declare(strict_types=1);

namespace Tests\Unit;

use Core\Database;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DatabaseTransactionTest extends TestCase
{
    private function memoryDatabase(): Database
    {
        $pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('CREATE TABLE items (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL)');

        $db = new Database([
            'host' => '127.0.0.1',
            'port' => 3306,
            'database' => 'memory',
            'username' => '',
            'password' => '',
        ]);
        $db->setPdo($pdo);

        return $db;
    }

    public function testTransactionCommitsAndRollsBackOnException(): void
    {
        $db = $this->memoryDatabase();

        $insertedId = $db->transaction(static function (Database $conn): string {
            $conn->execute('INSERT INTO items (name) VALUES (:name)', ['name' => 'Espresso']);
            return $conn->lastInsertId();
        });

        $this->assertSame('1', $insertedId);
        $this->assertCount(1, $db->fetchAll('SELECT id, name FROM items'));

        try {
            $db->transaction(static function (Database $conn): void {
                $conn->execute('INSERT INTO items (name) VALUES (:name)', ['name' => 'Latte']);
                throw new RuntimeException('Simulated failure');
            });
            $this->fail('Expected RuntimeException');
        } catch (RuntimeException) {
            // Expected rollback
        }

        $rows = $db->fetchAll('SELECT id, name FROM items');
        $this->assertCount(1, $rows);
        $this->assertSame('Espresso', $rows[0]['name']);
    }

    public function testTransactionRetriesOnDeadlockSqlState40001(): void
    {
        $db = $this->memoryDatabase();
        $attempts = 0;

        $result = $db->transaction(static function (Database $conn) use (&$attempts): string {
            $attempts++;
            $conn->execute('INSERT INTO items (name) VALUES (:name)', ['name' => 'Attempt ' . $attempts]);
            if ($attempts < 2) {
                $ex = new PDOException('Deadlock found', 0);
                $ex->errorInfo = ['40001', 1213, 'Deadlock found when trying to get lock'];
                $ref = new \ReflectionProperty(PDOException::class, 'code');
                $ref->setValue($ex, '40001');
                throw $ex;
            }
            return 'ok';
        }, 3);

        $this->assertSame('ok', $result);
        $this->assertSame(2, $attempts);
        $rows = $db->fetchAll('SELECT id, name FROM items');
        $this->assertCount(1, $rows);
        $this->assertSame('Attempt 2', $rows[0]['name']);
    }
}
