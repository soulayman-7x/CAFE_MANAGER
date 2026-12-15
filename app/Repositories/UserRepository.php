<?php

declare(strict_types=1);

namespace App\Repositories;

use Core\Database;

final class UserRepository
{
    public function __construct(
        private readonly Database $db,
    ) {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByUsername(string $username): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, branch_id, employee_id, username, password_hash, full_name, preferred_locale,
                    is_active, must_change_password, permissions_version, last_login_at
             FROM users
             WHERE username = :username AND deleted_at IS NULL
             LIMIT 1',
            ['username' => $username]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $userId): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, branch_id, employee_id, username, password_hash, full_name, preferred_locale,
                    is_active, must_change_password, permissions_version, last_login_at
             FROM users
             WHERE id = :id AND deleted_at IS NULL
             LIMIT 1',
            ['id' => $userId]
        );
    }

    /**
     * Build complete RBAC profile (roles, permissions, overrides, limits) for Auth evaluation.
     *
     * @return array<string, mixed>|null
     */
    public function findAuthProfileById(int $userId): ?array
    {
        $user = $this->findById($userId);
        if ($user === null) {
            return null;
        }

        $roles = $this->db->fetchAll(
            'SELECT r.id, r.name
             FROM roles r
             INNER JOIN user_roles ur ON ur.role_id = r.id
             WHERE ur.user_id = :user_id',
            ['user_id' => $userId]
        );

        $roleNames = array_map(static fn (array $r): string => (string) $r['name'], $roles);
        $isOwner = in_array('owner', $roleNames, true);

        $rolePermsRows = $this->db->fetchAll(
            'SELECT DISTINCT p.permission_key
             FROM permissions p
             INNER JOIN role_permissions rp ON rp.permission_id = p.id
             INNER JOIN user_roles ur ON ur.role_id = rp.role_id
             WHERE ur.user_id = :user_id',
            ['user_id' => $userId]
        );
        $permissions = array_map(static fn (array $r): string => (string) $r['permission_key'], $rolePermsRows);

        $overrideRows = $this->db->fetchAll(
            'SELECT p.permission_key, up.effect
             FROM user_permissions up
             INNER JOIN permissions p ON p.id = up.permission_id
             WHERE up.user_id = :user_id',
            ['user_id' => $userId]
        );
        $overrides = [];
        foreach ($overrideRows as $row) {
            $overrides[(string) $row['permission_key']] = (string) $row['effect'];
        }

        $roleLimitRows = $this->db->fetchAll(
            'SELECT p.permission_key, rpl.limit_type, rpl.limit_value
             FROM role_permission_limits rpl
             INNER JOIN permissions p ON p.id = rpl.permission_id
             INNER JOIN user_roles ur ON ur.role_id = rpl.role_id
             WHERE ur.user_id = :user_id',
            ['user_id' => $userId]
        );
        $roleLimits = [];
        foreach ($roleLimitRows as $row) {
            $roleLimits[(string) $row['permission_key']][(string) $row['limit_type']] = (string) $row['limit_value'];
        }

        $userLimitRows = $this->db->fetchAll(
            'SELECT p.permission_key, upl.limit_type, upl.limit_value
             FROM user_permission_limits upl
             INNER JOIN permissions p ON p.id = upl.permission_id
             WHERE upl.user_id = :user_id',
            ['user_id' => $userId]
        );
        $userLimits = [];
        foreach ($userLimitRows as $row) {
            $userLimits[(string) $row['permission_key']][(string) $row['limit_type']] = (string) $row['limit_value'];
        }

        unset($user['password_hash']);
        $user['locale'] = (string) ($user['preferred_locale'] ?? 'ar');
        $user['roles'] = $roleNames;
        $user['is_owner'] = $isOwner;
        $user['permissions'] = $permissions;
        $user['permission_overrides'] = $overrides;
        $user['role_limits'] = $roleLimits;
        $user['user_limits'] = $userLimits;
        $user['is_active'] = (bool) $user['is_active'];
        $user['must_change_password'] = (bool) $user['must_change_password'];

        return $user;
    }

    public function updatePasswordHash(int $userId, string $passwordHash, bool $clearMustChange = false): void
    {
        $now = gmdate('Y-m-d H:i:s');
        if ($clearMustChange) {
            $this->db->execute(
                'UPDATE users SET password_hash = :hash, must_change_password = 0, updated_at = :now WHERE id = :id',
                ['hash' => $passwordHash, 'now' => $now, 'id' => $userId]
            );
            return;
        }

        $this->db->execute(
            'UPDATE users SET password_hash = :hash, updated_at = :now WHERE id = :id',
            ['hash' => $passwordHash, 'now' => $now, 'id' => $userId]
        );
    }

    public function touchLastLogin(int $userId): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'UPDATE users SET last_login_at = :last_login_at, updated_at = :updated_at WHERE id = :id',
            ['last_login_at' => $now, 'updated_at' => $now, 'id' => $userId]
        );
    }

    public function updatePreferredLocale(int $userId, string $locale): void
    {
        $this->db->execute(
            'UPDATE users SET preferred_locale = :locale, updated_at = :now WHERE id = :id',
            ['locale' => $locale, 'now' => gmdate('Y-m-d H:i:s'), 'id' => $userId]
        );
    }

    public function hasAnyOwner(): bool
    {
        $row = $this->db->fetchOne(
            "SELECT u.id
             FROM users u
             INNER JOIN user_roles ur ON ur.user_id = u.id
             INNER JOIN roles r ON r.id = ur.role_id
             WHERE r.name = 'owner' AND u.deleted_at IS NULL
             LIMIT 1"
        );

        return $row !== null;
    }

    public function createUserWithRole(
        int $branchId,
        string $username,
        string $passwordHash,
        string $fullName,
        string $roleName,
        string $locale = 'ar',
        bool $mustChangePassword = false,
    ): int {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO users (branch_id, username, password_hash, full_name, preferred_locale, is_active, must_change_password, created_at, updated_at)
             VALUES (:branch_id, :username, :password_hash, :full_name, :locale, 1, :must_change, :created_at, :updated_at)',
            [
                'branch_id' => $branchId,
                'username' => $username,
                'password_hash' => $passwordHash,
                'full_name' => $fullName,
                'locale' => $locale,
                'must_change' => $mustChangePassword ? 1 : 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $userId = (int) $this->db->lastInsertId();
        $role = $this->db->fetchOne('SELECT id FROM roles WHERE name = :name LIMIT 1', ['name' => $roleName]);
        if ($role === null) {
            throw new \RuntimeException("Role '{$roleName}' does not exist.");
        }

        $this->db->execute(
            'INSERT INTO user_roles (user_id, role_id, created_at, updated_at) VALUES (:user_id, :role_id, :created_at, :updated_at)',
            [
                'user_id' => $userId,
                'role_id' => (int) $role['id'],
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return $userId;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function allWithDetails(): array
    {
        return $this->db->fetchAll(
            'SELECT u.id, u.branch_id, b.name AS branch_name, u.employee_id, u.username, u.full_name,
                    u.preferred_locale, u.is_active, u.must_change_password, u.last_login_at,
                    GROUP_CONCAT(r.name ORDER BY r.name SEPARATOR ", ") AS role_names
             FROM users u
             INNER JOIN branches b ON b.id = u.branch_id
             LEFT JOIN user_roles ur ON ur.user_id = u.id
             LEFT JOIN roles r ON r.id = ur.role_id
             WHERE u.deleted_at IS NULL
             GROUP BY u.id, u.branch_id, b.name, u.employee_id, u.username, u.full_name,
                      u.preferred_locale, u.is_active, u.must_change_password, u.last_login_at
             ORDER BY u.id ASC'
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findManagementDetail(int $userId): ?array
    {
        $row = $this->db->fetchOne(
            'SELECT id, branch_id, employee_id, username, full_name, preferred_locale,
                    is_active, must_change_password, permissions_version, last_login_at
             FROM users
             WHERE id = :id AND deleted_at IS NULL
             LIMIT 1',
            ['id' => $userId]
        );

        if ($row === null) {
            return null;
        }

        $roleRows = $this->db->fetchAll('SELECT role_id FROM user_roles WHERE user_id = :user_id', ['user_id' => $userId]);
        $row['role_ids'] = array_map(static fn (array $r): int => (int) $r['role_id'], $roleRows);

        $overrideRows = $this->db->fetchAll(
            'SELECT permission_id, effect FROM user_permissions WHERE user_id = :user_id',
            ['user_id' => $userId]
        );
        $overrides = [];
        foreach ($overrideRows as $o) {
            $overrides[(int) $o['permission_id']] = (string) $o['effect'];
        }
        $row['overrides'] = $overrides;

        $limitRows = $this->db->fetchAll(
            'SELECT permission_id, limit_type, limit_value FROM user_permission_limits WHERE user_id = :user_id',
            ['user_id' => $userId]
        );
        $limits = [];
        foreach ($limitRows as $l) {
            $limits[(int) $l['permission_id']] = [
                'limit_type' => (string) $l['limit_type'],
                'limit_value' => (string) $l['limit_value'],
            ];
        }
        $row['limits'] = $limits;

        return $row;
    }

    /**
     * @param array{branch_id: int, employee_id: ?int, full_name: string, preferred_locale: string, is_active: bool} $data
     */
    public function updateProfileAndStatus(int $userId, array $data): void
    {
        $this->db->execute(
            'UPDATE users
             SET branch_id = :branch_id,
                 employee_id = :employee_id,
                 full_name = :full_name,
                 preferred_locale = :preferred_locale,
                 is_active = :is_active,
                 updated_at = :updated_at
             WHERE id = :id',
            [
                'id' => $userId,
                'branch_id' => $data['branch_id'],
                'employee_id' => $data['employee_id'],
                'full_name' => $data['full_name'],
                'preferred_locale' => $data['preferred_locale'],
                'is_active' => $data['is_active'] ? 1 : 0,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    /**
     * @param list<int> $roleIds
     */
    public function syncRoles(int $userId, array $roleIds): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute('DELETE FROM user_roles WHERE user_id = :user_id', ['user_id' => $userId]);
        foreach (array_unique($roleIds) as $roleId) {
            $this->db->execute(
                'INSERT INTO user_roles (user_id, role_id, created_at, updated_at)
                 VALUES (:user_id, :role_id, :created_at, :updated_at)',
                [
                    'user_id' => $userId,
                    'role_id' => (int) $roleId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    /**
     * @param array<int, string> $overrides permission_id => 'allow'|'deny'
     * @param array<int, array{limit_type: string, limit_value: string}> $limits
     */
    public function syncOverridesAndLimits(int $userId, array $overrides, array $limits): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute('DELETE FROM user_permissions WHERE user_id = :user_id', ['user_id' => $userId]);
        $this->db->execute('DELETE FROM user_permission_limits WHERE user_id = :user_id', ['user_id' => $userId]);

        foreach ($overrides as $permId => $effect) {
            if (!in_array($effect, ['allow', 'deny'], true)) {
                continue;
            }
            $this->db->execute(
                'INSERT INTO user_permissions (user_id, permission_id, effect, created_at, updated_at)
                 VALUES (:user_id, :permission_id, :effect, :created_at, :updated_at)',
                [
                    'user_id' => $userId,
                    'permission_id' => (int) $permId,
                    'effect' => $effect,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        foreach ($limits as $permId => $limit) {
            $this->db->execute(
                'INSERT INTO user_permission_limits (user_id, permission_id, limit_type, limit_value, created_at, updated_at)
                 VALUES (:user_id, :permission_id, :limit_type, :limit_value, :created_at, :updated_at)',
                [
                    'user_id' => $userId,
                    'permission_id' => (int) $permId,
                    'limit_type' => $limit['limit_type'],
                    'limit_value' => $limit['limit_value'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    public function incrementPermissionsVersion(int $userId): void
    {
        $this->db->execute(
            'UPDATE users SET permissions_version = permissions_version + 1, updated_at = :updated_at WHERE id = :id',
            ['id' => $userId, 'updated_at' => gmdate('Y-m-d H:i:s')]
        );
    }

    public function setMustChangePasswordHash(int $userId, string $hash): void
    {
        $this->db->execute(
            'UPDATE users
             SET password_hash = :hash, must_change_password = 1, permissions_version = permissions_version + 1, updated_at = :updated_at
             WHERE id = :id',
            ['id' => $userId, 'hash' => $hash, 'updated_at' => gmdate('Y-m-d H:i:s')]
        );
    }

    public function countActiveOwners(): int
    {
        $row = $this->db->fetchOne(
            "SELECT COUNT(DISTINCT u.id) AS cnt
             FROM users u
             INNER JOIN user_roles ur ON ur.user_id = u.id
             INNER JOIN roles r ON r.id = ur.role_id
             WHERE r.name = 'owner' AND u.is_active = 1 AND u.deleted_at IS NULL"
        );

        return $row !== null ? (int) $row['cnt'] : 0;
    }

    public function setEmployeeLink(int $userId, ?int $employeeId): void
    {
        $this->db->execute(
            'UPDATE users SET employee_id = :employee_id, updated_at = :updated_at WHERE id = :id',
            ['id' => $userId, 'employee_id' => $employeeId, 'updated_at' => gmdate('Y-m-d H:i:s')]
        );
    }
}
