<?php

declare(strict_types=1);

use Core\MigrationInterface;

return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS stocktakes (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                stocktake_number VARCHAR(50) NOT NULL UNIQUE,
                branch_id BIGINT UNSIGNED NOT NULL,
                location_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                approved_by BIGINT UNSIGNED NULL,
                status VARCHAR(30) NOT NULL DEFAULT 'draft',
                notes VARCHAR(500) NULL,
                started_at DATETIME NOT NULL,
                approved_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_st_branch (branch_id),
                INDEX idx_st_location (location_id),
                INDEX idx_st_status (status),
                INDEX idx_st_user (user_id),
                INDEX idx_st_approved_by (approved_by),
                CONSTRAINT fk_st_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT,
                CONSTRAINT fk_st_location FOREIGN KEY (location_id) REFERENCES stock_locations(id) ON DELETE RESTRICT,
                CONSTRAINT fk_st_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
                CONSTRAINT fk_st_approved_by FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS stocktake_items (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                stocktake_id BIGINT UNSIGNED NOT NULL,
                item_id BIGINT UNSIGNED NOT NULL,
                theoretical_quantity DECIMAL(14,3) NOT NULL DEFAULT 0.000,
                counted_quantity DECIMAL(14,3) NOT NULL DEFAULT 0.000,
                variance_quantity DECIMAL(14,3) NOT NULL DEFAULT 0.000,
                unit_cost DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
                notes VARCHAR(255) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_sti_stocktake_item (stocktake_id, item_id),
                INDEX idx_sti_stocktake (stocktake_id),
                INDEX idx_sti_item (item_id),
                CONSTRAINT fk_sti_stocktake FOREIGN KEY (stocktake_id) REFERENCES stocktakes(id) ON DELETE RESTRICT,
                CONSTRAINT fk_sti_item FOREIGN KEY (item_id) REFERENCES inventory_items(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec('DROP TABLE IF EXISTS stocktake_items');
        $pdo->exec('DROP TABLE IF EXISTS stocktakes');
    }
};
