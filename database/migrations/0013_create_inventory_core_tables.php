<?php

declare(strict_types=1);

use Core\MigrationInterface;

return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS units (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                code VARCHAR(20) NOT NULL UNIQUE,
                name_ar VARCHAR(80) NOT NULL,
                name_fr VARCHAR(80) NOT NULL,
                symbol VARCHAR(20) NOT NULL,
                unit_type VARCHAR(30) NOT NULL,
                is_base TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_units_type (unit_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS unit_conversions (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                from_unit_id BIGINT UNSIGNED NOT NULL,
                to_unit_id BIGINT UNSIGNED NOT NULL,
                factor DECIMAL(18,6) NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_uc_pair (from_unit_id, to_unit_id),
                INDEX idx_uc_from (from_unit_id),
                INDEX idx_uc_to (to_unit_id),
                CONSTRAINT fk_uc_from FOREIGN KEY (from_unit_id) REFERENCES units(id) ON DELETE RESTRICT,
                CONSTRAINT fk_uc_to FOREIGN KEY (to_unit_id) REFERENCES units(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS inventory_items (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                branch_id BIGINT UNSIGNED NOT NULL,
                sku VARCHAR(80) NOT NULL UNIQUE,
                name_ar VARCHAR(150) NOT NULL,
                name_fr VARCHAR(150) NOT NULL,
                item_type VARCHAR(30) NOT NULL DEFAULT 'raw',
                base_unit_id BIGINT UNSIGNED NOT NULL,
                minimum_stock DECIMAL(14,3) NOT NULL DEFAULT 0.000,
                weighted_cost DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
                track_batches TINYINT(1) NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                deleted_at DATETIME NULL,
                INDEX idx_inv_items_branch (branch_id),
                INDEX idx_inv_items_type (item_type),
                INDEX idx_inv_items_unit (base_unit_id),
                INDEX idx_inv_items_active (is_active),
                CONSTRAINT fk_inv_items_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT,
                CONSTRAINT fk_inv_items_unit FOREIGN KEY (base_unit_id) REFERENCES units(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS stock_locations (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                branch_id BIGINT UNSIGNED NOT NULL,
                code VARCHAR(40) NOT NULL,
                name_ar VARCHAR(120) NOT NULL,
                name_fr VARCHAR(120) NOT NULL,
                is_default TINYINT(1) NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_sl_branch_code (branch_id, code),
                INDEX idx_sl_branch (branch_id),
                CONSTRAINT fk_sl_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS stock_balances (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                item_id BIGINT UNSIGNED NOT NULL,
                location_id BIGINT UNSIGNED NOT NULL,
                quantity DECIMAL(14,3) NOT NULL DEFAULT 0.000,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_sb_item_location (item_id, location_id),
                INDEX idx_sb_item (item_id),
                INDEX idx_sb_location (location_id),
                CONSTRAINT fk_sb_item FOREIGN KEY (item_id) REFERENCES inventory_items(id) ON DELETE RESTRICT,
                CONSTRAINT fk_sb_location FOREIGN KEY (location_id) REFERENCES stock_locations(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS inventory_batches (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                item_id BIGINT UNSIGNED NOT NULL,
                location_id BIGINT UNSIGNED NOT NULL,
                batch_code VARCHAR(80) NOT NULL,
                expiry_date DATE NULL,
                initial_quantity DECIMAL(14,3) NOT NULL,
                remaining_quantity DECIMAL(14,3) NOT NULL,
                unit_cost DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
                received_at DATETIME NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_ib_item_loc_exp (item_id, location_id, expiry_date),
                INDEX idx_ib_expiry (expiry_date),
                INDEX idx_ib_location (location_id),
                CONSTRAINT fk_ib_item FOREIGN KEY (item_id) REFERENCES inventory_items(id) ON DELETE RESTRICT,
                CONSTRAINT fk_ib_location FOREIGN KEY (location_id) REFERENCES stock_locations(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS stock_movements (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                branch_id BIGINT UNSIGNED NOT NULL,
                item_id BIGINT UNSIGNED NOT NULL,
                location_id BIGINT UNSIGNED NOT NULL,
                batch_id BIGINT UNSIGNED NULL,
                reverses_id BIGINT UNSIGNED NULL,
                movement_type VARCHAR(30) NOT NULL,
                quantity DECIMAL(14,3) NOT NULL,
                unit_cost DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
                total_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                reason VARCHAR(255) NULL,
                reference_type VARCHAR(60) NULL,
                reference_id BIGINT UNSIGNED NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_sm_branch_created (branch_id, created_at),
                INDEX idx_sm_item_loc (item_id, location_id),
                INDEX idx_sm_batch (batch_id),
                INDEX idx_sm_reverses (reverses_id),
                INDEX idx_sm_reference (reference_type, reference_id),
                INDEX idx_sm_type (movement_type),
                INDEX idx_sm_user (user_id),
                CONSTRAINT fk_sm_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT,
                CONSTRAINT fk_sm_item FOREIGN KEY (item_id) REFERENCES inventory_items(id) ON DELETE RESTRICT,
                CONSTRAINT fk_sm_location FOREIGN KEY (location_id) REFERENCES stock_locations(id) ON DELETE RESTRICT,
                CONSTRAINT fk_sm_batch FOREIGN KEY (batch_id) REFERENCES inventory_batches(id) ON DELETE RESTRICT,
                CONSTRAINT fk_sm_reverses FOREIGN KEY (reverses_id) REFERENCES stock_movements(id) ON DELETE RESTRICT,
                CONSTRAINT fk_sm_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec('DROP TABLE IF EXISTS stock_movements');
        $pdo->exec('DROP TABLE IF EXISTS inventory_batches');
        $pdo->exec('DROP TABLE IF EXISTS stock_balances');
        $pdo->exec('DROP TABLE IF EXISTS stock_locations');
        $pdo->exec('DROP TABLE IF EXISTS inventory_items');
        $pdo->exec('DROP TABLE IF EXISTS unit_conversions');
        $pdo->exec('DROP TABLE IF EXISTS units');
    }
};
