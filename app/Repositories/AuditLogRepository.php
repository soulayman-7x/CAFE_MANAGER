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

    /**
     * @param array{q?: ?string, user_id?: ?int, entity_type?: ?string, date_from?: ?string, date_to?: ?string} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function paginate(array $filters, int $page, int $perPage): array
    {
        $where = ['1 = 1'];
        $params = [];

        if (!empty($filters['q'])) {
            $term = '%' . trim((string) $filters['q']) . '%';
            $where[] = '(a.action LIKE :q_action OR a.entity_type LIKE :q_entity OR u.username LIKE :q_user)';
            $params['q_action'] = $term;
            $params['q_entity'] = $term;
            $params['q_user'] = $term;
        }

        if (!empty($filters['user_id'])) {
            $where[] = 'a.user_id = :user_id';
            $params['user_id'] = (int) $filters['user_id'];
        }

        if (!empty($filters['entity_type'])) {
            $where[] = 'a.entity_type = :entity_type';
            $params['entity_type'] = trim((string) $filters['entity_type']);
        }

        if (!empty($filters['date_from'])) {
            $where[] = 'a.created_at >= :date_from';
            $params['date_from'] = trim((string) $filters['date_from']) . ' 00:00:00';
        }

        if (!empty($filters['date_to'])) {
            $where[] = 'a.created_at <= :date_to';
            $params['date_to'] = trim((string) $filters['date_to']) . ' 23:59:59';
        }

        $whereSql = implode(' AND ', $where);
        $countRow = $this->db->fetchOne(
            "SELECT COUNT(*) AS cnt
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             WHERE {$whereSql}",
            $params
        );
        $total = $countRow !== null ? (int) $countRow['cnt'] : 0;

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT a.id, a.branch_id, b.name AS branch_name, a.user_id, u.username, u.full_name AS user_full_name,
                       a.action, a.entity_type, a.entity_id, a.old_values, a.new_values, a.ip_address, a.created_at
                FROM audit_logs a
                LEFT JOIN users u ON u.id = a.user_id
                LEFT JOIN branches b ON b.id = a.branch_id
                WHERE {$whereSql}
                ORDER BY a.id DESC
                LIMIT {$perPage} OFFSET {$offset}";

        return [
            'items' => $this->db->fetchAll($sql, $params),
            'total' => $total,
        ];
    }

    /**
     * @return list<string>
     */
    public function distinctEntityTypes(): array
    {
        $rows = $this->db->fetchAll('SELECT DISTINCT entity_type FROM audit_logs ORDER BY entity_type ASC');
        return array_map(static fn (array $r): string => (string) $r['entity_type'], $rows);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function filterUsers(): array
    {
        return $this->db->fetchAll(
            'SELECT id, username, full_name FROM users WHERE deleted_at IS NULL ORDER BY username ASC'
        );
    }
}
