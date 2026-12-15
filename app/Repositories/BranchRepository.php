<?php

declare(strict_types=1);

namespace App\Repositories;

use Core\Database;

final class BranchRepository
{
    public function __construct(
        private readonly Database $db,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        return $this->db->fetchAll(
            'SELECT id, code, name, address, phone, is_active, created_at, updated_at
             FROM branches
             ORDER BY id ASC'
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function allActive(): array
    {
        return $this->db->fetchAll(
            'SELECT id, code, name
             FROM branches
             WHERE is_active = 1
             ORDER BY id ASC'
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, code, name, address, phone, is_active, created_at, updated_at
             FROM branches
             WHERE id = :id
             LIMIT 1',
            ['id' => $id]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByCode(string $code): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, code, name, address, phone, is_active
             FROM branches
             WHERE code = :code
             LIMIT 1',
            ['code' => $code]
        );
    }

    public function countActive(): int
    {
        $row = $this->db->fetchOne('SELECT COUNT(*) AS cnt FROM branches WHERE is_active = 1');
        return $row !== null ? (int) $row['cnt'] : 0;
    }

    /**
     * @param array{code: string, name: string, address: ?string, phone: ?string} $data
     */
    public function create(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO branches (code, name, address, phone, is_active, created_at, updated_at)
             VALUES (:code, :name, :address, :phone, 1, :created_at, :updated_at)',
            [
                'code' => $data['code'],
                'name' => $data['name'],
                'address' => $data['address'],
                'phone' => $data['phone'],
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array{code: string, name: string, address: ?string, phone: ?string} $data
     */
    public function update(int $id, array $data): void
    {
        $this->db->execute(
            'UPDATE branches
             SET code = :code, name = :name, address = :address, phone = :phone, updated_at = :updated_at
             WHERE id = :id',
            [
                'id' => $id,
                'code' => $data['code'],
                'name' => $data['name'],
                'address' => $data['address'],
                'phone' => $data['phone'],
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    public function setActive(int $id, bool $active): void
    {
        $this->db->execute(
            'UPDATE branches SET is_active = :active, updated_at = :updated_at WHERE id = :id',
            [
                'id' => $id,
                'active' => $active ? 1 : 0,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }
}
