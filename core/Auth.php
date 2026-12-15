<?php

declare(strict_types=1);

namespace Core;

use Core\Exceptions\AuthorizationException;

/**
 * Session-backed authentication and granular RBAC permission evaluator.
 */
final class Auth
{
    /** @var array<string, mixed>|null */
    private ?array $cachedUser = null;

    /** @var callable(int): ?array|null */
    private $userResolver = null;

    public function __construct(
        private readonly Session $session,
    ) {
    }

    /**
     * @param callable(int): ?array<string, mixed> $resolver
     */
    public function setUserResolver(callable $resolver): void
    {
        $this->userResolver = $resolver;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function id(): ?int
    {
        $user = $this->user();
        return $user !== null ? (int) $user['id'] : null;
    }

    public function branchId(): ?int
    {
        $user = $this->user();
        if ($user === null || !isset($user['branch_id'])) {
            return null;
        }
        return (int) $user['branch_id'];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function user(): ?array
    {
        if ($this->cachedUser !== null) {
            return $this->cachedUser;
        }

        $userId = $this->session->get('auth_user_id');
        if (!is_int($userId) && !is_numeric($userId)) {
            return null;
        }

        $id = (int) $userId;
        if ($id <= 0) {
            return null;
        }

        if ($this->userResolver !== null) {
            $resolved = ($this->userResolver)($id);
            if ($resolved === null || empty($resolved['is_active'])) {
                $this->session->remove('auth_user_id');
                return null;
            }
            $this->cachedUser = $resolved;
            return $this->cachedUser;
        }

        $sessionUser = $this->session->get('auth_user');
        if (is_array($sessionUser) && (int) ($sessionUser['id'] ?? 0) === $id) {
            $this->cachedUser = $sessionUser;
            return $this->cachedUser;
        }

        return null;
    }

    /**
     * Evaluate permission with user allow/deny overrides taking precedence over role permissions.
     */
    public function can(string $permission): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        $overrides = $user['permission_overrides'] ?? [];
        if (is_array($overrides) && array_key_exists($permission, $overrides)) {
            return $overrides[$permission] === 'allow' || $overrides[$permission] === true;
        }

        if (!empty($user['is_owner'])) {
            return true;
        }

        $rolePermissions = $user['permissions'] ?? [];
        if (is_array($rolePermissions)) {
            return in_array('*', $rolePermissions, true) || in_array($permission, $rolePermissions, true);
        }

        return false;
    }

    public function limit(string $permission, string $limitType): ?string
    {
        $user = $this->user();
        if ($user === null) {
            return null;
        }

        $userLimits = $user['user_limits'] ?? [];
        if (isset($userLimits[$permission][$limitType])) {
            return (string) $userLimits[$permission][$limitType];
        }

        $roleLimits = $user['role_limits'] ?? [];
        if (isset($roleLimits[$permission][$limitType])) {
            return (string) $roleLimits[$permission][$limitType];
        }

        return null;
    }

    public function authorize(string $permission): void
    {
        if (!$this->can($permission)) {
            throw new AuthorizationException('You are not authorized to perform this action.', $permission);
        }
    }

    /**
     * @param array<string, mixed> $user
     */
    public function login(array $user): void
    {
        $this->session->regenerate();
        $this->session->set('auth_user_id', (int) $user['id']);
        $this->session->set('auth_branch_id', (int) ($user['branch_id'] ?? 1));
        $this->session->set('auth_perm_version', (int) ($user['permissions_version'] ?? 1));
        $this->session->set('auth_user', $user);
        $this->session->rotateCsrfToken();

        if (!empty($user['locale']) && in_array($user['locale'], ['ar', 'fr'], true)) {
            $this->session->set('locale', $user['locale']);
        }

        $this->cachedUser = $user;
    }

    public function logout(): void
    {
        $locale = $this->session->get('locale');
        $this->cachedUser = null;
        $this->session->destroy();
        if (is_string($locale) && in_array($locale, ['ar', 'fr'], true)) {
            $this->session->set('locale', $locale);
        }
    }

    public function clearCache(): void
    {
        $this->cachedUser = null;
    }
}
