<?php

declare(strict_types=1);

namespace Tests\Integration;

use Core\Database;
use Database\Seeders\CoreSeeder;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

final class BaseSchemaTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        $config = require dirname(__DIR__, 2) . '/config/database.php';
        $config['database'] = $config['test_database'];
        $db = new Database($config);
        $this->pdo = $db->pdo();
    }

    public function testAllPhase0TablesExistAndSeederIsIdempotent(): void
    {
        $expectedTables = [
            'migrations',
            'branches',
            'roles',
            'permissions',
            'role_permissions',
            'role_permission_limits',
            'users',
            'employees',
            'user_roles',
            'user_permissions',
            'user_permission_limits',
            'login_attempts',
            'settings',
            'audit_logs',
            'notifications',
            'app_translations',
            'tax_rates',
            'categories',
            'products',
            'product_variants',
            'addon_groups',
            'addons',
            'product_addon_groups',
            'product_addon_items',
            'customers',
            'dining_areas',
            'dining_tables',
            'reservations',
            'sequences',
            'orders',
            'order_items',
            'order_item_addons',
            'order_status_history',
            'order_cancellations',
            'invoices',
            'payments',
            'invoice_prints',
            'kitchen_stations',
            'kitchen_versions',
            'kitchen_tickets',
            'kitchen_ticket_items',
            'units',
            'unit_conversions',
            'inventory_items',
            'stock_locations',
            'stock_balances',
            'inventory_batches',
            'stock_movements',
            'stocktakes',
            'stocktake_items',
            'recipes',
            'recipe_items',
            'suppliers',
            'purchase_orders',
            'purchase_order_items',
            'goods_receipts',
            'goods_receipt_items',
            'supplier_invoices',
            'supplier_payments',
            'purchase_returns',
            'purchase_return_items',
        ];

        $actualTables = $this->pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($expectedTables as $table) {
            $this->assertContains($table, $actualTables, "Missing table: {$table}");
        }

        $permissionsConfig = require dirname(__DIR__, 2) . '/config/permissions.php';
        $seeder = new CoreSeeder();
        $seeder->seed($this->pdo, $permissionsConfig);
        $seeder->seed($this->pdo, $permissionsConfig);

        $roleCount = (int) $this->pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn();
        $permCount = (int) $this->pdo->query('SELECT COUNT(*) FROM permissions')->fetchColumn();
        $branchCount = (int) $this->pdo->query("SELECT COUNT(*) FROM branches WHERE code = 'MAIN'")->fetchColumn();

        $this->assertSame(count($permissionsConfig['roles']), $roleCount);
        $this->assertSame(count($permissionsConfig['permissions']), $permCount);
        $this->assertSame(1, $branchCount);
    }

    public function testForeignKeyRestrictPreventsDeletingRoleWithPermissions(): void
    {
        $this->expectException(PDOException::class);
        $this->pdo->exec("DELETE FROM roles WHERE name = 'cashier'");
    }
}
