<?php

declare(strict_types=1);

namespace App\Repositories;

use Core\Database;

final class EmployeeRepository
{
    public function __construct(
        private readonly Database $db,
    ) {
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function paginate(int $page, int $perPage, ?string $search = null, ?string $status = null): array
    {
        $where = ['e.deleted_at IS NULL'];
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $term = '%' . trim($search) . '%';
            $where[] = '(e.full_name LIKE :q_name OR e.employee_code LIKE :q_code OR e.job_title LIKE :q_title)';
            $params['q_name'] = $term;
            $params['q_code'] = $term;
            $params['q_title'] = $term;
        }

        if ($status !== null && in_array($status, ['active', 'on_leave', 'terminated'], true)) {
            $where[] = 'e.status = :status';
            $params['status'] = $status;
        }

        $whereSql = implode(' AND ', $where);
        $countRow = $this->db->fetchOne(
            "SELECT COUNT(*) AS cnt FROM employees e WHERE {$whereSql}",
            $params
        );
        $total = $countRow !== null ? (int) $countRow['cnt'] : 0;

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT e.id, e.branch_id, b.name AS branch_name, e.employee_code, e.full_name, e.phone, e.email,
                       e.job_title, e.hire_date, e.status, e.base_salary, e.notes,
                       u.id AS linked_user_id, u.username AS linked_username
                FROM employees e
                INNER JOIN branches b ON b.id = e.branch_id
                LEFT JOIN users u ON u.employee_id = e.id AND u.deleted_at IS NULL
                WHERE {$whereSql}
                ORDER BY e.id DESC
                LIMIT {$perPage} OFFSET {$offset}";

        return [
            'items' => $this->db->fetchAll($sql, $params),
            'total' => $total,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT e.id, e.branch_id, e.employee_code, e.full_name, e.phone, e.email,
                    e.job_title, e.hire_date, e.status, e.base_salary, e.notes,
                    u.id AS linked_user_id, u.username AS linked_username
             FROM employees e
             LEFT JOIN users u ON u.employee_id = e.id AND u.deleted_at IS NULL
             WHERE e.id = :id AND e.deleted_at IS NULL
             LIMIT 1',
            ['id' => $id]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByCode(string $code): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, employee_code FROM employees WHERE employee_code = :code AND deleted_at IS NULL LIMIT 1',
            ['code' => $code]
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function linkableUsers(?int $currentEmployeeId = null): array
    {
        if ($currentEmployeeId !== null) {
            return $this->db->fetchAll(
                'SELECT id, username, full_name, employee_id
                 FROM users
                 WHERE deleted_at IS NULL AND (employee_id IS NULL OR employee_id = :emp_id)
                 ORDER BY username ASC',
                ['emp_id' => $currentEmployeeId]
            );
        }

        return $this->db->fetchAll(
            'SELECT id, username, full_name, employee_id
             FROM users
             WHERE deleted_at IS NULL AND employee_id IS NULL
             ORDER BY username ASC'
        );
    }

    /**
     * @param array{branch_id: int, employee_code: ?string, full_name: string, phone: ?string, email: ?string, job_title: string, hire_date: string, status: string, base_salary: ?string, notes: ?string} $data
     */
    public function create(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO employees (branch_id, employee_code, full_name, phone, email, job_title, hire_date, status, base_salary, notes, created_at, updated_at)
             VALUES (:branch_id, :employee_code, :full_name, :phone, :email, :job_title, :hire_date, :status, :base_salary, :notes, :created_at, :updated_at)',
            [
                'branch_id' => $data['branch_id'],
                'employee_code' => $data['employee_code'],
                'full_name' => $data['full_name'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'job_title' => $data['job_title'],
                'hire_date' => $data['hire_date'],
                'status' => $data['status'],
                'base_salary' => $data['base_salary'],
                'notes' => $data['notes'],
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array{branch_id: int, employee_code: ?string, full_name: string, phone: ?string, email: ?string, job_title: string, hire_date: string, status: string, base_salary: ?string, notes: ?string} $data
     */
    public function update(int $id, array $data): void
    {
        $this->db->execute(
            'UPDATE employees
             SET branch_id = :branch_id,
                 employee_code = :employee_code,
                 full_name = :full_name,
                 phone = :phone,
                 email = :email,
                 job_title = :job_title,
                 hire_date = :hire_date,
                 status = :status,
                 base_salary = :base_salary,
                 notes = :notes,
                 updated_at = :updated_at
             WHERE id = :id',
            [
                'id' => $id,
                'branch_id' => $data['branch_id'],
                'employee_code' => $data['employee_code'],
                'full_name' => $data['full_name'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'job_title' => $data['job_title'],
                'hire_date' => $data['hire_date'],
                'status' => $data['status'],
                'base_salary' => $data['base_salary'],
                'notes' => $data['notes'],
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    public function unlinkUsersFromEmployee(int $employeeId): void
    {
        $this->db->execute(
            'UPDATE users SET employee_id = NULL, updated_at = :updated_at WHERE employee_id = :emp_id',
            ['emp_id' => $employeeId, 'updated_at' => gmdate('Y-m-d H:i:s')]
        );
    }
}
