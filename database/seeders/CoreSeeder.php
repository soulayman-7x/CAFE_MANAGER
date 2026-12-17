<?php

declare(strict_types=1);

namespace Database\Seeders;

use PDO;

/**
 * Idempotent core reference data seeder (default branch, roles, permissions, limits, settings).
 */
final class CoreSeeder
{
    /**
     * @param array{
     *   permissions: array<string, string>,
     *   roles: array<string, array{description?: string, permissions: string|list<string>, limits?: array<string, array{limit_type: string, limit_value: string}>}>
     * } $permissionsConfig
     */
    public function seed(PDO $pdo, array $permissionsConfig): void
    {
        $now = gmdate('Y-m-d H:i:s');

        // 1. Ensure default Main Branch exists
        $branchStmt = $pdo->prepare('SELECT id FROM branches WHERE code = :code LIMIT 1');
        $branchStmt->execute(['code' => 'MAIN']);
        if ($branchStmt->fetchColumn() === false) {
            $ins = $pdo->prepare(
                'INSERT INTO branches (code, name, is_active, created_at, updated_at) VALUES (:code, :name, 1, :created_at, :updated_at)'
            );
            $ins->execute([
                'code' => 'MAIN',
                'name' => 'Main Branch',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 2. Upsert permissions catalog
        $permUpsert = $pdo->prepare(
            'INSERT INTO permissions (permission_key, description, created_at, updated_at)
             VALUES (:key, :desc, :created_at, :updated_at)
             ON DUPLICATE KEY UPDATE description = VALUES(description), updated_at = VALUES(updated_at)'
        );
        foreach ($permissionsConfig['permissions'] as $key => $description) {
            $permUpsert->execute([
                'key' => $key,
                'desc' => $description,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $permRows = $pdo->query('SELECT id, permission_key FROM permissions')->fetchAll(PDO::FETCH_ASSOC);
        $permIds = [];
        foreach ($permRows as $row) {
            $permIds[(string) $row['permission_key']] = (int) $row['id'];
        }

        // 3. Upsert roles, role_permissions, and role_permission_limits
        $roleUpsert = $pdo->prepare(
            'INSERT INTO roles (name, description, created_at, updated_at)
             VALUES (:name, :desc, :created_at, :updated_at)
             ON DUPLICATE KEY UPDATE description = VALUES(description), updated_at = VALUES(updated_at)'
        );
        $roleFind = $pdo->prepare('SELECT id FROM roles WHERE name = :name LIMIT 1');
        $rpInsert = $pdo->prepare(
            'INSERT IGNORE INTO role_permissions (role_id, permission_id, created_at, updated_at)
             VALUES (:role_id, :permission_id, :created_at, :updated_at)'
        );
        $rplUpsert = $pdo->prepare(
            'INSERT INTO role_permission_limits (role_id, permission_id, limit_type, limit_value, created_at, updated_at)
             VALUES (:role_id, :permission_id, :limit_type, :limit_value, :created_at, :updated_at)
             ON DUPLICATE KEY UPDATE limit_value = VALUES(limit_value), updated_at = VALUES(updated_at)'
        );

        foreach ($permissionsConfig['roles'] as $roleName => $roleDef) {
            $roleUpsert->execute([
                'name' => $roleName,
                'desc' => $roleDef['description'] ?? '',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $roleFind->execute(['name' => $roleName]);
            $roleId = (int) $roleFind->fetchColumn();

            $permKeys = $roleDef['permissions'] === '*'
                ? array_keys($permIds)
                : $roleDef['permissions'];

            foreach ($permKeys as $permKey) {
                if (!isset($permIds[$permKey])) {
                    continue;
                }
                $rpInsert->execute([
                    'role_id' => $roleId,
                    'permission_id' => $permIds[$permKey],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            foreach ($roleDef['limits'] ?? [] as $permKey => $limit) {
                if (!isset($permIds[$permKey])) {
                    continue;
                }
                $rplUpsert->execute([
                    'role_id' => $roleId,
                    'permission_id' => $permIds[$permKey],
                    'limit_type' => $limit['limit_type'],
                    'limit_value' => $limit['limit_value'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // 4. Default global settings (insert-ignore so user edits are preserved)
        $defaultSettings = [
            ['cafe_name', '7X Café Manager', 'string'],
            ['currency', 'MAD', 'string'],
            ['currency_symbol', 'DH', 'string'],
            ['timezone', 'Africa/Casablanca', 'string'],
            ['default_locale', 'ar', 'string'],
            ['tax_enabled', '0', 'boolean'],
            ['tax_rate', '0.00', 'decimal'],
            ['tax_mode', 'inclusive', 'string'],
            ['receipt_header', '7X Café Manager', 'string'],
            ['receipt_footer', '', 'string'],
            ['shift_mode', 'per_cashier', 'string'],
            ['negative_stock_policy', 'block', 'string'],
            ['stock_deduction_timing', 'on_confirm', 'string'],
            ['kitchen_warning_minutes', '10', 'integer'],
            ['kitchen_critical_minutes', '20', 'integer'],
        ];

        $settingStmt = $pdo->prepare(
            "INSERT IGNORE INTO settings (branch_id, scope_key, setting_key, setting_value, type, created_at, updated_at)
             VALUES (NULL, 'global', :key, :val, :type, :created_at, :updated_at)"
        );

        foreach ($defaultSettings as [$key, $val, $type]) {
            $settingStmt->execute([
                'key' => $key,
                'val' => $val,
                'type' => $type,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 5. Default tax rates (if tax_rates table exists)
        $hasTaxRates = $pdo->query("SHOW TABLES LIKE 'tax_rates'")->fetchColumn();
        if ($hasTaxRates !== false) {
            $taxStmt = $pdo->prepare(
                'INSERT IGNORE INTO tax_rates (name_ar, name_fr, rate, is_default, is_active, created_at, updated_at)
                 VALUES (:name_ar, :name_fr, :rate, :is_default, 1, :created_at, :updated_at)'
            );
            $defaultTaxes = [
                ['معفى من الضريبة (0%)', 'Exonéré (0%)', '0.00', 1],
                ['ضريبة الضيافة المخفضة (10%)', 'TVA Restauration (10%)', '10.00', 0],
                ['الضريبة القياسية (20%)', 'TVA Standard (20%)', '20.00', 0],
            ];
            foreach ($defaultTaxes as [$ar, $fr, $rate, $isDefault]) {
                $taxStmt->execute([
                    'name_ar' => $ar,
                    'name_fr' => $fr,
                    'rate' => $rate,
                    'is_default' => $isDefault,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // 6. Default preparation stations, inserted only after Phase 4 tables exist.
        $hasKitchenStations = $pdo->query("SHOW TABLES LIKE 'kitchen_stations'")->fetchColumn();
        if ($hasKitchenStations !== false) {
            $stationStmt = $pdo->prepare(
                'INSERT IGNORE INTO kitchen_stations (branch_id, station_key, name_ar, name_fr, sort_order, is_active, created_at, updated_at)
                 SELECT id, :station_key, :name_ar, :name_fr, :sort_order, 1, :created_at, :updated_at
                 FROM branches WHERE code = :branch_code LIMIT 1'
            );
            foreach ([
                ['bar', 'بار القهوة', 'Coffee Bar', 1],
                ['cold_drinks', 'المشروبات الباردة', 'Cold Drinks', 2],
                ['kitchen', 'المطبخ', 'Kitchen', 3],
                ['desserts', 'الحلويات', 'Desserts', 4],
            ] as [$key, $ar, $fr, $sort]) {
                $stationStmt->execute([
                    'station_key' => $key,
                    'name_ar' => $ar,
                    'name_fr' => $fr,
                    'sort_order' => $sort,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'branch_code' => 'MAIN',
                ]);
            }
        }

        // 7. Default units, unit conversions, and default stock location (Phase 5 tables).
        $hasUnits = $pdo->query("SHOW TABLES LIKE 'units'")->fetchColumn();
        if ($hasUnits !== false) {
            $unitStmt = $pdo->prepare(
                'INSERT IGNORE INTO units (code, name_ar, name_fr, symbol, unit_type, is_base, created_at, updated_at)
                 VALUES (:code, :name_ar, :name_fr, :symbol, :unit_type, :is_base, :created_at, :updated_at)'
            );
            foreach ([
                ['g', 'غرام', 'Gramme', 'g', 'weight', 1],
                ['kg', 'كيلوغرام', 'Kilogramme', 'kg', 'weight', 0],
                ['ml', 'ملليلتر', 'Millilitre', 'ml', 'volume', 1],
                ['l', 'لتر', 'Litre', 'L', 'volume', 0],
                ['unit', 'وحدة / قطعة', 'Unité / Pièce', 'u', 'count', 1],
            ] as [$code, $ar, $fr, $sym, $type, $isBase]) {
                $unitStmt->execute([
                    'code' => $code,
                    'name_ar' => $ar,
                    'name_fr' => $fr,
                    'symbol' => $sym,
                    'unit_type' => $type,
                    'is_base' => $isBase,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $unitIds = [];
            foreach ($pdo->query('SELECT id, code FROM units')->fetchAll(PDO::FETCH_ASSOC) as $u) {
                $unitIds[(string) $u['code']] = (int) $u['id'];
            }

            $convStmt = $pdo->prepare(
                'INSERT IGNORE INTO unit_conversions (from_unit_id, to_unit_id, factor, created_at, updated_at)
                 VALUES (:from_id, :to_id, :factor, :created_at, :updated_at)'
            );
            foreach ([
                ['kg', 'g', '1000.000000'],
                ['g', 'kg', '0.001000'],
                ['l', 'ml', '1000.000000'],
                ['ml', 'l', '0.001000'],
            ] as [$fromCode, $toCode, $factor]) {
                if (isset($unitIds[$fromCode], $unitIds[$toCode])) {
                    $convStmt->execute([
                        'from_id' => $unitIds[$fromCode],
                        'to_id' => $unitIds[$toCode],
                        'factor' => $factor,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        $hasStockLocations = $pdo->query("SHOW TABLES LIKE 'stock_locations'")->fetchColumn();
        if ($hasStockLocations !== false) {
            $locStmt = $pdo->prepare(
                'INSERT IGNORE INTO stock_locations (branch_id, code, name_ar, name_fr, is_default, is_active, created_at, updated_at)
                 SELECT id, :code, :name_ar, :name_fr, 1, 1, :created_at, :updated_at
                 FROM branches WHERE code = :branch_code LIMIT 1'
            );
            $locStmt->execute([
                'code' => 'MAIN_STORE',
                'name_ar' => 'المخزن الرئيسي',
                'name_fr' => 'Magasin Principal',
                'created_at' => $now,
                'updated_at' => $now,
                'branch_code' => 'MAIN',
            ]);
        }
    }
}
