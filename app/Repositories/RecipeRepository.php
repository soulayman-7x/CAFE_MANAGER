<?php

declare(strict_types=1);

namespace App\Repositories;

use Core\Database;

final class RecipeRepository
{
    public function __construct(
        private readonly Database $db,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listRecipes(bool $activeOnly = false): array
    {
        $sql = 'SELECT r.id, r.product_id, r.variant_id, r.addon_id, r.code, r.name_ar, r.name_fr,
                       r.yield_quantity, r.yield_unit_id, r.is_sub_recipe, r.is_active, r.notes,
                       yu.code AS yield_unit_code, yu.symbol AS yield_unit_symbol,
                       p.name_ar AS product_name_ar, p.name_fr AS product_name_fr,
                       pv.name_ar AS variant_name_ar, pv.name_fr AS variant_name_fr, pv.sku AS variant_sku, pv.price AS variant_price,
                       a.name_ar AS addon_name_ar, a.name_fr AS addon_name_fr
                FROM recipes r
                INNER JOIN units yu ON yu.id = r.yield_unit_id
                LEFT JOIN product_variants pv ON pv.id = r.variant_id
                LEFT JOIN products p ON p.id = COALESCE(r.product_id, pv.product_id)
                LEFT JOIN addons a ON a.id = r.addon_id
                WHERE r.deleted_at IS NULL';

        if ($activeOnly) {
            $sql .= ' AND r.is_active = 1';
        }

        $sql .= ' ORDER BY r.is_sub_recipe DESC, r.id DESC';

        return $this->db->fetchAll($sql);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listSubRecipes(?int $excludeId = null): array
    {
        $sql = 'SELECT r.id, r.code, r.name_ar, r.name_fr, r.yield_quantity, r.yield_unit_id, yu.symbol AS yield_unit_symbol
                FROM recipes r
                INNER JOIN units yu ON yu.id = r.yield_unit_id
                WHERE r.is_sub_recipe = 1 AND r.deleted_at IS NULL AND r.is_active = 1';
        $params = [];
        if ($excludeId !== null) {
            $sql .= ' AND r.id != :exclude_id';
            $params['exclude_id'] = $excludeId;
        }
        $sql .= ' ORDER BY r.id ASC';

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT r.*, yu.code AS yield_unit_code, yu.symbol AS yield_unit_symbol
             FROM recipes r
             INNER JOIN units yu ON yu.id = r.yield_unit_id
             WHERE r.id = :id AND r.deleted_at IS NULL
             LIMIT 1',
            ['id' => $id]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByCode(string $code): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, code FROM recipes WHERE code = :code AND deleted_at IS NULL LIMIT 1',
            ['code' => $code]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByVariantId(int $variantId): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, product_id, variant_id, code, name_ar, name_fr, yield_quantity, yield_unit_id, is_sub_recipe, is_active
             FROM recipes
             WHERE variant_id = :variant_id AND deleted_at IS NULL AND is_active = 1
             LIMIT 1',
            ['variant_id' => $variantId]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByAddonId(int $addonId): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, addon_id, code, name_ar, name_fr, yield_quantity, yield_unit_id, is_sub_recipe, is_active
             FROM recipes
             WHERE addon_id = :addon_id AND deleted_at IS NULL AND is_active = 1
             LIMIT 1',
            ['addon_id' => $addonId]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function itemsForRecipe(int $recipeId): array
    {
        return $this->db->fetchAll(
            'SELECT ri.id, ri.recipe_id, ri.inventory_item_id, ri.sub_recipe_id, ri.quantity, ri.unit_id, ri.sort_order,
                    u.code AS unit_code, u.symbol AS unit_symbol, u.name_ar AS unit_name_ar, u.name_fr AS unit_name_fr,
                    ii.sku AS item_sku, ii.name_ar AS item_name_ar, ii.name_fr AS item_name_fr, ii.base_unit_id AS item_base_unit_id, ii.weighted_cost AS item_weighted_cost,
                    sr.code AS sub_recipe_code, sr.name_ar AS sub_recipe_name_ar, sr.name_fr AS sub_recipe_name_fr,
                    sr.yield_quantity AS sub_yield_quantity, sr.yield_unit_id AS sub_yield_unit_id
             FROM recipe_items ri
             INNER JOIN units u ON u.id = ri.unit_id
             LEFT JOIN inventory_items ii ON ii.id = ri.inventory_item_id
             LEFT JOIN recipes sr ON sr.id = ri.sub_recipe_id
             WHERE ri.recipe_id = :recipe_id
             ORDER BY ri.sort_order ASC, ri.id ASC',
            ['recipe_id' => $recipeId]
        );
    }

    /**
     * Return all active sub-recipe parent -> child edges for cycle validation.
     *
     * @return array<int, array<int, int>>
     */
    public function allSubRecipeEdges(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT ri.recipe_id, ri.sub_recipe_id
             FROM recipe_items ri
             INNER JOIN recipes r ON r.id = ri.recipe_id
             WHERE ri.sub_recipe_id IS NOT NULL AND r.deleted_at IS NULL'
        );

        $edges = [];
        foreach ($rows as $row) {
            $edges[(int) $row['recipe_id']][] = (int) $row['sub_recipe_id'];
        }

        return $edges;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createRecipe(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO recipes (product_id, variant_id, addon_id, code, name_ar, name_fr, yield_quantity, yield_unit_id, is_sub_recipe, is_active, notes, created_at, updated_at)
             VALUES (:product_id, :variant_id, :addon_id, :code, :name_ar, :name_fr, :yield_quantity, :yield_unit_id, :is_sub_recipe, :is_active, :notes, :created_at, :updated_at)',
            [
                'product_id' => $data['product_id'],
                'variant_id' => $data['variant_id'],
                'addon_id' => $data['addon_id'],
                'code' => $data['code'],
                'name_ar' => $data['name_ar'],
                'name_fr' => $data['name_fr'],
                'yield_quantity' => $data['yield_quantity'],
                'yield_unit_id' => $data['yield_unit_id'],
                'is_sub_recipe' => $data['is_sub_recipe'],
                'is_active' => $data['is_active'],
                'notes' => $data['notes'],
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateRecipe(int $id, array $data): void
    {
        $this->db->execute(
            'UPDATE recipes
             SET product_id = :product_id,
                 variant_id = :variant_id,
                 addon_id = :addon_id,
                 code = :code,
                 name_ar = :name_ar,
                 name_fr = :name_fr,
                 yield_quantity = :yield_quantity,
                 yield_unit_id = :yield_unit_id,
                 is_sub_recipe = :is_sub_recipe,
                 is_active = :is_active,
                 notes = :notes,
                 updated_at = :updated_at
             WHERE id = :id',
            [
                'id' => $id,
                'product_id' => $data['product_id'],
                'variant_id' => $data['variant_id'],
                'addon_id' => $data['addon_id'],
                'code' => $data['code'],
                'name_ar' => $data['name_ar'],
                'name_fr' => $data['name_fr'],
                'yield_quantity' => $data['yield_quantity'],
                'yield_unit_id' => $data['yield_unit_id'],
                'is_sub_recipe' => $data['is_sub_recipe'],
                'is_active' => $data['is_active'],
                'notes' => $data['notes'],
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    /**
     * @param array<int, array<string, mixed>> $items
     */
    public function replaceRecipeItems(int $recipeId, array $items): void
    {
        $this->db->execute('DELETE FROM recipe_items WHERE recipe_id = :recipe_id', ['recipe_id' => $recipeId]);
        $now = gmdate('Y-m-d H:i:s');

        foreach ($items as $idx => $item) {
            $this->db->execute(
                'INSERT INTO recipe_items (recipe_id, inventory_item_id, sub_recipe_id, quantity, unit_id, sort_order, created_at, updated_at)
                 VALUES (:recipe_id, :inv_id, :sub_id, :quantity, :unit_id, :sort_order, :created_at, :updated_at)',
                [
                    'recipe_id' => $recipeId,
                    'inv_id' => $item['inventory_item_id'] ?? null,
                    'sub_id' => $item['sub_recipe_id'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit_id' => $item['unit_id'],
                    'sort_order' => $idx + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    public function findProductDirectInventoryItem(int $productId): ?int
    {
        $row = $this->db->fetchOne(
            'SELECT direct_inventory_item_id FROM products WHERE id = :id AND deleted_at IS NULL LIMIT 1',
            ['id' => $productId]
        );

        return ($row !== null && $row['direct_inventory_item_id'] !== null)
            ? (int) $row['direct_inventory_item_id']
            : null;
    }

    public function setProductDirectInventoryItem(int $productId, ?int $inventoryItemId): void
    {
        $this->db->execute(
            'UPDATE products SET direct_inventory_item_id = :inv_id, updated_at = :updated_at WHERE id = :id',
            [
                'id' => $productId,
                'inv_id' => $inventoryItemId,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    public function updateVariantCostPrice(int $variantId, string $costPrice): void
    {
        $this->db->execute(
            'UPDATE product_variants SET cost_price = :cost_price, updated_at = :updated_at WHERE id = :id',
            [
                'id' => $variantId,
                'cost_price' => $costPrice,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function variantsMissingRecipeOrDirect(): array
    {
        return $this->db->fetchAll(
            'SELECT pv.id AS variant_id, pv.sku, pv.name_ar AS variant_name_ar, pv.name_fr AS variant_name_fr,
                    pv.price, p.id AS product_id, p.name_ar AS product_name_ar, p.name_fr AS product_name_fr,
                    p.product_type, p.direct_inventory_item_id
             FROM product_variants pv
             INNER JOIN products p ON p.id = pv.product_id
             LEFT JOIN recipes r ON r.variant_id = pv.id AND r.deleted_at IS NULL AND r.is_active = 1
             WHERE pv.deleted_at IS NULL AND pv.is_active = 1 AND p.deleted_at IS NULL AND p.is_active = 1
               AND p.direct_inventory_item_id IS NULL
               AND r.id IS NULL
             ORDER BY p.id ASC, pv.id ASC'
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allActiveVariantsForSelect(): array
    {
        return $this->db->fetchAll(
            'SELECT pv.id, pv.product_id, pv.sku, pv.name_ar AS variant_name_ar, pv.name_fr AS variant_name_fr, pv.price,
                    p.name_ar AS product_name_ar, p.name_fr AS product_name_fr, p.product_type, p.direct_inventory_item_id
             FROM product_variants pv
             INNER JOIN products p ON p.id = pv.product_id
             WHERE pv.deleted_at IS NULL AND p.deleted_at IS NULL
             ORDER BY p.id ASC, pv.sort_order ASC, pv.id ASC'
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allActiveAddonsForSelect(): array
    {
        return $this->db->fetchAll(
            'SELECT id, name_ar, name_fr, price FROM addons WHERE is_active = 1 ORDER BY id ASC'
        );
    }
}
