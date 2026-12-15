<?php

declare(strict_types=1);

namespace App\Repositories;

use Core\Database;

final class SettingRepository
{
    public function __construct(
        private readonly Database $db,
    ) {
    }

    /**
     * @return array<string, array{setting_value: string, type: string}>
     */
    public function allGlobal(): array
    {
        $rows = $this->db->fetchAll(
            "SELECT setting_key, setting_value, type
             FROM settings
             WHERE scope_key = 'global'
             ORDER BY setting_key ASC"
        );

        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['setting_key']] = [
                'setting_value' => (string) ($row['setting_value'] ?? ''),
                'type' => (string) ($row['type'] ?? 'string'),
            ];
        }

        return $map;
    }

    public function getValue(string $key, string $default = ''): string
    {
        $row = $this->db->fetchOne(
            "SELECT setting_value FROM settings WHERE scope_key = 'global' AND setting_key = :key LIMIT 1",
            ['key' => $key]
        );

        return $row !== null ? (string) ($row['setting_value'] ?? $default) : $default;
    }

    public function upsertGlobal(string $key, string $value, string $type): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            "INSERT INTO settings (branch_id, scope_key, setting_key, setting_value, type, created_at, updated_at)
             VALUES (NULL, 'global', :key, :val, :type, :created_at, :updated_at)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), type = VALUES(type), updated_at = VALUES(updated_at)",
            [
                'key' => $key,
                'val' => $value,
                'type' => $type,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
    }
}
