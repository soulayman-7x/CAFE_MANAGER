<?php

declare(strict_types=1);

use Core\MigrationInterface;

return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS addon_groups (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name_ar VARCHAR(120) NOT NULL,
                name_fr VARCHAR(120) NOT NULL,
                min_select SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                max_select SMALLINT UNSIGNED NOT NULL DEFAULT 1,
                is_required TINYINT(1) NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                deleted_at DATETIME NULL,
                INDEX idx_addon_groups_active (is_active)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS addons (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name_ar VARCHAR(120) NOT NULL,
                name_fr VARCHAR(120) NOT NULL,
                price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                deleted_at DATETIME NULL,
                INDEX idx_addons_active (is_active)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS product_addon_groups (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                product_id BIGINT UNSIGNED NOT NULL,
                addon_group_id BIGINT UNSIGNED NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_product_addon_group (product_id, addon_group_id),
                INDEX idx_pag_product (product_id),
                INDEX idx_pag_group (addon_group_id),
                CONSTRAINT fk_pag_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
                CONSTRAINT fk_pag_group FOREIGN KEY (addon_group_id) REFERENCES addon_groups(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS product_addon_items (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                addon_group_id BIGINT UNSIGNED NOT NULL,
                addon_id BIGINT UNSIGNED NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_addon_group_item (addon_group_id, addon_id),
                INDEX idx_pai_group (addon_group_id),
                INDEX idx_pai_addon (addon_id),
                CONSTRAINT fk_pai_group FOREIGN KEY (addon_group_id) REFERENCES addon_groups(id) ON DELETE RESTRICT,
                CONSTRAINT fk_pai_addon FOREIGN KEY (addon_id) REFERENCES addons(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec('DROP TABLE IF EXISTS product_addon_items');
        $pdo->exec('DROP TABLE IF EXISTS product_addon_groups');
        $pdo->exec('DROP TABLE IF EXISTS addons');
        $pdo->exec('DROP TABLE IF EXISTS addon_groups');
    }
};
