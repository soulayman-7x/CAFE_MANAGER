<?php

declare(strict_types=1);

namespace App\Repositories;

use Core\Database;

final class ReservationRepository
{
    public function __construct(
        private readonly Database $db,
    ) {
    }

    /**
     * @param array{date?: ?string, status?: ?string} $filters
     * @return list<array<string, mixed>>
     */
    public function listByBranch(int $branchId, array $filters = []): array
    {
        $where = ['r.branch_id = :branch_id'];
        $params = ['branch_id' => $branchId];

        if (!empty($filters['status'])) {
            $where[] = 'r.status = :status';
            $params['status'] = (string) $filters['status'];
        }

        if (!empty($filters['date'])) {
            $where[] = 'r.reservation_start >= :day_start AND r.reservation_start <= :day_end';
            $params['day_start'] = trim((string) $filters['date']) . ' 00:00:00';
            $params['day_end'] = trim((string) $filters['date']) . ' 23:59:59';
        }

        $whereSql = implode(' AND ', $where);

        return $this->db->fetchAll(
            "SELECT r.id, r.branch_id, r.customer_id, c.name AS customer_name, c.phone AS customer_phone,
                    r.table_id, t.table_number, a.name_ar AS area_name_ar, a.name_fr AS area_name_fr,
                    r.reservation_start, r.duration_minutes, r.reservation_end, r.guests_count,
                    r.status, r.notes, u.username AS created_by_username
             FROM reservations r
             INNER JOIN customers c ON c.id = r.customer_id
             INNER JOIN dining_tables t ON t.id = r.table_id
             INNER JOIN dining_areas a ON a.id = t.area_id
             INNER JOIN users u ON u.id = r.user_id
             WHERE {$whereSql}
             ORDER BY r.reservation_start ASC, r.id DESC",
            $params
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id, bool $forUpdate = false): ?array
    {
        $lock = $forUpdate ? ' FOR UPDATE' : '';
        return $this->db->fetchOne(
            "SELECT id, branch_id, customer_id, table_id, user_id, reservation_start,
                    duration_minutes, reservation_end, guests_count, status, notes
             FROM reservations
             WHERE id = :id
             LIMIT 1{$lock}",
            ['id' => $id]
        );
    }

    public function hasOverlappingReservation(int $tableId, string $startUtc, string $endUtc, ?int $excludeReservationId = null): bool
    {
        $sql = "SELECT id
                FROM reservations
                WHERE table_id = :table_id
                  AND status IN ('pending', 'confirmed', 'checked_in')
                  AND reservation_start < :end_utc
                  AND reservation_end > :start_utc";
        $params = [
            'table_id' => $tableId,
            'start_utc' => $startUtc,
            'end_utc' => $endUtc,
        ];

        if ($excludeReservationId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params['exclude_id'] = $excludeReservationId;
        }

        $sql .= ' LIMIT 1';
        return $this->db->fetchOne($sql, $params) !== null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO reservations (branch_id, customer_id, table_id, user_id, reservation_start, duration_minutes, reservation_end, guests_count, status, notes, created_at, updated_at)
             VALUES (:branch_id, :customer_id, :table_id, :user_id, :reservation_start, :duration_minutes, :reservation_end, :guests_count, :status, :notes, :created_at, :updated_at)',
            [
                'branch_id' => $data['branch_id'],
                'customer_id' => $data['customer_id'],
                'table_id' => $data['table_id'],
                'user_id' => $data['user_id'],
                'reservation_start' => $data['reservation_start'],
                'duration_minutes' => $data['duration_minutes'],
                'reservation_end' => $data['reservation_end'],
                'guests_count' => $data['guests_count'],
                'status' => $data['status'],
                'notes' => $data['notes'],
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    public function updateStatus(int $id, string $status): void
    {
        $this->db->execute(
            'UPDATE reservations SET status = :status, updated_at = :updated_at WHERE id = :id',
            ['id' => $id, 'status' => $status, 'updated_at' => gmdate('Y-m-d H:i:s')]
        );
    }
}
