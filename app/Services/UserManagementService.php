<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\BranchRepository;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;
use Core\Application;
use Core\Auth;
use Core\Database;
use Core\Exceptions\ValidationException;

final class UserManagementService
{
    public function __construct(
        private readonly Database $db,
        private readonly UserRepository $users,
        private readonly RoleRepository $roles,
        private readonly BranchRepository $branches,
        private readonly AuditService $audit,
        private readonly Auth $auth,
        private readonly Application $app,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listUsers(): array
    {
        $this->auth->authorize('users.manage');
        return $this->users->allWithDetails();
    }

    /**
     * @return array{branches: list<array<string, mixed>>, roles: list<array<string, mixed>>}
     */
    public function formContext(): array
    {
        $this->auth->authorize('users.manage');
        return [
            'branches' => $this->branches->allActive(),
            'roles' => $this->roles->allSimple(),
        ];
    }

    /**
     * @return array{user: array<string, mixed>, branches: list<array<string, mixed>>, roles: list<array<string, mixed>>}
     */
    public function getUserForEdit(int $userId): array
    {
        $this->auth->authorize('users.manage');
        $user = $this->users->findManagementDetail($userId);
        if ($user === null) {
            throw new ValidationException(['user' => [__('common.not_found')]]);
        }

        return [
            'user' => $user,
            'branches' => $this->branches->allActive(),
            'roles' => $this->roles->allSimple(),
        ];
    }

    /**
     * @return array{user: array<string, mixed>, permissions: list<array<string, mixed>>}
     */
    public function getUserPermissionsContext(int $userId): array
    {
        $this->auth->authorize('permissions.manage');
        $user = $this->users->findManagementDetail($userId);
        if ($user === null) {
            throw new ValidationException(['user' => [__('common.not_found')]]);
        }

        return [
            'user' => $user,
            'permissions' => $this->roles->allPermissions(),
        ];
    }

    /**
     * @param array{branch_id: int|string, username: string, full_name: string, password: string, role_id: int|string, preferred_locale?: string} $input
     */
    public function createUser(array $input, string $ipAddress, string $userAgent): int
    {
        $this->auth->authorize('users.manage');

        $username = trim((string) $input['username']);
        if ($this->users->findByUsername($username) !== null) {
            throw new ValidationException(['username' => [__('admin.username_taken')]]);
        }

        $branchId = (int) $input['branch_id'];
        if ($this->branches->findById($branchId) === null) {
            throw new ValidationException(['branch_id' => [__('common.not_found')]]);
        }

        $role = $this->roles->findById((int) $input['role_id']);
        if ($role === null) {
            throw new ValidationException(['role_id' => [__('common.not_found')]]);
        }

        $algo = $this->app->config('security')['auth']['password_algo'] ?? PASSWORD_BCRYPT;
        $hash = password_hash((string) $input['password'], $algo);
        $locale = in_array((string) ($input['preferred_locale'] ?? 'ar'), ['ar', 'fr'], true)
            ? (string) $input['preferred_locale']
            : 'ar';

        return $this->db->transaction(function () use ($branchId, $username, $hash, $input, $role, $locale, $ipAddress, $userAgent): int {
            $userId = $this->users->createUserWithRole(
                $branchId,
                $username,
                $hash,
                trim((string) $input['full_name']),
                (string) $role['name'],
                $locale,
                true
            );

            $this->audit->log(
                'users.created',
                'user',
                $userId,
                null,
                [
                    'username' => $username,
                    'full_name' => trim((string) $input['full_name']),
                    'branch_id' => $branchId,
                    'role' => $role['name'],
                ],
                null,
                null,
                $ipAddress,
                $userAgent
            );

            return $userId;
        });
    }

    /**
     * @param array{branch_id: int|string, full_name: string, role_id: int|string, preferred_locale: string, is_active?: mixed} $input
     */
    public function updateUser(int $userId, array $input, string $ipAddress, string $userAgent): void
    {
        $this->auth->authorize('users.manage');

        $existing = $this->users->findManagementDetail($userId);
        if ($existing === null) {
            throw new ValidationException(['user' => [__('common.not_found')]]);
        }

        $branchId = (int) $input['branch_id'];
        if ($this->branches->findById($branchId) === null) {
            throw new ValidationException(['branch_id' => [__('common.not_found')]]);
        }

        $roleId = (int) $input['role_id'];
        $role = $this->roles->findById($roleId);
        if ($role === null) {
            throw new ValidationException(['role_id' => [__('common.not_found')]]);
        }

        $isActive = in_array($input['is_active'] ?? '0', [true, 1, '1', 'true', 'on'], true);
        $ownerRole = $this->roles->findByName('owner');
        $wasOwner = $ownerRole !== null && in_array((int) $ownerRole['id'], $existing['role_ids'], true);
        $remainsOwner = $ownerRole !== null && $roleId === (int) $ownerRole['id'] && $isActive;

        if ($wasOwner && !$remainsOwner && $this->users->countActiveOwners() <= 1) {
            throw new ValidationException(['is_active' => [__('admin.cannot_disable_last_owner')]]);
        }

        $locale = in_array((string) $input['preferred_locale'], ['ar', 'fr'], true)
            ? (string) $input['preferred_locale']
            : 'ar';

        $rolesChanged = $existing['role_ids'] !== [$roleId];
        $statusChanged = (bool) $existing['is_active'] !== $isActive;

        $this->db->transaction(function () use ($userId, $existing, $branchId, $input, $locale, $isActive, $roleId, $role, $rolesChanged, $statusChanged, $ipAddress, $userAgent): void {
            $this->users->updateProfileAndStatus($userId, [
                'branch_id' => $branchId,
                'employee_id' => $existing['employee_id'] !== null ? (int) $existing['employee_id'] : null,
                'full_name' => trim((string) $input['full_name']),
                'preferred_locale' => $locale,
                'is_active' => $isActive,
            ]);

            if ($rolesChanged) {
                $this->users->syncRoles($userId, [$roleId]);
            }

            if ($rolesChanged || $statusChanged) {
                $this->users->incrementPermissionsVersion($userId);
            }

            $this->audit->log(
                'users.updated',
                'user',
                $userId,
                [
                    'branch_id' => (int) $existing['branch_id'],
                    'full_name' => $existing['full_name'],
                    'is_active' => (bool) $existing['is_active'],
                    'role_ids' => $existing['role_ids'],
                ],
                [
                    'branch_id' => $branchId,
                    'full_name' => trim((string) $input['full_name']),
                    'is_active' => $isActive,
                    'role' => $role['name'],
                ],
                null,
                null,
                $ipAddress,
                $userAgent
            );
        });

        if ($userId === $this->auth->id()) {
            $this->auth->clearCache();
        }
    }

    public function resetPassword(int $userId, string $newPassword, string $ipAddress, string $userAgent): void
    {
        $this->auth->authorize('users.manage');

        $existing = $this->users->findById($userId);
        if ($existing === null) {
            throw new ValidationException(['user' => [__('common.not_found')]]);
        }

        $algo = $this->app->config('security')['auth']['password_algo'] ?? PASSWORD_BCRYPT;
        $hash = password_hash($newPassword, $algo);

        $this->db->transaction(function () use ($userId, $hash, $existing, $ipAddress, $userAgent): void {
            $this->users->setMustChangePasswordHash($userId, $hash);
            $this->audit->log(
                'users.password_reset',
                'user',
                $userId,
                null,
                ['username' => $existing['username'], 'must_change_password' => true],
                null,
                null,
                $ipAddress,
                $userAgent
            );
        });
    }

    /**
     * @param array<int, string> $effects permission_id => 'inherit'|'allow'|'deny'
     * @param array<int, string> $maxPercents permission_id => decimal string
     */
    public function updateUserPermissions(
        int $userId,
        array $effects,
        array $maxPercents,
        string $ipAddress,
        string $userAgent,
    ): void {
        $this->auth->authorize('permissions.manage');

        $existing = $this->users->findManagementDetail($userId);
        if ($existing === null) {
            throw new ValidationException(['user' => [__('common.not_found')]]);
        }

        $allPermissions = $this->roles->allPermissions();
        $permKeyById = [];
        foreach ($allPermissions as $p) {
            $permKeyById[(int) $p['id']] = (string) $p['permission_key'];
        }

        $cleanOverrides = [];
        foreach ($effects as $permId => $effect) {
            $pid = (int) $permId;
            if (!isset($permKeyById[$pid])) {
                continue;
            }
            if (in_array($effect, ['allow', 'deny'], true)) {
                $cleanOverrides[$pid] = $effect;
            }
        }

        $cleanLimits = [];
        foreach ($maxPercents as $permId => $val) {
            $pid = (int) $permId;
            $trimmed = trim((string) $val);
            if (!isset($permKeyById[$pid]) || $trimmed === '' || !is_numeric($trimmed)) {
                continue;
            }
            if ((float) $trimmed < 0 || (float) $trimmed > 100) {
                throw new ValidationException(['limits' => [__('admin.invalid_limit_value')]]);
            }
            $cleanLimits[$pid] = [
                'limit_type' => 'max_percent',
                'limit_value' => number_format((float) $trimmed, 2, '.', ''),
            ];
        }

        $this->db->transaction(function () use ($userId, $existing, $cleanOverrides, $cleanLimits, $permKeyById, $ipAddress, $userAgent): void {
            $this->users->syncOverridesAndLimits($userId, $cleanOverrides, $cleanLimits);
            $this->users->incrementPermissionsVersion($userId);

            $oldReadable = [];
            foreach ($existing['overrides'] as $pid => $eff) {
                $oldReadable[$permKeyById[$pid] ?? (string) $pid] = $eff;
            }
            $newReadable = [];
            foreach ($cleanOverrides as $pid => $eff) {
                $newReadable[$permKeyById[$pid] ?? (string) $pid] = $eff;
            }

            $this->audit->log(
                'users.permissions_updated',
                'user',
                $userId,
                ['overrides' => $oldReadable, 'limits' => $existing['limits']],
                ['overrides' => $newReadable, 'limits' => $cleanLimits],
                null,
                null,
                $ipAddress,
                $userAgent
            );
        });

        if ($userId === $this->auth->id()) {
            $this->auth->clearCache();
        }
    }
}
