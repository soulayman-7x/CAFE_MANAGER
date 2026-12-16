<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Enums\TableStatus;
use App\Repositories\CustomerRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\ReservationRepository;
use App\Repositories\TableRepository;
use Core\Application;
use Core\Auth;
use Core\Database;
use Core\Exceptions\ValidationException;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;

final class ReservationService
{
    public function __construct(
        private readonly Database $db,
        private readonly ReservationRepository $reservations,
        private readonly TableRepository $tables,
        private readonly CustomerRepository $customers,
        private readonly NotificationRepository $notifications,
        private readonly AuditService $audit,
        private readonly Auth $auth,
        private readonly Application $app,
    ) {
    }

    /**
     * @param array{date?: ?string, status?: ?string} $filters
     * @return array{reservations: list<array<string, mixed>>, tables: list<array<string, mixed>>}
     */
    public function listIndex(array $filters): array
    {
        $this->auth->authorize('reservations.view');
        $branchId = $this->auth->branchId() ?? 1;

        return [
            'reservations' => $this->reservations->listByBranch($branchId, $filters),
            'tables' => $this->tables->tablesByBranch($branchId),
        ];
    }

    /**
     * @param array<string, mixed> $input
     */
    public function create(array $input, string $ipAddress, string $userAgent): int
    {
        $this->auth->authorize('reservations.manage');
        $branchId = $this->auth->branchId() ?? 1;
        $userId = $this->auth->id() ?? 0;

        $tableId = (int) $input['table_id'];
        $guestsCount = (int) $input['guests_count'];
        $durationMinutes = max(15, min(480, (int) ($input['duration_minutes'] ?? 90)));

        [$startUtc, $endUtc] = $this->parseWindowToUtc((string) $input['reservation_start'], $durationMinutes);

        return $this->db->transaction(function () use (
            $branchId,
            $userId,
            $tableId,
            $guestsCount,
            $durationMinutes,
            $startUtc,
            $endUtc,
            $input,
            $ipAddress,
            $userAgent
        ): int {
            $table = $this->tables->findTableById($tableId, true);
            if ($table === null || (int) $table['branch_id'] !== $branchId || empty($table['is_active'])) {
                throw new ValidationException(['table_id' => [__('common.not_found')]]);
            }

            if ($guestsCount > (int) $table['capacity']) {
                throw new ValidationException(['guests_count' => [__('tables.reservation_capacity_exceeded')]]);
            }

            if ($this->reservations->hasOverlappingReservation($tableId, $startUtc, $endUtc)) {
                throw new ValidationException(['table_id' => [__('tables.reservation_overlap')]]);
            }

            $customerId = $this->customers->findOrCreate(
                $branchId,
                (string) $input['customer_name'],
                isset($input['customer_phone']) ? (string) $input['customer_phone'] : null
            );

            $notes = isset($input['notes']) && trim((string) $input['notes']) !== '' ? trim((string) $input['notes']) : null;
            $resId = $this->reservations->create([
                'branch_id' => $branchId,
                'customer_id' => $customerId,
                'table_id' => $tableId,
                'user_id' => $userId,
                'reservation_start' => $startUtc,
                'duration_minutes' => $durationMinutes,
                'reservation_end' => $endUtc,
                'guests_count' => $guestsCount,
                'status' => ReservationStatus::Pending->value,
                'notes' => $notes,
            ]);

            $this->notifications->create(
                $branchId,
                null,
                'Upcoming reservation #' . $resId,
                sprintf('Table %s (%d guests) at %s UTC', $table['table_number'], $guestsCount, $startUtc),
                'upcoming_reservation',
                'reservation',
                $resId
            );

            $this->audit->log(
                'reservations.created',
                'reservation',
                $resId,
                null,
                [
                    'table_id' => $tableId,
                    'customer_id' => $customerId,
                    'reservation_start' => $startUtc,
                    'guests_count' => $guestsCount,
                ],
                $userId,
                $branchId,
                $ipAddress,
                $userAgent
            );

            return $resId;
        });
    }

    public function confirm(int $reservationId, string $ipAddress, string $userAgent): void
    {
        $this->auth->authorize('reservations.manage');

        $this->db->transaction(function () use ($reservationId, $ipAddress, $userAgent): void {
            $res = $this->reservations->findById($reservationId, true);
            if ($res === null) {
                throw new ValidationException(['reservation' => [__('common.not_found')]]);
            }

            if ($res['status'] !== ReservationStatus::Pending->value) {
                throw new ValidationException(['status' => [__('tables.reservation_invalid_transition')]]);
            }

            $this->reservations->updateStatus($reservationId, ReservationStatus::Confirmed->value);

            $table = $this->tables->findTableById((int) $res['table_id'], true);
            if ($table !== null && $table['status'] === TableStatus::Available->value) {
                $startTs = strtotime((string) $res['reservation_start'] . ' UTC');
                if ($startTs !== false && $startTs <= (time() + 7200)) {
                    $this->tables->updateStatus((int) $table['id'], TableStatus::Reserved->value, null);
                }
            }

            $this->audit->log(
                'reservations.confirmed',
                'reservation',
                $reservationId,
                ['status' => $res['status']],
                ['status' => ReservationStatus::Confirmed->value],
                null,
                (int) $res['branch_id'],
                $ipAddress,
                $userAgent
            );
        });
    }

    public function checkIn(int $reservationId, string $ipAddress, string $userAgent): void
    {
        $this->auth->authorize('reservations.manage');

        $this->db->transaction(function () use ($reservationId, $ipAddress, $userAgent): void {
            $res = $this->reservations->findById($reservationId, true);
            if ($res === null) {
                throw new ValidationException(['reservation' => [__('common.not_found')]]);
            }

            if (!in_array($res['status'], [ReservationStatus::Pending->value, ReservationStatus::Confirmed->value], true)) {
                throw new ValidationException(['status' => [__('tables.reservation_invalid_transition')]]);
            }

            $table = $this->tables->findTableById((int) $res['table_id'], true);
            if ($table === null) {
                throw new ValidationException(['table' => [__('common.not_found')]]);
            }

            $currentTableStatus = TableStatus::tryFrom((string) $table['status']);
            if ($currentTableStatus === null || !$currentTableStatus->canTransitionTo(TableStatus::Occupied)) {
                throw new ValidationException([
                    'table' => [__('tables.invalid_transition_from_to', [
                        'from' => (string) $table['status'],
                        'to' => TableStatus::Occupied->value,
                    ])],
                ]);
            }

            $this->reservations->updateStatus($reservationId, ReservationStatus::CheckedIn->value);
            $this->tables->updateStatus((int) $table['id'], TableStatus::Occupied->value, gmdate('Y-m-d H:i:s'));

            $this->audit->log(
                'reservations.checked_in',
                'reservation',
                $reservationId,
                ['status' => $res['status'], 'table_status' => $table['status']],
                ['status' => ReservationStatus::CheckedIn->value, 'table_status' => TableStatus::Occupied->value],
                null,
                (int) $res['branch_id'],
                $ipAddress,
                $userAgent
            );
        });
    }

    public function cancel(int $reservationId, string $ipAddress, string $userAgent): void
    {
        $this->transitionToTerminal($reservationId, ReservationStatus::Cancelled, 'reservations.cancelled', $ipAddress, $userAgent);
    }

    public function markNoShow(int $reservationId, string $ipAddress, string $userAgent): void
    {
        $this->transitionToTerminal($reservationId, ReservationStatus::NoShow, 'reservations.no_show', $ipAddress, $userAgent);
    }

    private function transitionToTerminal(
        int $reservationId,
        ReservationStatus $target,
        string $auditAction,
        string $ipAddress,
        string $userAgent,
    ): void {
        $this->auth->authorize('reservations.manage');

        $this->db->transaction(function () use ($reservationId, $target, $auditAction, $ipAddress, $userAgent): void {
            $res = $this->reservations->findById($reservationId, true);
            if ($res === null) {
                throw new ValidationException(['reservation' => [__('common.not_found')]]);
            }

            if (!in_array($res['status'], [ReservationStatus::Pending->value, ReservationStatus::Confirmed->value], true)) {
                throw new ValidationException(['status' => [__('tables.reservation_invalid_transition')]]);
            }

            $this->reservations->updateStatus($reservationId, $target->value);

            $table = $this->tables->findTableById((int) $res['table_id'], true);
            if ($table !== null && $table['status'] === TableStatus::Reserved->value) {
                $this->tables->updateStatus((int) $table['id'], TableStatus::Available->value, null);
            }

            $this->audit->log(
                $auditAction,
                'reservation',
                $reservationId,
                ['status' => $res['status']],
                ['status' => $target->value],
                null,
                (int) $res['branch_id'],
                $ipAddress,
                $userAgent
            );
        });
    }

    /**
     * @return array{0: string, 1: string} [startUtc, endUtc]
     */
    private function parseWindowToUtc(string $rawDateTime, int $durationMinutes): array
    {
        $tzName = (string) ($this->app->config('app')['timezone'] ?? 'Africa/Casablanca');
        $localTz = new DateTimeZone($tzName);
        $utcTz = new DateTimeZone('UTC');

        $normalized = str_replace('T', ' ', trim($rawDateTime));
        $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i', $normalized, $localTz)
            ?: DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $normalized, $localTz);

        if ($dt === false) {
            throw new ValidationException(['reservation_start' => [__('common.validation_failed')]]);
        }

        $startUtc = $dt->setTimezone($utcTz);
        $endUtc = $startUtc->add(new DateInterval('PT' . $durationMinutes . 'M'));

        return [$startUtc->format('Y-m-d H:i:s'), $endUtc->format('Y-m-d H:i:s')];
    }
}
