<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\RoleRepository;
use Core\Auth;
use Core\Database;
use Core\Exceptions\ValidationException;

final class RoleService
{
    public function __construct(
        private readonly Database $db,
        private readonly RoleRepository $roles,
        private readonly AuditService $audit,
        private readonly Auth $auth,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listRoles(): array
    {
        $this->auth->authorize('roles.manage');
        return $this->roles->allWithStats();
    }

    /**
     * @return array{role: array<string, mixed>, permissions: list<array<string, mixed>>, assignedIds: list<int>, limits: array<int, array{limit_type: string, limit_value: string}>}
     */
    public function getRoleMatrix(int $roleId): array
    {
        $this->auth->authorize('permissions.manage');

        $role = $this->roles->findById($roleId);
        if ($role === null) {
            throw new ValidationException(['role' => [__('common.not_found')]]);
        }

        return [
            'role' => $role,
            'permissions' => $this->roles->allPermissions(),
            'assignedIds' => $this->roles->rolePermissionIds($roleId),
            'limits' => $this->roles->roleLimitsByPermissionId($roleId),
        ];
    }

    public function createRole(string $name, ?string $description, string $ipAddress, string $userAgent): int
    {
        $this->auth->authorize('roles.manage');

        $normalized = strtolower(trim($name));
        if ($this->roles->findByName($normalized) !== null) {
            throw new ValidationException(['name' => [__('admin.role_name_taken')]]);
        }

        $desc = $description !== null && trim($description) !== '' ? trim($description) : null;

        return $this->db->transaction(function () use ($normalized, $desc, $ipAddress, $userAgent): int {
            $id = $this->roles->create($normalized, $desc);
            $this->audit->log(
                'roles.created',
                'role',
                $id,
                null,
                ['name' => $normalized, 'description' => $desc],
                null,
                null,
                $ipAddress,
                $userAgent
            );
            return $id;
        });
    }

    /**
     * @param list<int> $permissionIds
     * @param array<int, string> $discountMaxPercentByPermId
     */
    public function updateRolePermissions(
        int $roleId,
        array $permissionIds,
        array $discountMaxPercentByPermId,
        string $ipAddress,
        string $userAgent,
    ): void {
        $this->auth->authorize('permissions.manage');

        $role = $this->roles->findById($roleId);
        if ($role === null) {
            throw new ValidationException(['role' => [__('common.not_found')]]);
        }

        $allPermissions = $this->roles->allPermissions();
        $validPermIds = [];
        $permKeyById = [];
        foreach ($allPermissions as $p) {
            $validPermIds[] = (int) $p['id'];
            $permKeyById[(int) $p['id']] = (string) $p['permission_key'];
        }

        $cleanIds = [];
        foreach ($permissionIds as $pid) {
            $intId = (int) $pid;
            if (in_array($intId, $validPermIds, true)) {
                $cleanIds[] = $intId;
            }
        }
        $cleanIds = array_values(array_unique($cleanIds));

        $limits = [];
        foreach ($discountMaxPercentByPermId as $pid => $val) {
            $trimmed = trim((string) $val);
            if ($trimmed === '' || !is_numeric($trimmed)) {
                continue;
            }
            $permIdInt = (int) $pid;
            if (!in_array($permIdInt, $cleanIds, true)) {
                continue;
            }
            if ((float) $trimmed < 0 || (float) $trimmed > 100) {
                throw new ValidationException(['limits' => [__('admin.invalid_limit_value')]]);
            }
            $limits[$permIdInt] = [
                'limit_type' => 'max_percent',
                'limit_value' => number_format((float) $trimmed, 2, '.', ''),
            ];
        }

        $oldKeys = $this->roles->rolePermissionKeys($roleId);
        $oldLimits = $this->roles->roleLimitsByPermissionId($roleId);
        $newKeys = array_values(array_map(static fn (int $id): string => $permKeyById[$id], $cleanIds));
        sort($newKeys);

        $this->db->transaction(function () use ($roleId, $role, $cleanIds, $limits, $oldKeys, $oldLimits, $newKeys, $ipAddress, $userAgent): void {
            $this->roles->syncPermissionsAndLimits($roleId, $cleanIds, $limits);
            $this->roles->incrementUsersPermissionsVersionForRole($roleId);
            $this->audit->log(
                'roles.permissions_updated',
                'role',
                $roleId,
                ['role' => $role['name'], 'permissions' => $oldKeys, 'limits' => $oldLimits],
                ['role' => $role['name'], 'permissions' => $newKeys, 'limits' => $limits],
                null,
                null,
                $ipAddress,
                $userAgent
            );
        });

        $this->auth->clearCache();
    }
}
