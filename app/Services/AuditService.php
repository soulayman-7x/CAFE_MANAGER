<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\AuditLogRepository;
use Core\Auth;

final class AuditService
{
    public function __construct(
        private readonly AuditLogRepository $auditLogs,
        private readonly Auth $auth,
    ) {
    }

    /**
     * @param array<string, mixed>|null $oldValues
     * @param array<string, mixed>|null $newValues
     */
    public function log(
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null,
        ?int $branchId = null,
        string $ipAddress = '127.0.0.1',
        string $userAgent = '',
    ): void {
        $effectiveUserId = $userId ?? $this->auth->id();
        $effectiveBranchId = $branchId ?? $this->auth->branchId();

        $oldJson = $oldValues !== null ? $this->encodeSafe($oldValues) : null;
        $newJson = $newValues !== null ? $this->encodeSafe($newValues) : null;

        $this->auditLogs->append(
            $effectiveBranchId,
            $effectiveUserId,
            $action,
            $entityType,
            $entityId,
            $oldJson,
            $newJson,
            $ipAddress,
            $userAgent
        );
    }

    /**
     * @param array<string, mixed> $values
     */
    private function encodeSafe(array $values): string
    {
        $sanitized = $values;
        foreach (['password', 'password_hash', 'pin', 'token', '_csrf_token'] as $sensitive) {
            if (array_key_exists($sensitive, $sanitized)) {
                $sanitized[$sensitive] = '[REDACTED]';
            }
        }

        $encoded = json_encode($sanitized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $encoded === false ? '{}' : $encoded;
    }
}
