<?php

declare(strict_types=1);

namespace App\Repositories;

use Core\Database;

final class AuditLogRepository
{
    public function __construct(
        private readonly Database $db,
    ) {
    }

    public function append(
        ?int $branchId,
        ?int $userId,
        string $action,
        string $entityType,
        ?int $entityId,
        ?string $oldValuesJson,
        ?string $newValuesJson,
        string $ipAddress,
        string $userAgent,
    ): void {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO audit_logs (branch_id, user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at, updated_at)
             VALUES (:branch_id, :user_id, :action, :entity_type, :entity_id, :old_values, :new_values, :ip, :ua, :created_at, :updated_at)',
            [
                'branch_id' => $branchId,
                'user_id' => $userId,
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'old_values' => $oldValuesJson,
                'new_values' => $newValuesJson,
                'ip' => $ipAddress,
                'ua' => substr($userAgent, 0, 255),
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
    }
}
