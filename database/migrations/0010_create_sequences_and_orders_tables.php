<?php

declare(strict_types=1);

use Core\MigrationInterface;

return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS sequences (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                branch_id BIGINT UNSIGNED NOT NULL,
                seq_key VARCHAR(40) NOT NULL,
                seq_date DATE NOT NULL,
                last_value INT UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_seq_branch_key_date (branch_id, seq_key, seq_date),
                INDEX idx_seq_branch (branch_id),
                CONSTRAINT fk_seq_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS orders (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                order_number VARCHAR(50) NOT NULL UNIQUE,
                client_request_uuid CHAR(36) NULL UNIQUE,
                branch_id BIGINT UNSIGNED NOT NULL,
                customer_id BIGINT UNSIGNED NULL,
                table_id BIGINT UNSIGNED NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                approved_by BIGINT UNSIGNED NULL,
                order_type VARCHAR(30) NOT NULL,
                status VARCHAR(30) NOT NULL DEFAULT 'open',
                payment_status VARCHAR(30) NOT NULL DEFAULT 'unpaid',
                tax_mode_snapshot VARCHAR(20) NOT NULL DEFAULT 'inclusive',
                subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                discount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                notes TEXT NULL,
                confirmed_at DATETIME NULL,
                completed_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_orders_branch_created (branch_id, created_at),
                INDEX idx_orders_status (status),
                INDEX idx_orders_payment_status (payment_status),
                INDEX idx_orders_table (table_id, status),
                INDEX idx_orders_customer (customer_id),
                INDEX idx_orders_user (user_id),
                INDEX idx_orders_approved_by (approved_by),
                CONSTRAINT fk_orders_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT,
                CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
                CONSTRAINT fk_orders_table FOREIGN KEY (table_id) REFERENCES dining_tables(id) ON DELETE RESTRICT,
                CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
                CONSTRAINT fk_orders_approved_by FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS order_items (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                order_id BIGINT UNSIGNED NOT NULL,
                product_id BIGINT UNSIGNED NOT NULL,
                variant_id BIGINT UNSIGNED NOT NULL,
                product_name_snapshot VARCHAR(150) NOT NULL,
                variant_name_snapshot VARCHAR(100) NOT NULL,
                station_type_snapshot VARCHAR(30) NOT NULL DEFAULT 'bar',
                quantity DECIMAL(14,3) NOT NULL,
                unit_price DECIMAL(12,2) NOT NULL,
                unit_cost DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
                discount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                tax_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                tax_mode VARCHAR(20) NOT NULL DEFAULT 'inclusive',
                tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                total DECIMAL(12,2) NOT NULL,
                notes TEXT NULL,
                status VARCHAR(30) NOT NULL DEFAULT 'pending',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_oi_order (order_id),
                INDEX idx_oi_product (product_id),
                INDEX idx_oi_variant (variant_id),
                INDEX idx_oi_status (status),
                CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE RESTRICT,
                CONSTRAINT fk_oi_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
                CONSTRAINT fk_oi_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS order_item_addons (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                order_item_id BIGINT UNSIGNED NOT NULL,
                addon_id BIGINT UNSIGNED NOT NULL,
                addon_name_snapshot VARCHAR(150) NOT NULL,
                price DECIMAL(12,2) NOT NULL,
                quantity DECIMAL(14,3) NOT NULL DEFAULT 1.000,
                total DECIMAL(12,2) NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_oia_item (order_item_id),
                INDEX idx_oia_addon (addon_id),
                CONSTRAINT fk_oia_item FOREIGN KEY (order_item_id) REFERENCES order_items(id) ON DELETE RESTRICT,
                CONSTRAINT fk_oia_addon FOREIGN KEY (addon_id) REFERENCES addons(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS order_status_history (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                order_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NULL,
                from_status VARCHAR(30) NULL,
                to_status VARCHAR(30) NOT NULL,
                notes VARCHAR(255) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_osh_order (order_id),
                INDEX idx_osh_user (user_id),
                CONSTRAINT fk_osh_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE RESTRICT,
                CONSTRAINT fk_osh_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS order_cancellations (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                order_id BIGINT UNSIGNED NOT NULL UNIQUE,
                user_id BIGINT UNSIGNED NOT NULL,
                approved_by BIGINT UNSIGNED NULL,
                was_paid TINYINT(1) NOT NULL DEFAULT 0,
                reason VARCHAR(500) NOT NULL,
                cancelled_at DATETIME NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_oc_user (user_id),
                INDEX idx_oc_approved_by (approved_by),
                CONSTRAINT fk_oc_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE RESTRICT,
                CONSTRAINT fk_oc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
                CONSTRAINT fk_oc_approved_by FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec('DROP TABLE IF EXISTS order_cancellations');
        $pdo->exec('DROP TABLE IF EXISTS order_status_history');
        $pdo->exec('DROP TABLE IF EXISTS order_item_addons');
        $pdo->exec('DROP TABLE IF EXISTS order_items');
        $pdo->exec('DROP TABLE IF EXISTS orders');
        $pdo->exec('DROP TABLE IF EXISTS sequences');
    }
};
