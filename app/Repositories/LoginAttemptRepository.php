<?php

declare(strict_types=1);

namespace App\Repositories;

use Core\Database;

final class LoginAttemptRepository
{
    public function __construct(
        private readonly Database $db,
    ) {
    }

    public function countRecentFailures(string $username, string $ipAddress, int $windowMinutes): int
    {
        $cutoff = gmdate('Y-m-d H:i:s', time() - ($windowMinutes * 60));

        $lastSuccess = $this->db->fetchOne(
            'SELECT MAX(attempted_at) AS last_ok
             FROM login_attempts
             WHERE username = :username AND ip_address = :ip AND is_success = 1 AND attempted_at >= :cutoff',
            ['username' => $username, 'ip' => $ipAddress, 'cutoff' => $cutoff]
        );

        $effectiveCutoff = ($lastSuccess !== null && !empty($lastSuccess['last_ok']))
            ? (string) $lastSuccess['last_ok']
            : $cutoff;

        $row = $this->db->fetchOne(
            'SELECT COUNT(*) AS cnt
             FROM login_attempts
             WHERE username = :username AND ip_address = :ip AND is_success = 0 AND attempted_at >= :cutoff',
            ['username' => $username, 'ip' => $ipAddress, 'cutoff' => $effectiveCutoff]
        );

        return $row !== null ? (int) $row['cnt'] : 0;
    }

    public function record(string $username, string $ipAddress, bool $success): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO login_attempts (username, ip_address, attempted_at, is_success, created_at, updated_at)
             VALUES (:username, :ip, :attempted_at, :is_success, :created_at, :updated_at)',
            [
                'username' => $username,
                'ip' => $ipAddress,
                'attempted_at' => $now,
                'is_success' => $success ? 1 : 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
    }
}
