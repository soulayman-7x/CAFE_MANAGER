<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\PurchasingRepository;
use Core\Auth;
use Core\Database;
use Core\Exceptions\AuthorizationException;
use Core\Exceptions\ValidationException;
use Core\Validator;

final class SupplierService
{
    public function __construct(
        private readonly Database $db,
        private readonly PurchasingRepository $purchasing,
        private readonly AuditService $audit,
        private readonly Auth $auth,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listSuppliers(?string $search = null, bool $activeOnly = false): array
    {
        if (!$this->auth->can('purchasing.view') && !$this->auth->can('suppliers.manage')) {
            throw new AuthorizationException('Permission denied.');
        }

        return $this->purchasing->listSuppliers($this->resolveBranchId(), $search, $activeOnly);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findSupplier(int $id): ?array
    {
        if (!$this->auth->can('purchasing.view') && !$this->auth->can('suppliers.manage')) {
            throw new AuthorizationException('Permission denied.');
        }

        return $this->purchasing->findSupplierById($id);
    }

    /**
     * @param array<string, mixed> $input
     */
    public function createSupplier(array $input, string $ipAddress = '127.0.0.1', string $userAgent = ''): int
    {
        $this->requirePermission('suppliers.manage');

        $validator = Validator::make($input, [
            'code' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), 'Invalid supplier data.');
        }

        $code = strtoupper(trim((string) $input['code']));
        if ($this->purchasing->findSupplierByCode($code) !== null) {
            throw new ValidationException(['code' => ['Supplier code already exists.']], 'Supplier code already exists.');
        }

        $branchId = $this->resolveBranchId();
        $userId = $this->auth->id();

        $supplierId = $this->purchasing->createSupplier([
            'branch_id' => $branchId,
            'code' => $code,
            'name' => trim((string) $input['name']),
            'contact_person' => $this->nullableTrim($input['contact_person'] ?? null),
            'phone' => $this->nullableTrim($input['phone'] ?? null),
            'email' => $this->nullableTrim($input['email'] ?? null),
            'address' => $this->nullableTrim($input['address'] ?? null),
            'tax_id' => $this->nullableTrim($input['tax_id'] ?? null),
            'notes' => $this->nullableTrim($input['notes'] ?? null),
            'is_active' => array_key_exists('is_active', $input) ? (!empty($input['is_active']) ? 1 : 0) : 1,
        ]);

        $this->audit->log(
            'suppliers.created',
            'supplier',
            $supplierId,
            null,
            ['code' => $code, 'name' => trim((string) $input['name'])],
            $userId,
            $branchId,
            $ipAddress,
            $userAgent
        );

        return $supplierId;
    }

    /**
     * @param array<string, mixed> $input
     */
    public function updateSupplier(int $id, array $input, string $ipAddress = '127.0.0.1', string $userAgent = ''): void
    {
        $this->requirePermission('suppliers.manage');

        $existing = $this->purchasing->findSupplierById($id);
        if ($existing === null) {
            throw new ValidationException(['supplier' => ['Supplier not found.']], 'Supplier not found.');
        }

        $validator = Validator::make($input, [
            'code' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), 'Invalid supplier data.');
        }

        $code = strtoupper(trim((string) $input['code']));
        $dup = $this->purchasing->findSupplierByCode($code);
        if ($dup !== null && (int) $dup['id'] !== $id) {
            throw new ValidationException(['code' => ['Supplier code already exists.']], 'Supplier code already exists.');
        }

        $this->purchasing->updateSupplier($id, [
            'code' => $code,
            'name' => trim((string) $input['name']),
            'contact_person' => $this->nullableTrim($input['contact_person'] ?? null),
            'phone' => $this->nullableTrim($input['phone'] ?? null),
            'email' => $this->nullableTrim($input['email'] ?? null),
            'address' => $this->nullableTrim($input['address'] ?? null),
            'tax_id' => $this->nullableTrim($input['tax_id'] ?? null),
            'notes' => $this->nullableTrim($input['notes'] ?? null),
            'is_active' => array_key_exists('is_active', $input) ? (!empty($input['is_active']) ? 1 : 0) : 1,
        ]);

        $this->audit->log(
            'suppliers.updated',
            'supplier',
            $id,
            ['code' => $existing['code'], 'name' => $existing['name']],
            ['code' => $code, 'name' => trim((string) $input['name'])],
            $this->auth->id(),
            (int) $existing['branch_id'],
            $ipAddress,
            $userAgent
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function agingSummary(?string $asOfDate = null): array
    {
        if (!$this->auth->can('purchasing.view') && !$this->auth->can('suppliers.manage')) {
            throw new AuthorizationException('Permission denied.');
        }

        $date = ($asOfDate !== null && trim($asOfDate) !== '') ? trim($asOfDate) : gmdate('Y-m-d');
        return $this->purchasing->agingSummaryBySupplier($this->resolveBranchId(), $date);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function priceComparison(?int $itemId = null): array
    {
        if (!$this->auth->can('purchasing.view') && !$this->auth->can('suppliers.manage')) {
            throw new AuthorizationException('Permission denied.');
        }

        return $this->purchasing->priceComparisonByItem($this->resolveBranchId(), $itemId);
    }

    private function nullableTrim(mixed $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $clean = trim((string) $val);
        return $clean === '' ? null : $clean;
    }

    private function resolveBranchId(): int
    {
        $user = $this->auth->user();
        if ($user !== null && !empty($user['branch_id'])) {
            return (int) $user['branch_id'];
        }
        $row = $this->db->fetchOne('SELECT id FROM branches WHERE is_active = 1 ORDER BY id ASC LIMIT 1');
        return $row !== null ? (int) $row['id'] : 1;
    }

    private function requirePermission(string $permission): void
    {
        if (!$this->auth->can($permission)) {
            throw new AuthorizationException('Permission denied: ' . $permission);
        }
    }
}
