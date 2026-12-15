<?php

declare(strict_types=1);

namespace App\Repositories;

use Core\Database;

final class RoleRepository
{
    public function __construct(
        private readonly Database $db,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function allWithStats(): array
    {
        return $this->db->fetchAll(
            'SELECT r.id, r.name, r.description,
                    COUNT(DISTINCT rp.permission_id) AS permissions_count,
                    COUNT(DISTINCT ur.user_id) AS users_count
             FROM roles r
             LEFT JOIN role_permissions rp ON rp.role_id = r.id
             LEFT JOIN user_roles ur ON ur.role_id = r.id
             GROUP BY r.id, r.name, r.description
             ORDER BY r.id ASC'
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function allSimple(): array
    {
        return $this->db->fetchAll('SELECT id, name, description FROM roles ORDER BY id ASC');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, name, description FROM roles WHERE id = :id LIMIT 1',
            ['id' => $id]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByName(string $name): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, name, description FROM roles WHERE name = :name LIMIT 1',
            ['name' => $name]
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function allPermissions(): array
    {
        return $this->db->fetchAll(
            'SELECT id, permission_key, description FROM permissions ORDER BY permission_key ASC'
        );
    }

    /**
     * @return list<int>
     */
    public function rolePermissionIds(int $roleId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT permission_id FROM role_permissions WHERE role_id = :role_id',
            ['role_id' => $roleId]
        );

        return array_map(static fn (array $r): int => (int) $r['permission_id'], $rows);
    }

    /**
     * @return list<string>
     */
    public function rolePermissionKeys(int $roleId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT p.permission_key
             FROM permissions p
             INNER JOIN role_permissions rp ON rp.permission_id = p.id
             WHERE rp.role_id = :role_id
             ORDER BY p.permission_key ASC',
            ['role_id' => $roleId]
        );

        return array_map(static fn (array $r): string => (string) $r['permission_key'], $rows);
    }

    /**
     * @return array<int, array{limit_type: string, limit_value: string}>
     */
    public function roleLimitsByPermissionId(int $roleId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT permission_id, limit_type, limit_value
             FROM role_permission_limits
             WHERE role_id = :role_id',
            ['role_id' => $roleId]
        );

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['permission_id']] = [
                'limit_type' => (string) $row['limit_type'],
                'limit_value' => (string) $row['limit_value'],
            ];
        }

        return $map;
    }

    public function create(string $name, ?string $description): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO roles (name, description, created_at, updated_at) VALUES (:name, :description, :created_at, :updated_at)',
            [
                'name' => $name,
                'description' => $description,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param list<int> $permissionIds
     * @param array<int, array{limit_type: string, limit_value: string}> $limits
     */
    public function syncPermissionsAndLimits(int $roleId, array $permissionIds, array $limits): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute('DELETE FROM role_permissions WHERE role_id = :role_id', ['role_id' => $roleId]);
        $this->db->execute('DELETE FROM role_permission_limits WHERE role_id = :role_id', ['role_id' => $roleId]);

        foreach (array_unique($permissionIds) as $permId) {
            $this->db->execute(
                'INSERT INTO role_permissions (role_id, permission_id, created_at, updated_at)
                 VALUES (:role_id, :permission_id, :created_at, :updated_at)',
                [
                    'role_id' => $roleId,
                    'permission_id' => $permId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        foreach ($limits as $permId => $limit) {
            if (!in_array((int) $permId, $permissionIds, true)) {
                continue;
            }
            $this->db->execute(
                'INSERT INTO role_permission_limits (role_id, permission_id, limit_type, limit_value, created_at, updated_at)
                 VALUES (:role_id, :permission_id, :limit_type, :limit_value, :created_at, :updated_at)',
                [
                    'role_id' => $roleId,
                    'permission_id' => (int) $permId,
                    'limit_type' => $limit['limit_type'],
                    'limit_value' => $limit['limit_value'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    public function incrementUsersPermissionsVersionForRole(int $roleId): void
    {
        $this->db->execute(
            'UPDATE users u
             INNER JOIN user_roles ur ON ur.user_id = u.id
             SET u.permissions_version = u.permissions_version + 1,
                 u.updated_at = :updated_at
             WHERE ur.role_id = :role_id',
            [
                'role_id' => $roleId,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }
}
