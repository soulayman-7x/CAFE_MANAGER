<?php

declare(strict_types=1);

use Core\MigrationInterface;

return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS invoices (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                invoice_number VARCHAR(60) NOT NULL UNIQUE,
                order_id BIGINT UNSIGNED NOT NULL,
                branch_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                customer_id BIGINT UNSIGNED NULL,
                split_label VARCHAR(50) NULL,
                subtotal DECIMAL(12,2) NOT NULL,
                discount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                total DECIMAL(12,2) NOT NULL,
                paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                status VARCHAR(30) NOT NULL DEFAULT 'issued',
                issued_at DATETIME NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_inv_order (order_id),
                INDEX idx_inv_branch_issued (branch_id, issued_at),
                INDEX idx_inv_user (user_id),
                INDEX idx_inv_customer (customer_id),
                CONSTRAINT fk_inv_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE RESTRICT,
                CONSTRAINT fk_inv_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT,
                CONSTRAINT fk_inv_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
                CONSTRAINT fk_inv_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS payments (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                order_id BIGINT UNSIGNED NOT NULL,
                invoice_id BIGINT UNSIGNED NULL,
                reverses_id BIGINT UNSIGNED NULL,
                client_request_uuid CHAR(36) NULL UNIQUE,
                branch_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                cash_session_id BIGINT UNSIGNED NULL,
                payment_method VARCHAR(30) NOT NULL,
                amount DECIMAL(12,2) NOT NULL,
                tendered_amount DECIMAL(12,2) NULL,
                change_amount DECIMAL(12,2) NULL,
                status VARCHAR(30) NOT NULL DEFAULT 'completed',
                reference VARCHAR(120) NULL,
                paid_at DATETIME NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_pay_order (order_id),
                INDEX idx_pay_invoice (invoice_id),
                INDEX idx_pay_reverses (reverses_id),
                INDEX idx_pay_branch_paid (branch_id, paid_at),
                INDEX idx_pay_user (user_id),
                INDEX idx_pay_session (cash_session_id),
                CONSTRAINT fk_pay_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE RESTRICT,
                CONSTRAINT fk_pay_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE RESTRICT,
                CONSTRAINT fk_pay_reverses FOREIGN KEY (reverses_id) REFERENCES payments(id) ON DELETE RESTRICT,
                CONSTRAINT fk_pay_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT,
                CONSTRAINT fk_pay_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS invoice_prints (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                invoice_id BIGINT UNSIGNED NOT NULL,
                order_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                print_type VARCHAR(20) NOT NULL DEFAULT 'original',
                reason VARCHAR(255) NULL,
                printed_at DATETIME NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_ip_invoice (invoice_id),
                INDEX idx_ip_order (order_id),
                INDEX idx_ip_user (user_id),
                CONSTRAINT fk_ip_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE RESTRICT,
                CONSTRAINT fk_ip_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE RESTRICT,
                CONSTRAINT fk_ip_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec('DROP TABLE IF EXISTS invoice_prints');
        $pdo->exec('DROP TABLE IF EXISTS payments');
        $pdo->exec('DROP TABLE IF EXISTS invoices');
    }
};
