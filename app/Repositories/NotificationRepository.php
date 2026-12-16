<?php

declare(strict_types=1);

namespace App\Repositories;

use Core\Database;

final class NotificationRepository
{
    public function __construct(
        private readonly Database $db,
    ) {
    }

    public function create(
        ?int $branchId,
        ?int $userId,
        string $title,
        string $message,
        string $type,
        ?string $referenceType = null,
        ?int $referenceId = null,
    ): int {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO notifications (branch_id, user_id, title, message, type, reference_type, reference_id, is_read, created_at, updated_at)
             VALUES (:branch_id, :user_id, :title, :message, :type, :ref_type, :ref_id, 0, :created_at, :updated_at)',
            [
                'branch_id' => $branchId,
                'user_id' => $userId,
                'title' => $title,
                'message' => $message,
                'type' => $type,
                'ref_type' => $referenceType,
                'ref_id' => $referenceId,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }
}
