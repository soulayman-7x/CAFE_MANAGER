<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\BranchRepository;
use Core\Auth;
use Core\Database;
use Core\Exceptions\ValidationException;

final class BranchService
{
    public function __construct(
        private readonly Database $db,
        private readonly BranchRepository $branches,
        private readonly AuditService $audit,
        private readonly Auth $auth,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listAll(): array
    {
        $this->auth->authorize('branches.manage');
        return $this->branches->all();
    }

    /**
     * @param array{code: string, name: string, address?: ?string, phone?: ?string} $input
     */
    public function create(array $input, string $ipAddress, string $userAgent): int
    {
        $this->auth->authorize('branches.manage');

        $code = strtoupper(trim((string) $input['code']));
        if ($this->branches->findByCode($code) !== null) {
            throw new ValidationException(['code' => [__('admin.branch_code_taken')]]);
        }

        $payload = [
            'code' => $code,
            'name' => trim((string) $input['name']),
            'address' => isset($input['address']) && trim((string) $input['address']) !== '' ? trim((string) $input['address']) : null,
            'phone' => isset($input['phone']) && trim((string) $input['phone']) !== '' ? trim((string) $input['phone']) : null,
        ];

        return $this->db->transaction(function () use ($payload, $ipAddress, $userAgent): int {
            $id = $this->branches->create($payload);
            $this->audit->log(
                'branches.created',
                'branch',
                $id,
                null,
                $payload,
                null,
                null,
                $ipAddress,
                $userAgent
            );
            return $id;
        });
    }

    /**
     * @param array{code: string, name: string, address?: ?string, phone?: ?string} $input
     */
    public function update(int $id, array $input, string $ipAddress, string $userAgent): void
    {
        $this->auth->authorize('branches.manage');

        $existing = $this->branches->findById($id);
        if ($existing === null) {
            throw new ValidationException(['branch' => [__('common.not_found')]]);
        }

        $code = strtoupper(trim((string) $input['code']));
        $byCode = $this->branches->findByCode($code);
        if ($byCode !== null && (int) $byCode['id'] !== $id) {
            throw new ValidationException(['code' => [__('admin.branch_code_taken')]]);
        }

        $payload = [
            'code' => $code,
            'name' => trim((string) $input['name']),
            'address' => isset($input['address']) && trim((string) $input['address']) !== '' ? trim((string) $input['address']) : null,
            'phone' => isset($input['phone']) && trim((string) $input['phone']) !== '' ? trim((string) $input['phone']) : null,
        ];

        $this->db->transaction(function () use ($id, $existing, $payload, $ipAddress, $userAgent): void {
            $this->branches->update($id, $payload);
            $this->audit->log(
                'branches.updated',
                'branch',
                $id,
                [
                    'code' => $existing['code'],
                    'name' => $existing['name'],
                    'address' => $existing['address'],
                    'phone' => $existing['phone'],
                ],
                $payload,
                null,
                null,
                $ipAddress,
                $userAgent
            );
        });
    }

    public function toggleActive(int $id, string $ipAddress, string $userAgent): bool
    {
        $this->auth->authorize('branches.manage');

        $existing = $this->branches->findById($id);
        if ($existing === null) {
            throw new ValidationException(['branch' => [__('common.not_found')]]);
        }

        $currentlyActive = (bool) $existing['is_active'];
        if ($currentlyActive && $this->branches->countActive() <= 1) {
            throw new ValidationException(['branch' => [__('admin.branch_last_active')]]);
        }

        $nextActive = !$currentlyActive;
        $this->db->transaction(function () use ($id, $currentlyActive, $nextActive, $ipAddress, $userAgent): void {
            $this->branches->setActive($id, $nextActive);
            $this->audit->log(
                'branches.toggled',
                'branch',
                $id,
                ['is_active' => $currentlyActive],
                ['is_active' => $nextActive],
                null,
                null,
                $ipAddress,
                $userAgent
            );
        });

        return $nextActive;
    }
}
