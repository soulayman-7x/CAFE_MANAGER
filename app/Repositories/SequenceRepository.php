<?php

declare(strict_types=1);

namespace App\Repositories;

use Core\Application;
use Core\Database;
use DateTimeImmutable;
use DateTimeZone;

final class SequenceRepository
{
    public function __construct(
        private readonly Database $db,
        private readonly Application $app,
    ) {
    }

    /**
     * Generate a concurrency-safe sequential number inside an active DB transaction using row locking.
     */
    public function nextFormatted(int $branchId, string $branchCode, string $seqKey, string $prefix = ''): string
    {
        $tzName = (string) ($this->app->config('app')['timezone'] ?? 'Africa/Casablanca');
        $localNow = new DateTimeImmutable('now', new DateTimeZone($tzName));
        $seqDate = $localNow->format('Y-m-d');
        $dateCompact = $localNow->format('Ymd');
        $nowUtc = gmdate('Y-m-d H:i:s');

        $this->db->execute(
            'INSERT IGNORE INTO sequences (branch_id, seq_key, seq_date, last_value, created_at, updated_at)
             VALUES (:branch_id, :seq_key, :seq_date, 0, :created_at, :updated_at)',
            [
                'branch_id' => $branchId,
                'seq_key' => $seqKey,
                'seq_date' => $seqDate,
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ]
        );

        $row = $this->db->fetchOne(
            'SELECT id, last_value
             FROM sequences
             WHERE branch_id = :branch_id AND seq_key = :seq_key AND seq_date = :seq_date
             LIMIT 1 FOR UPDATE',
            [
                'branch_id' => $branchId,
                'seq_key' => $seqKey,
                'seq_date' => $seqDate,
            ]
        );

        $next = ($row !== null ? (int) $row['last_value'] : 0) + 1;
        if ($row !== null) {
            $this->db->execute(
                'UPDATE sequences SET last_value = :val, updated_at = :updated_at WHERE id = :id',
                ['id' => (int) $row['id'], 'val' => $next, 'updated_at' => $nowUtc]
            );
        }

        $code = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $branchCode) ?: 'BR');
        $numberPart = sprintf('%s-%s-%04d', $dateCompact, $code, $next);

        return $prefix !== '' ? $prefix . '-' . $numberPart : $numberPart;
    }
}
