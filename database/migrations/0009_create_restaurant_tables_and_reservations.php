<?php

declare(strict_types=1);

use Core\MigrationInterface;

return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS customers (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                branch_id BIGINT UNSIGNED NULL,
                name VARCHAR(150) NOT NULL,
                phone VARCHAR(30) NULL UNIQUE,
                email VARCHAR(150) NULL,
                loyalty_points INT NOT NULL DEFAULT 0,
                total_spent DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                notes TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                deleted_at DATETIME NULL,
                INDEX idx_customers_branch (branch_id),
                INDEX idx_customers_name (name),
                CONSTRAINT fk_customers_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS dining_areas (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                branch_id BIGINT UNSIGNED NOT NULL,
                name_ar VARCHAR(100) NOT NULL,
                name_fr VARCHAR(100) NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_area_branch_name (branch_id, name_ar),
                INDEX idx_areas_branch (branch_id),
                CONSTRAINT fk_areas_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS dining_tables (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                area_id BIGINT UNSIGNED NOT NULL,
                table_number VARCHAR(30) NOT NULL,
                capacity SMALLINT UNSIGNED NOT NULL DEFAULT 2,
                status VARCHAR(20) NOT NULL DEFAULT 'available',
                occupied_since DATETIME NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_area_table_number (area_id, table_number),
                INDEX idx_tables_area (area_id),
                INDEX idx_tables_status (status),
                CONSTRAINT fk_tables_area FOREIGN KEY (area_id) REFERENCES dining_areas(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS reservations (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                branch_id BIGINT UNSIGNED NOT NULL,
                customer_id BIGINT UNSIGNED NOT NULL,
                table_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                reservation_start DATETIME NOT NULL,
                duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 90,
                reservation_end DATETIME NOT NULL,
                guests_count SMALLINT UNSIGNED NOT NULL DEFAULT 2,
                status VARCHAR(30) NOT NULL DEFAULT 'pending',
                notes TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_res_table_window (table_id, reservation_start, reservation_end),
                INDEX idx_res_branch_start (branch_id, reservation_start),
                INDEX idx_res_status (status),
                INDEX idx_res_customer (customer_id),
                INDEX idx_res_user (user_id),
                CONSTRAINT fk_res_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT,
                CONSTRAINT fk_res_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
                CONSTRAINT fk_res_table FOREIGN KEY (table_id) REFERENCES dining_tables(id) ON DELETE RESTRICT,
                CONSTRAINT fk_res_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec('DROP TABLE IF EXISTS reservations');
        $pdo->exec('DROP TABLE IF EXISTS dining_tables');
        $pdo->exec('DROP TABLE IF EXISTS dining_areas');
        $pdo->exec('DROP TABLE IF EXISTS customers');
    }
};
