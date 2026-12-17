<?php

declare(strict_types=1);

use Core\MigrationInterface;

return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS recipes (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                product_id BIGINT UNSIGNED NULL,
                variant_id BIGINT UNSIGNED NULL UNIQUE,
                addon_id BIGINT UNSIGNED NULL UNIQUE,
                code VARCHAR(60) NOT NULL UNIQUE,
                name_ar VARCHAR(150) NOT NULL,
                name_fr VARCHAR(150) NOT NULL,
                yield_quantity DECIMAL(14,3) NOT NULL DEFAULT 1.000,
                yield_unit_id BIGINT UNSIGNED NOT NULL,
                is_sub_recipe TINYINT(1) NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                notes TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                deleted_at DATETIME NULL,
                INDEX idx_recipes_product (product_id),
                INDEX idx_recipes_yield_unit (yield_unit_id),
                INDEX idx_recipes_sub (is_sub_recipe),
                CONSTRAINT fk_recipes_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
                CONSTRAINT fk_recipes_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE RESTRICT,
                CONSTRAINT fk_recipes_addon FOREIGN KEY (addon_id) REFERENCES addons(id) ON DELETE RESTRICT,
                CONSTRAINT fk_recipes_yield_unit FOREIGN KEY (yield_unit_id) REFERENCES units(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS recipe_items (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                recipe_id BIGINT UNSIGNED NOT NULL,
                inventory_item_id BIGINT UNSIGNED NULL,
                sub_recipe_id BIGINT UNSIGNED NULL,
                quantity DECIMAL(14,3) NOT NULL,
                unit_id BIGINT UNSIGNED NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_ri_recipe (recipe_id),
                INDEX idx_ri_inv_item (inventory_item_id),
                INDEX idx_ri_sub_recipe (sub_recipe_id),
                INDEX idx_ri_unit (unit_id),
                CONSTRAINT fk_ri_recipe FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE RESTRICT,
                CONSTRAINT fk_ri_inv_item FOREIGN KEY (inventory_item_id) REFERENCES inventory_items(id) ON DELETE RESTRICT,
                CONSTRAINT fk_ri_sub_recipe FOREIGN KEY (sub_recipe_id) REFERENCES recipes(id) ON DELETE RESTRICT,
                CONSTRAINT fk_ri_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            'ALTER TABLE products
                ADD COLUMN direct_inventory_item_id BIGINT UNSIGNED NULL AFTER station_type,
                ADD INDEX idx_products_direct_inv (direct_inventory_item_id),
                ADD CONSTRAINT fk_products_direct_inv FOREIGN KEY (direct_inventory_item_id) REFERENCES inventory_items(id) ON DELETE RESTRICT'
        );

        $pdo->exec(
            'ALTER TABLE order_items
                ADD COLUMN cogs_snapshot DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER unit_cost'
        );
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec('ALTER TABLE order_items DROP COLUMN cogs_snapshot');
        $pdo->exec('ALTER TABLE products DROP FOREIGN KEY fk_products_direct_inv, DROP INDEX idx_products_direct_inv, DROP COLUMN direct_inventory_item_id');
        $pdo->exec('DROP TABLE IF EXISTS recipe_items');
        $pdo->exec('DROP TABLE IF EXISTS recipes');
    }
};
