<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\BranchRepository;
use App\Repositories\EmployeeRepository;
use App\Repositories\UserRepository;
use Core\Auth;
use Core\Database;
use Core\Exceptions\ValidationException;

final class EmployeeService
{
    public function __construct(
        private readonly Database $db,
        private readonly EmployeeRepository $employees,
        private readonly BranchRepository $branches,
        private readonly UserRepository $users,
        private readonly AuditService $audit,
        private readonly Auth $auth,
    ) {
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, canViewSensitive: bool}
     */
    public function list(int $page, int $perPage, ?string $search = null, ?string $status = null): array
    {
        $this->auth->authorize('employees.view');
        $canSensitive = $this->auth->can('employees.sensitive.view');

        $result = $this->employees->paginate(max(1, $page), max(1, min(100, $perPage)), $search, $status);
        $items = $result['items'];

        if (!$canSensitive) {
            foreach ($items as &$row) {
                unset($row['base_salary']);
            }
            unset($row);
        }

        return [
            'items' => $items,
            'total' => $result['total'],
            'canViewSensitive' => $canSensitive,
        ];
    }

    /**
     * @return array{employee: ?array<string, mixed>, branches: list<array<string, mixed>>, users: list<array<string, mixed>>, canViewSensitive: bool}
     */
    public function formContext(?int $employeeId = null): array
    {
        $this->auth->authorize('employees.manage');
        $canSensitive = $this->auth->can('employees.sensitive.view');
        $employee = null;

        if ($employeeId !== null) {
            $employee = $this->employees->findById($employeeId);
            if ($employee === null) {
                throw new ValidationException(['employee' => [__('common.not_found')]]);
            }
            if (!$canSensitive) {
                unset($employee['base_salary']);
            }
        }

        return [
            'employee' => $employee,
            'branches' => $this->branches->allActive(),
            'users' => $this->employees->linkableUsers($employeeId),
            'canViewSensitive' => $canSensitive,
        ];
    }

    /**
     * @param array<string, mixed> $input
     */
    public function create(array $input, string $ipAddress, string $userAgent): int
    {
        $this->auth->authorize('employees.manage');

        $branchId = (int) $input['branch_id'];
        if ($this->branches->findById($branchId) === null) {
            throw new ValidationException(['branch_id' => [__('common.not_found')]]);
        }

        $code = isset($input['employee_code']) && trim((string) $input['employee_code']) !== ''
            ? strtoupper(trim((string) $input['employee_code']))
            : null;
        if ($code !== null && $this->employees->findByCode($code) !== null) {
            throw new ValidationException(['employee_code' => [__('admin.employee_code_taken')]]);
        }

        $linkedUserId = !empty($input['linked_user_id']) ? (int) $input['linked_user_id'] : null;
        if ($linkedUserId !== null && $this->users->findById($linkedUserId) === null) {
            throw new ValidationException(['linked_user_id' => [__('common.not_found')]]);
        }

        $salary = null;
        if ($this->auth->can('employees.sensitive.view') && isset($input['base_salary']) && trim((string) $input['base_salary']) !== '') {
            $salary = $this->formatDecimal((string) $input['base_salary']);
        }

        $payload = [
            'branch_id' => $branchId,
            'employee_code' => $code,
            'full_name' => trim((string) $input['full_name']),
            'phone' => $this->nullableString($input['phone'] ?? null),
            'email' => $this->nullableString($input['email'] ?? null),
            'job_title' => trim((string) $input['job_title']),
            'hire_date' => trim((string) $input['hire_date']),
            'status' => trim((string) $input['status']),
            'base_salary' => $salary,
            'notes' => $this->nullableString($input['notes'] ?? null),
        ];

        return $this->db->transaction(function () use ($payload, $linkedUserId, $ipAddress, $userAgent): int {
            $empId = $this->employees->create($payload);
            if ($linkedUserId !== null) {
                $this->users->setEmployeeLink($linkedUserId, $empId);
            }

            $auditNew = $payload;
            unset($auditNew['base_salary']);
            $auditNew['linked_user_id'] = $linkedUserId;

            $this->audit->log(
                'employees.created',
                'employee',
                $empId,
                null,
                $auditNew,
                null,
                $payload['branch_id'],
                $ipAddress,
                $userAgent
            );

            return $empId;
        });
    }

    /**
     * @param array<string, mixed> $input
     */
    public function update(int $id, array $input, string $ipAddress, string $userAgent): void
    {
        $this->auth->authorize('employees.manage');

        $existing = $this->employees->findById($id);
        if ($existing === null) {
            throw new ValidationException(['employee' => [__('common.not_found')]]);
        }

        $branchId = (int) $input['branch_id'];
        if ($this->branches->findById($branchId) === null) {
            throw new ValidationException(['branch_id' => [__('common.not_found')]]);
        }

        $code = isset($input['employee_code']) && trim((string) $input['employee_code']) !== ''
            ? strtoupper(trim((string) $input['employee_code']))
            : null;
        if ($code !== null) {
            $byCode = $this->employees->findByCode($code);
            if ($byCode !== null && (int) $byCode['id'] !== $id) {
                throw new ValidationException(['employee_code' => [__('admin.employee_code_taken')]]);
            }
        }

        $linkedUserId = !empty($input['linked_user_id']) ? (int) $input['linked_user_id'] : null;
        if ($linkedUserId !== null && $this->users->findById($linkedUserId) === null) {
            throw new ValidationException(['linked_user_id' => [__('common.not_found')]]);
        }

        $salary = $existing['base_salary'] !== null ? (string) $existing['base_salary'] : null;
        if ($this->auth->can('employees.sensitive.view')) {
            $salary = (isset($input['base_salary']) && trim((string) $input['base_salary']) !== '')
                ? $this->formatDecimal((string) $input['base_salary'])
                : null;
        }

        $payload = [
            'branch_id' => $branchId,
            'employee_code' => $code,
            'full_name' => trim((string) $input['full_name']),
            'phone' => $this->nullableString($input['phone'] ?? null),
            'email' => $this->nullableString($input['email'] ?? null),
            'job_title' => trim((string) $input['job_title']),
            'hire_date' => trim((string) $input['hire_date']),
            'status' => trim((string) $input['status']),
            'base_salary' => $salary,
            'notes' => $this->nullableString($input['notes'] ?? null),
        ];

        $this->db->transaction(function () use ($id, $existing, $payload, $linkedUserId, $ipAddress, $userAgent): void {
            $this->employees->update($id, $payload);
            $this->employees->unlinkUsersFromEmployee($id);
            if ($linkedUserId !== null) {
                $this->users->setEmployeeLink($linkedUserId, $id);
            }

            $oldAudit = [
                'branch_id' => (int) $existing['branch_id'],
                'full_name' => $existing['full_name'],
                'job_title' => $existing['job_title'],
                'status' => $existing['status'],
                'linked_user_id' => $existing['linked_user_id'] !== null ? (int) $existing['linked_user_id'] : null,
            ];
            $newAudit = [
                'branch_id' => $payload['branch_id'],
                'full_name' => $payload['full_name'],
                'job_title' => $payload['job_title'],
                'status' => $payload['status'],
                'linked_user_id' => $linkedUserId,
            ];

            $this->audit->log(
                'employees.updated',
                'employee',
                $id,
                $oldAudit,
                $newAudit,
                null,
                $payload['branch_id'],
                $ipAddress,
                $userAgent
            );
        });
    }

    private function nullableString(mixed $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $trimmed = trim((string) $val);
        return $trimmed === '' ? null : $trimmed;
    }

    private function formatDecimal(string $value): string
    {
        $clean = trim($value);
        [$whole, $frac] = array_pad(explode('.', $clean, 2), 2, '0');
        $whole = ltrim($whole, '0');
        return ($whole === '' ? '0' : $whole) . '.' . str_pad(substr($frac, 0, 2), 2, '0');
    }
}
