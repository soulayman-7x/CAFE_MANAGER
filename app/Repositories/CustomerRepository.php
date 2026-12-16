<?php

declare(strict_types=1);

namespace App\Repositories;

use Core\Database;

final class CustomerRepository
{
    public function __construct(
        private readonly Database $db,
    ) {
    }

    public static function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }
        $clean = preg_replace('/[\s\-\(\)\.]+/', '', trim($phone));
        return ($clean === null || $clean === '') ? null : $clean;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByPhone(string $normalizedPhone): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, branch_id, name, phone, email, loyalty_points, total_spent
             FROM customers
             WHERE phone = :phone AND deleted_at IS NULL
             LIMIT 1',
            ['phone' => $normalizedPhone]
        );
    }

    public function findOrCreate(int $branchId, string $name, ?string $rawPhone): int
    {
        $phone = self::normalizePhone($rawPhone);
        if ($phone !== null) {
            $existing = $this->findByPhone($phone);
            if ($existing !== null) {
                return (int) $existing['id'];
            }
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO customers (branch_id, name, phone, loyalty_points, total_spent, created_at, updated_at)
             VALUES (:branch_id, :name, :phone, 0, 0.00, :created_at, :updated_at)',
            [
                'branch_id' => $branchId,
                'name' => trim($name),
                'phone' => $phone,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }
}
