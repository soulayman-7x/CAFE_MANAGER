<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\LoginAttemptRepository;
use App\Repositories\UserRepository;
use Core\Application;
use Core\Auth;
use Core\Database;

final class AuthService
{
    public function __construct(
        private readonly Database $db,
        private readonly UserRepository $users,
        private readonly LoginAttemptRepository $attempts,
        private readonly AuditService $audit,
        private readonly Auth $auth,
        private readonly Application $app,
    ) {
    }

    /**
     * @return array{ok: bool, error_key?: string, locked?: bool, user?: array<string, mixed>}
     */
    public function attemptLogin(string $username, string $password, string $ipAddress, string $userAgent): array
    {
        $security = $this->app->config('security');
        $maxAttempts = (int) ($security['auth']['max_login_attempts'] ?? 5);
        $lockoutMinutes = (int) ($security['auth']['lockout_minutes'] ?? 15);
        $algo = $security['auth']['password_algo'] ?? PASSWORD_BCRYPT;

        $username = trim($username);
        $recentFailures = $this->attempts->countRecentFailures($username, $ipAddress, $lockoutMinutes);
        if ($recentFailures >= $maxAttempts) {
            $this->audit->log(
                'auth.login_locked',
                'user',
                null,
                null,
                ['username' => $username],
                null,
                null,
                $ipAddress,
                $userAgent
            );

            return [
                'ok' => false,
                'locked' => true,
                'error_key' => 'auth.too_many_attempts',
            ];
        }

        $userRow = $this->users->findByUsername($username);
        $hash = $userRow !== null ? (string) $userRow['password_hash'] : ('$2y$10$' . str_repeat('A', 53));
        $passwordValid = password_verify($password, $hash);

        if ($userRow === null || !$passwordValid || empty($userRow['is_active'])) {
            $this->attempts->record($username, $ipAddress, false);
            $this->audit->log(
                'auth.login_failed',
                'user',
                $userRow !== null ? (int) $userRow['id'] : null,
                null,
                ['username' => $username, 'reason' => $userRow === null ? 'unknown_user' : (empty($userRow['is_active']) ? 'inactive' : 'bad_credentials')],
                $userRow !== null ? (int) $userRow['id'] : null,
                $userRow !== null ? (int) $userRow['branch_id'] : null,
                $ipAddress,
                $userAgent
            );

            return [
                'ok' => false,
                'locked' => false,
                'error_key' => 'auth.invalid_credentials',
            ];
        }

        $userId = (int) $userRow['id'];
        if (password_needs_rehash($hash, $algo)) {
            $this->users->updatePasswordHash($userId, password_hash($password, $algo));
        }

        $this->attempts->record($username, $ipAddress, true);
        $this->users->touchLastLogin($userId);

        $profile = $this->users->findAuthProfileById($userId);
        if ($profile === null) {
            return ['ok' => false, 'locked' => false, 'error_key' => 'auth.invalid_credentials'];
        }

        $this->auth->login($profile);
        $this->audit->log(
            'auth.login_success',
            'user',
            $userId,
            null,
            ['username' => $username],
            $userId,
            (int) $profile['branch_id'],
            $ipAddress,
            $userAgent
        );

        return [
            'ok' => true,
            'user' => $profile,
        ];
    }

    public function logout(string $ipAddress, string $userAgent): void
    {
        $user = $this->auth->user();
        if ($user !== null) {
            $this->audit->log(
                'auth.logout',
                'user',
                (int) $user['id'],
                null,
                ['username' => $user['username']],
                (int) $user['id'],
                (int) $user['branch_id'],
                $ipAddress,
                $userAgent
            );
        }

        $this->auth->logout();
    }

    public function changePassword(
        int $userId,
        string $currentPassword,
        string $newPassword,
        string $ipAddress,
        string $userAgent,
    ): bool {
        $userRow = $this->users->findById($userId);
        if ($userRow === null || !password_verify($currentPassword, (string) $userRow['password_hash'])) {
            return false;
        }

        $security = $this->app->config('security');
        $algo = $security['auth']['password_algo'] ?? PASSWORD_BCRYPT;
        $newHash = password_hash($newPassword, $algo);

        $this->db->transaction(function () use ($userId, $newHash, $userRow, $ipAddress, $userAgent): void {
            $this->users->updatePasswordHash($userId, $newHash, true);
            $this->audit->log(
                'auth.password_changed',
                'user',
                $userId,
                null,
                ['must_change_password' => false],
                $userId,
                (int) $userRow['branch_id'],
                $ipAddress,
                $userAgent
            );
        });

        $this->auth->clearCache();
        $profile = $this->users->findAuthProfileById($userId);
        if ($profile !== null) {
            $this->auth->login($profile);
        }

        return true;
    }

    public function installInitialOwner(
        string $username,
        string $fullName,
        string $plainPassword,
        string $locale = 'ar',
        bool $mustChangePassword = true,
    ): int {
        if ($this->users->hasAnyOwner()) {
            throw new \RuntimeException('An owner account already exists.');
        }

        $security = $this->app->config('security');
        $algo = $security['auth']['password_algo'] ?? PASSWORD_BCRYPT;
        $hash = password_hash($plainPassword, $algo);

        return $this->db->transaction(function () use ($username, $fullName, $hash, $locale, $mustChangePassword): int {
            $branch = $this->db->fetchOne("SELECT id FROM branches WHERE code = 'MAIN' LIMIT 1");
            if ($branch === null) {
                throw new \RuntimeException('Default MAIN branch not found. Run migrations and CoreSeeder first.');
            }

            $userId = $this->users->createUserWithRole(
                (int) $branch['id'],
                $username,
                $hash,
                $fullName,
                'owner',
                $locale,
                $mustChangePassword
            );

            $this->audit->log(
                'auth.owner_installed',
                'user',
                $userId,
                null,
                ['username' => $username, 'role' => 'owner'],
                $userId,
                (int) $branch['id'],
                '127.0.0.1',
                'CLI Installer'
            );

            return $userId;
        });
    }
}
