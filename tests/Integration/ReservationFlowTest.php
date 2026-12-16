<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\ReservationService;
use Core\Application;
use Core\Exceptions\ValidationException;
use Core\Migrator;
use Core\Request;
use Database\Seeders\CoreSeeder;
use PDO;
use PHPUnit\Framework\TestCase;

final class ReservationFlowTest extends TestCase
{
    private Application $app;
    private PDO $pdo;

    protected function setUp(): void
    {
        putenv('APP_ENV=testing');
        $_ENV['APP_ENV'] = 'testing';

        $root = dirname(__DIR__, 2);
        $this->app = new Application($root);
        $this->app->loadRoutes();

        $dbConfig = $this->app->config('database');
        $this->pdo = $this->app->database()->pdo();

        $migrator = new Migrator($this->pdo, $root . '/database/migrations', (string) $dbConfig['database']);
        $migrator->fresh(true);
        (new CoreSeeder())->seed($this->pdo, $this->app->config('permissions'));
    }

    public function testOverlapPreventionCapacityCheckAndCheckInWorkflow(): void
    {
        /** @var AuthService $authService */
        $authService = $this->app->make(AuthService::class);
        $cred = 'Res_' . bin2hex(random_bytes(6));
        $authService->installInitialOwner('res_owner', 'Res Owner', $cred, 'fr', false);
        $authService->attemptLogin('res_owner', $cred, '127.0.0.1', 'PHPUnit');

        $csrf = $this->app->session()->csrfToken();

        // Setup area & table with capacity 4
        $this->app->handle(new Request('POST', '/tables/areas/store', '', [], [
            '_csrf_token' => $csrf,
            'name_ar' => 'الداخل',
            'name_fr' => 'Indoor',
            'sort_order' => '1',
        ]));
        $areaId = (int) $this->pdo->query("SELECT id FROM dining_areas WHERE name_fr = 'Indoor'")->fetchColumn();
        $this->app->handle(new Request('POST', '/tables/store', '', [], [
            '_csrf_token' => $csrf,
            'area_id' => (string) $areaId,
            'table_number' => 'A1',
            'capacity' => '4',
        ]));
        $tableId = (int) $this->pdo->query("SELECT id FROM dining_tables WHERE table_number = 'A1'")->fetchColumn();

        /** @var ReservationService $resService */
        $resService = $this->app->make(ReservationService::class);

        // 1. Over-capacity reservation rejected
        try {
            $resService->create([
                'customer_name' => 'Big Group',
                'customer_phone' => '0600000001',
                'table_id' => $tableId,
                'reservation_start' => '2026-12-20 18:00',
                'duration_minutes' => 90,
                'guests_count' => 6,
            ], '127.0.0.1', 'PHPUnit');
            $this->fail('Expected ValidationException when guests exceed table capacity');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        // 2. Valid booking 18:00 - 19:30 (90 min)
        $resId1 = $resService->create([
            'customer_name' => 'Karim Benali',
            'customer_phone' => '+212 6 11 22 33 44',
            'table_id' => $tableId,
            'reservation_start' => '2026-12-20 18:00',
            'duration_minutes' => 90,
            'guests_count' => 3,
        ], '127.0.0.1', 'PHPUnit');
        $this->assertGreaterThan(0, $resId1);

        // Notification emitted
        $notifCount = (int) $this->pdo->query("SELECT COUNT(*) FROM notifications WHERE type = 'upcoming_reservation'")->fetchColumn();
        $this->assertSame(1, $notifCount);

        // 3. Overlapping booking 19:00 - 20:00 rejected
        try {
            $resService->create([
                'customer_name' => 'Other Guest',
                'customer_phone' => '0600000002',
                'table_id' => $tableId,
                'reservation_start' => '2026-12-20 19:00',
                'duration_minutes' => 60,
                'guests_count' => 2,
            ], '127.0.0.1', 'PHPUnit');
            $this->fail('Expected ValidationException on overlapping reservation');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        // 4. Non-overlapping adjacent booking 19:30 - 20:30 succeeds and reuses normalized phone customer
        $resId2 = $resService->create([
            'customer_name' => 'Karim Benali',
            'customer_phone' => '+212611223344',
            'table_id' => $tableId,
            'reservation_start' => '2026-12-20 19:30',
            'duration_minutes' => 60,
            'guests_count' => 2,
        ], '127.0.0.1', 'PHPUnit');
        $this->assertGreaterThan($resId1, $resId2);
        $this->assertSame(1, (int) $this->pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn());

        // 5. Confirm -> Check-in transitions table to occupied
        $this->app->handle(new Request('POST', "/reservations/{$resId1}/confirm", '', [], ['_csrf_token' => $csrf]));
        $this->app->handle(new Request('POST', "/reservations/{$resId1}/checkin", '', [], ['_csrf_token' => $csrf]));

        $resStatus = $this->pdo->query("SELECT status FROM reservations WHERE id = {$resId1}")->fetchColumn();
        $tableStatus = $this->pdo->query("SELECT status FROM dining_tables WHERE id = {$tableId}")->fetchColumn();
        $this->assertSame('checked_in', $resStatus);
        $this->assertSame('occupied', $tableStatus);

        // 6. Cancel second reservation -> frees overlapping slot so 19:30 can be booked again
        $this->app->handle(new Request('POST', "/reservations/{$resId2}/cancel", '', [], ['_csrf_token' => $csrf]));
        $resId3 = $resService->create([
            'customer_name' => 'Nadia',
            'customer_phone' => '0699887766',
            'table_id' => $tableId,
            'reservation_start' => '2026-12-20 19:30',
            'duration_minutes' => 60,
            'guests_count' => 2,
        ], '127.0.0.1', 'PHPUnit');
        $this->assertGreaterThan($resId2, $resId3);

        $actions = $this->pdo->query('SELECT action FROM audit_logs ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);
        $this->assertContains('reservations.created', $actions);
        $this->assertContains('reservations.confirmed', $actions);
        $this->assertContains('reservations.checked_in', $actions);
        $this->assertContains('reservations.cancelled', $actions);
    }

    public function testBaristaIsDeniedReservations(): void
    {
        /** @var UserRepository $userRepo */
        $userRepo = $this->app->make(UserRepository::class);
        $branchId = (int) $this->pdo->query("SELECT id FROM branches WHERE code = 'MAIN' LIMIT 1")->fetchColumn();
        $cred = 'Bar_' . bin2hex(random_bytes(6));
        $userRepo->createUserWithRole($branchId, 'barista_res', password_hash($cred, PASSWORD_BCRYPT), 'Barista', 'barista', 'ar', false);

        /** @var AuthService $authService */
        $authService = $this->app->make(AuthService::class);
        $authService->attemptLogin('barista_res', $cred, '127.0.0.1', 'PHPUnit');

        $this->assertSame(403, $this->app->handle(new Request('GET', '/reservations'))->status());
    }
}
