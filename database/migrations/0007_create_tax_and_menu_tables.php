<?php

declare(strict_types=1);

use Core\MigrationInterface;

return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS tax_rates (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name_ar VARCHAR(100) NOT NULL,
                name_fr VARCHAR(100) NOT NULL,
                rate DECIMAL(5,2) NOT NULL,
                is_default TINYINT(1) NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_tax_rates_rate (rate, name_fr),
                INDEX idx_tax_rates_active (is_active)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS categories (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                parent_id BIGINT UNSIGNED NULL,
                name_ar VARCHAR(120) NOT NULL,
                name_fr VARCHAR(120) NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                deleted_at DATETIME NULL,
                INDEX idx_categories_parent (parent_id),
                INDEX idx_categories_sort (is_active, sort_order),
                CONSTRAINT fk_categories_parent FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS products (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                category_id BIGINT UNSIGNED NOT NULL,
                tax_rate_id BIGINT UNSIGNED NULL,
                name_ar VARCHAR(150) NOT NULL,
                name_fr VARCHAR(150) NOT NULL,
                description_ar TEXT NULL,
                description_fr TEXT NULL,
                product_type VARCHAR(30) NOT NULL DEFAULT 'drink',
                station_type VARCHAR(30) NOT NULL DEFAULT 'bar',
                image VARCHAR(255) NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                deleted_at DATETIME NULL,
                INDEX idx_products_category (category_id),
                INDEX idx_products_tax (tax_rate_id),
                INDEX idx_products_type (product_type),
                INDEX idx_products_active (is_active),
                CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
                CONSTRAINT fk_products_tax FOREIGN KEY (tax_rate_id) REFERENCES tax_rates(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS product_variants (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                product_id BIGINT UNSIGNED NOT NULL,
                name_ar VARCHAR(100) NOT NULL,
                name_fr VARCHAR(100) NOT NULL,
                sku VARCHAR(80) NOT NULL UNIQUE,
                price DECIMAL(12,2) NOT NULL,
                cost_price DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
                tax_rate_id BIGINT UNSIGNED NULL,
                sort_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                deleted_at DATETIME NULL,
                INDEX idx_pv_product (product_id),
                INDEX idx_pv_tax (tax_rate_id),
                INDEX idx_pv_active (is_active),
                CONSTRAINT fk_pv_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
                CONSTRAINT fk_pv_tax FOREIGN KEY (tax_rate_id) REFERENCES tax_rates(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec('DROP TABLE IF EXISTS product_variants');
        $pdo->exec('DROP TABLE IF EXISTS products');
        $pdo->exec('DROP TABLE IF EXISTS categories');
        $pdo->exec('DROP TABLE IF EXISTS tax_rates');
    }
};
