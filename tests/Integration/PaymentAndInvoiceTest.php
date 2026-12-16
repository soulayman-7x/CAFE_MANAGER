<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repositories\PaymentRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\InvoiceService;
use App\Services\MenuService;
use App\Services\OrderService;
use App\Services\PaymentService;
use Core\Application;
use Core\Exceptions\AuthorizationException;
use Core\Exceptions\ValidationException;
use Core\Migrator;
use Core\Request;
use Database\Seeders\CoreSeeder;
use PDO;
use PHPUnit\Framework\TestCase;

final class PaymentAndInvoiceTest extends TestCase
{
    private Application $app;
    private PDO $pdo;
    private OrderService $orders;
    private PaymentService $payments;
    private InvoiceService $invoices;
    private int $branchId;
    private int $capLargeId;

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

        /** @var AuthService $authService */
        $authService = $this->app->make(AuthService::class);
        $cred = 'Pay_' . bin2hex(random_bytes(6));
        $authService->installInitialOwner('pay_owner', 'Pay Owner', $cred, 'fr', false);
        $authService->attemptLogin('pay_owner', $cred, '127.0.0.1', 'PHPUnit');

        $this->branchId = (int) $this->pdo->query("SELECT id FROM branches WHERE code = 'MAIN' LIMIT 1")->fetchColumn();

        /** @var MenuService $menuSvc */
        $menuSvc = $this->app->make(MenuService::class);
        $catId = $menuSvc->createCategory(['name_ar' => 'مشروبات', 'name_fr' => 'Boissons', 'sort_order' => 1], '127.0.0.1', 'PHPUnit');
        $prodId = $menuSvc->createProduct([
            'category_id' => $catId,
            'name_ar' => 'كابتشينو',
            'name_fr' => 'Cappuccino',
            'product_type' => 'drink',
            'station_type' => 'bar',
            'is_active' => '1',
        ], [
            ['name_ar' => 'كبير', 'name_fr' => 'Large', 'sku' => 'CAP-L', 'price' => '25.00', 'is_active' => '1'],
        ], [], null, '127.0.0.1', 'PHPUnit');

        $this->capLargeId = (int) $this->pdo->query("SELECT id FROM product_variants WHERE product_id = {$prodId} LIMIT 1")->fetchColumn();
        $this->orders = $this->app->make(OrderService::class);
        $this->payments = $this->app->make(PaymentService::class);
        $this->invoices = $this->app->make(InvoiceService::class);
    }

    public function testMixedPartialPaymentsIdempotencyRefundAndReprintLogging(): void
    {
        $orderId = $this->orders->create('takeaway', null);
        $this->orders->addItem($orderId, $this->capLargeId, '4.000'); // 100.00 DH
        $this->orders->confirm($orderId);

        // 1. Partial mixed payment (40.00 cash tendered 50.00 + 20.00 card = 60.00 DH) with idempotency UUID
        $payUuid = '22222222-2222-4222-8222-222222222222';
        $res1 = $this->payments->pay($orderId, [
            ['method' => 'cash', 'amount' => '40.00', 'tendered_amount' => '50.00'],
            ['method' => 'card', 'amount' => '20.00', 'reference' => 'TPE-901'],
        ], $payUuid);
        $res2 = $this->payments->pay($orderId, [
            ['method' => 'cash', 'amount' => '40.00', 'tendered_amount' => '50.00'],
            ['method' => 'card', 'amount' => '20.00', 'reference' => 'TPE-901'],
        ], $payUuid);

        $this->assertSame('partial', $res1['payment_status']);
        $this->assertSame('60.00', $res1['paid_amount']);
        $this->assertSame('40.00', $res1['remaining']);
        // Duplicate submit did NOT double-charge
        $this->assertSame('60.00', $res2['paid_amount']);

        // Overpayment rejected
        try {
            $this->payments->pay($orderId, [['method' => 'cash', 'amount' => '50.00']]);
            $this->fail('Expected ValidationException on overpayment');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        // 2. Remaining 40.00 paid via 'other' -> status becomes 'paid'
        $finalPay = $this->payments->pay($orderId, [['method' => 'other', 'amount' => '40.00', 'reference' => 'Virement']]);
        $this->assertSame('paid', $finalPay['payment_status']);
        $this->assertSame('100.00', $finalPay['paid_amount']);
        $this->assertSame('0.00', $finalPay['remaining']);

        // 3. Original print + logged reprint
        $firstPrint = $this->invoices->prepareReceiptAndLogPrint($orderId);
        $this->assertSame('original', $firstPrint['print_type']);

        $reprint = $this->invoices->prepareReceiptAndLogPrint($orderId, null, 'Customer requested copy');
        $this->assertSame('reprint', $reprint['print_type']);
        $this->assertCount(2, $reprint['prints']);

        // Waiter denied reprint (does not have invoices.reprint)
        /** @var UserRepository $userRepo */
        $userRepo = $this->app->make(UserRepository::class);
        $waitCred = 'Wait_' . bin2hex(random_bytes(6));
        $userRepo->createUserWithRole($this->branchId, 'waiter_reprint', password_hash($waitCred, PASSWORD_BCRYPT), 'Waiter', 'waiter', 'fr', false);
        /** @var AuthService $authService */
        $authService = $this->app->make(AuthService::class);
        $authService->attemptLogin('waiter_reprint', $waitCred, '127.0.0.1', 'PHPUnit');

        try {
            $this->invoices->prepareReceiptAndLogPrint($orderId, null, 'Unauthorized copy');
            $this->fail('Expected AuthorizationException on reprint without invoices.reprint');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        // 4. Owner issues partial refund -> creates negative reversing row and sets payment_status=partial
        $ownerCred = 'Own2_' . bin2hex(random_bytes(6));
        $userRepo->createUserWithRole($this->branchId, 'owner_refund', password_hash($ownerCred, PASSWORD_BCRYPT), 'Owner2', 'owner', 'fr', false);
        $authService->attemptLogin('owner_refund', $ownerCred, '127.0.0.1', 'PHPUnit');

        $cardPayId = (int) $this->pdo->query("SELECT id FROM payments WHERE order_id = {$orderId} AND payment_method = 'card' LIMIT 1")->fetchColumn();
        $refundId = $this->payments->refund($cardPayId, '20.00', 'Customer overcharged');
        $this->assertGreaterThan(0, $refundId);

        /** @var PaymentRepository $payRepo */
        $payRepo = $this->app->make(PaymentRepository::class);
        $this->assertSame('80.00', $payRepo->sumNetPaidByOrder($orderId));
        $this->assertSame('partial', $this->orders->getOrderDetail($orderId)['order']['payment_status']);

        $actions = $this->pdo->query('SELECT action FROM audit_logs ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);
        $this->assertContains('payments.recorded', $actions);
        $this->assertContains('invoices.reprinted', $actions);
        $this->assertContains('payments.refunded', $actions);
    }

    public function testSplitBillAllocatesPenniesAndSettlesIndependently(): void
    {
        $orderId = $this->orders->create('takeaway', null);
        $this->orders->addItem($orderId, $this->capLargeId, '1.000'); // 25.00 DH
        $this->orders->confirm($orderId);

        // Split 25.00 into 3 parts -> 8.33, 8.33, 8.34 = 25.00
        $splits = $this->payments->splitBill($orderId, 3);
        $this->assertCount(3, $splits);
        $this->assertSame('8.33', $splits[0]['total']);
        $this->assertSame('8.33', $splits[1]['total']);
        $this->assertSame('8.34', $splits[2]['total']);

        $this->payments->pay($orderId, [['method' => 'cash', 'amount' => '8.33']], null, (int) $splits[0]['id']);
        $this->payments->pay($orderId, [['method' => 'card', 'amount' => '8.33']], null, (int) $splits[1]['id']);
        $final = $this->payments->pay($orderId, [['method' => 'cash', 'amount' => '8.34']], null, (int) $splits[2]['id']);

        $this->assertSame('paid', $final['payment_status']);
        $this->assertSame('25.00', $final['paid_amount']);
        $this->assertSame('0.00', $final['remaining']);
    }

    public function testAuthorizedPosOrderAndReceiptPagesRender(): void
    {
        $orderId = $this->orders->create('takeaway', null);
        $this->orders->addItem($orderId, $this->capLargeId, '1.000');
        $this->orders->confirm($orderId);

        $pos = $this->app->handle(new Request('GET', '/pos'));
        $this->assertSame(200, $pos->status());
        $this->assertStringContainsString('id="pos-screen"', $pos->body());
        $this->assertStringContainsString('js/pos.js', $pos->body());

        $detail = $this->app->handle(new Request('GET', '/orders/' . $orderId));
        $this->assertSame(200, $detail->status());
        $this->assertStringContainsString('data-pos', $pos->body());
        $snapshotName = $this->orders->getOrderDetail($orderId)['items'][0]['product_name_snapshot'];
        $this->assertStringContainsString($snapshotName, $detail->body());

        $receipt = $this->app->handle(new Request('GET', '/orders/' . $orderId . '/receipt'));
        $this->assertSame(200, $receipt->status());
        $this->assertStringContainsString($snapshotName, $receipt->body());
    }
}
