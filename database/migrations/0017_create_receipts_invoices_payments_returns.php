<?php

declare(strict_types=1);

use Core\MigrationInterface;

return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS goods_receipts (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                receipt_number VARCHAR(50) NOT NULL UNIQUE,
                purchase_order_id BIGINT UNSIGNED NULL,
                supplier_id BIGINT UNSIGNED NOT NULL,
                branch_id BIGINT UNSIGNED NOT NULL,
                location_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                received_at DATETIME NOT NULL,
                notes VARCHAR(500) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_gr_po (purchase_order_id),
                INDEX idx_gr_supplier (supplier_id),
                INDEX idx_gr_branch (branch_id),
                INDEX idx_gr_location (location_id),
                INDEX idx_gr_received_at (received_at),
                CONSTRAINT fk_gr_po FOREIGN KEY (purchase_order_id) REFERENCES purchase_orders(id) ON DELETE RESTRICT,
                CONSTRAINT fk_gr_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT,
                CONSTRAINT fk_gr_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT,
                CONSTRAINT fk_gr_location FOREIGN KEY (location_id) REFERENCES stock_locations(id) ON DELETE RESTRICT,
                CONSTRAINT fk_gr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS goods_receipt_items (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                goods_receipt_id BIGINT UNSIGNED NOT NULL,
                purchase_order_item_id BIGINT UNSIGNED NULL,
                inventory_item_id BIGINT UNSIGNED NOT NULL,
                unit_id BIGINT UNSIGNED NOT NULL,
                quantity_received DECIMAL(14,3) NOT NULL,
                base_quantity DECIMAL(14,3) NOT NULL,
                unit_cost DECIMAL(14,4) NOT NULL,
                batch_code VARCHAR(80) NULL,
                expiry_date DATE NULL,
                stock_movement_id BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_gri_receipt (goods_receipt_id),
                INDEX idx_gri_poi (purchase_order_item_id),
                INDEX idx_gri_item (inventory_item_id),
                INDEX idx_gri_movement (stock_movement_id),
                CONSTRAINT fk_gri_receipt FOREIGN KEY (goods_receipt_id) REFERENCES goods_receipts(id) ON DELETE RESTRICT,
                CONSTRAINT fk_gri_poi FOREIGN KEY (purchase_order_item_id) REFERENCES purchase_order_items(id) ON DELETE RESTRICT,
                CONSTRAINT fk_gri_item FOREIGN KEY (inventory_item_id) REFERENCES inventory_items(id) ON DELETE RESTRICT,
                CONSTRAINT fk_gri_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE RESTRICT,
                CONSTRAINT fk_gri_movement FOREIGN KEY (stock_movement_id) REFERENCES stock_movements(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS supplier_invoices (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                invoice_number VARCHAR(60) NOT NULL UNIQUE,
                supplier_reference VARCHAR(80) NULL,
                branch_id BIGINT UNSIGNED NOT NULL,
                supplier_id BIGINT UNSIGNED NOT NULL,
                purchase_order_id BIGINT UNSIGNED NULL,
                goods_receipt_id BIGINT UNSIGNED NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                status VARCHAR(30) NOT NULL DEFAULT 'unpaid',
                invoice_date DATE NOT NULL,
                due_date DATE NULL,
                subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                credited_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                notes VARCHAR(500) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_si_branch (branch_id),
                INDEX idx_si_supplier (supplier_id),
                INDEX idx_si_po (purchase_order_id),
                INDEX idx_si_gr (goods_receipt_id),
                INDEX idx_si_status_due (status, due_date),
                CONSTRAINT fk_si_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT,
                CONSTRAINT fk_si_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT,
                CONSTRAINT fk_si_po FOREIGN KEY (purchase_order_id) REFERENCES purchase_orders(id) ON DELETE RESTRICT,
                CONSTRAINT fk_si_gr FOREIGN KEY (goods_receipt_id) REFERENCES goods_receipts(id) ON DELETE RESTRICT,
                CONSTRAINT fk_si_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS supplier_payments (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                payment_number VARCHAR(50) NOT NULL UNIQUE,
                client_request_uuid VARCHAR(64) NULL UNIQUE,
                branch_id BIGINT UNSIGNED NOT NULL,
                supplier_id BIGINT UNSIGNED NOT NULL,
                supplier_invoice_id BIGINT UNSIGNED NOT NULL,
                reverses_id BIGINT UNSIGNED NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                payment_method VARCHAR(30) NOT NULL,
                amount DECIMAL(12,2) NOT NULL,
                status VARCHAR(30) NOT NULL DEFAULT 'completed',
                reference VARCHAR(120) NULL,
                notes VARCHAR(255) NULL,
                paid_at DATETIME NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_sp_branch (branch_id),
                INDEX idx_sp_supplier (supplier_id),
                INDEX idx_sp_invoice (supplier_invoice_id),
                INDEX idx_sp_reverses (reverses_id),
                INDEX idx_sp_paid_at (paid_at),
                CONSTRAINT fk_sp_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT,
                CONSTRAINT fk_sp_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT,
                CONSTRAINT fk_sp_invoice FOREIGN KEY (supplier_invoice_id) REFERENCES supplier_invoices(id) ON DELETE RESTRICT,
                CONSTRAINT fk_sp_reverses FOREIGN KEY (reverses_id) REFERENCES supplier_payments(id) ON DELETE RESTRICT,
                CONSTRAINT fk_sp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS purchase_returns (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                return_number VARCHAR(50) NOT NULL UNIQUE,
                branch_id BIGINT UNSIGNED NOT NULL,
                supplier_id BIGINT UNSIGNED NOT NULL,
                purchase_order_id BIGINT UNSIGNED NULL,
                supplier_invoice_id BIGINT UNSIGNED NULL,
                location_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                status VARCHAR(30) NOT NULL DEFAULT 'completed',
                return_date DATE NOT NULL,
                total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                reason VARCHAR(255) NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_pr_branch (branch_id),
                INDEX idx_pr_supplier (supplier_id),
                INDEX idx_pr_po (purchase_order_id),
                INDEX idx_pr_invoice (supplier_invoice_id),
                INDEX idx_pr_location (location_id),
                CONSTRAINT fk_pr_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT,
                CONSTRAINT fk_pr_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT,
                CONSTRAINT fk_pr_po FOREIGN KEY (purchase_order_id) REFERENCES purchase_orders(id) ON DELETE RESTRICT,
                CONSTRAINT fk_pr_invoice FOREIGN KEY (supplier_invoice_id) REFERENCES supplier_invoices(id) ON DELETE RESTRICT,
                CONSTRAINT fk_pr_location FOREIGN KEY (location_id) REFERENCES stock_locations(id) ON DELETE RESTRICT,
                CONSTRAINT fk_pr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS purchase_return_items (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                purchase_return_id BIGINT UNSIGNED NOT NULL,
                inventory_item_id BIGINT UNSIGNED NOT NULL,
                unit_id BIGINT UNSIGNED NOT NULL,
                quantity DECIMAL(14,3) NOT NULL,
                base_quantity DECIMAL(14,3) NOT NULL,
                unit_cost DECIMAL(14,4) NOT NULL,
                line_total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                stock_movement_id BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_pri_return (purchase_return_id),
                INDEX idx_pri_item (inventory_item_id),
                INDEX idx_pri_movement (stock_movement_id),
                CONSTRAINT fk_pri_return FOREIGN KEY (purchase_return_id) REFERENCES purchase_returns(id) ON DELETE RESTRICT,
                CONSTRAINT fk_pri_item FOREIGN KEY (inventory_item_id) REFERENCES inventory_items(id) ON DELETE RESTRICT,
                CONSTRAINT fk_pri_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE RESTRICT,
                CONSTRAINT fk_pri_movement FOREIGN KEY (stock_movement_id) REFERENCES stock_movements(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec('DROP TABLE IF EXISTS purchase_return_items');
        $pdo->exec('DROP TABLE IF EXISTS purchase_returns');
        $pdo->exec('DROP TABLE IF EXISTS supplier_payments');
        $pdo->exec('DROP TABLE IF EXISTS supplier_invoices');
        $pdo->exec('DROP TABLE IF EXISTS goods_receipt_items');
        $pdo->exec('DROP TABLE IF EXISTS goods_receipts');
    }
};
