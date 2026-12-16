<?php

declare(strict_types=1);

namespace App\Repositories;

use Core\Database;

final class MenuRepository
{
    public function __construct(
        private readonly Database $db,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function activeTaxRates(): array
    {
        return $this->db->fetchAll(
            'SELECT id, name_ar, name_fr, rate, is_default
             FROM tax_rates
             WHERE is_active = 1
             ORDER BY is_default DESC, rate ASC'
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findTaxRateById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, name_ar, name_fr, rate, is_default FROM tax_rates WHERE id = :id AND is_active = 1 LIMIT 1',
            ['id' => $id]
        );
    }

    /**
     * @param array{q?: ?string, category_id?: ?int, product_type?: ?string, active_only?: bool} $filters
     * @return list<array<string, mixed>>
     */
    public function listProducts(array $filters = []): array
    {
        $where = ['p.deleted_at IS NULL'];
        $params = [];

        if (!empty($filters['active_only'])) {
            $where[] = 'p.is_active = 1';
        }
        if (!empty($filters['category_id'])) {
            $where[] = 'p.category_id = :category_id';
            $params['category_id'] = (int) $filters['category_id'];
        }
        if (!empty($filters['product_type'])) {
            $where[] = 'p.product_type = :product_type';
            $params['product_type'] = (string) $filters['product_type'];
        }
        if (!empty($filters['q'])) {
            $term = '%' . trim((string) $filters['q']) . '%';
            $where[] = '(p.name_ar LIKE :q_ar OR p.name_fr LIKE :q_fr)';
            $params['q_ar'] = $term;
            $params['q_fr'] = $term;
        }

        $whereSql = implode(' AND ', $where);

        return $this->db->fetchAll(
            "SELECT p.id, p.category_id, c.name_ar AS category_name_ar, c.name_fr AS category_name_fr,
                    p.tax_rate_id, tr.rate AS tax_rate, p.name_ar, p.name_fr,
                    p.product_type, p.station_type, p.image, p.is_active,
                    COUNT(CASE WHEN pv.deleted_at IS NULL THEN pv.id END) AS variants_count,
                    MIN(CASE WHEN pv.deleted_at IS NULL AND pv.is_active = 1 THEN pv.price END) AS min_price,
                    MAX(CASE WHEN pv.deleted_at IS NULL AND pv.is_active = 1 THEN pv.price END) AS max_price
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             LEFT JOIN tax_rates tr ON tr.id = p.tax_rate_id
             LEFT JOIN product_variants pv ON pv.product_id = p.id
             WHERE {$whereSql}
             GROUP BY p.id, p.category_id, c.name_ar, c.name_fr, p.tax_rate_id, tr.rate,
                      p.name_ar, p.name_fr, p.product_type, p.station_type, p.image, p.is_active
             ORDER BY c.sort_order ASC, p.id DESC",
            $params
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findProductById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT p.id, p.category_id, p.tax_rate_id, p.name_ar, p.name_fr,
                    p.description_ar, p.description_fr, p.product_type, p.station_type,
                    p.image, p.is_active
             FROM products p
             WHERE p.id = :id AND p.deleted_at IS NULL
             LIMIT 1',
            ['id' => $id]
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function variantsByProduct(int $productId): array
    {
        return $this->db->fetchAll(
            'SELECT id, product_id, name_ar, name_fr, sku, price, cost_price, tax_rate_id, sort_order, is_active
             FROM product_variants
             WHERE product_id = :product_id AND deleted_at IS NULL
             ORDER BY sort_order ASC, id ASC',
            ['product_id' => $productId]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findVariantBySku(string $sku): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, product_id, sku FROM product_variants WHERE sku = :sku LIMIT 1',
            ['sku' => $sku]
        );
    }

    /**
     * Resolve sale-time snapshot data for a product variant (immutable against future edits).
     *
     * @return array<string, mixed>|null
     */
    public function findVariantSnapshot(int $variantId): ?array
    {
        return $this->db->fetchOne(
            'SELECT pv.id AS variant_id, pv.product_id, pv.name_ar AS variant_name_ar, pv.name_fr AS variant_name_fr,
                    pv.sku, pv.price AS unit_price, pv.cost_price, pv.is_active AS variant_active,
                    p.name_ar AS product_name_ar, p.name_fr AS product_name_fr,
                    p.product_type, p.station_type, p.is_active AS product_active,
                    COALESCE(vt.rate, pt.rate, 0.00) AS effective_tax_rate
             FROM product_variants pv
             INNER JOIN products p ON p.id = pv.product_id
             LEFT JOIN tax_rates vt ON vt.id = pv.tax_rate_id
             LEFT JOIN tax_rates pt ON pt.id = p.tax_rate_id
             WHERE pv.id = :variant_id AND pv.deleted_at IS NULL AND p.deleted_at IS NULL
             LIMIT 1',
            ['variant_id' => $variantId]
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createProduct(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO products (category_id, tax_rate_id, name_ar, name_fr, description_ar, description_fr, product_type, station_type, image, is_active, created_at, updated_at)
             VALUES (:category_id, :tax_rate_id, :name_ar, :name_fr, :description_ar, :description_fr, :product_type, :station_type, :image, :is_active, :created_at, :updated_at)',
            [
                'category_id' => $data['category_id'],
                'tax_rate_id' => $data['tax_rate_id'],
                'name_ar' => $data['name_ar'],
                'name_fr' => $data['name_fr'],
                'description_ar' => $data['description_ar'],
                'description_fr' => $data['description_fr'],
                'product_type' => $data['product_type'],
                'station_type' => $data['station_type'],
                'image' => $data['image'],
                'is_active' => $data['is_active'] ? 1 : 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateProduct(int $id, array $data): void
    {
        $this->db->execute(
            'UPDATE products
             SET category_id = :category_id,
                 tax_rate_id = :tax_rate_id,
                 name_ar = :name_ar,
                 name_fr = :name_fr,
                 description_ar = :description_ar,
                 description_fr = :description_fr,
                 product_type = :product_type,
                 station_type = :station_type,
                 image = :image,
                 is_active = :is_active,
                 updated_at = :updated_at
             WHERE id = :id',
            [
                'id' => $id,
                'category_id' => $data['category_id'],
                'tax_rate_id' => $data['tax_rate_id'],
                'name_ar' => $data['name_ar'],
                'name_fr' => $data['name_fr'],
                'description_ar' => $data['description_ar'],
                'description_fr' => $data['description_fr'],
                'product_type' => $data['product_type'],
                'station_type' => $data['station_type'],
                'image' => $data['image'],
                'is_active' => $data['is_active'] ? 1 : 0,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    public function setProductActive(int $id, bool $active): void
    {
        $this->db->execute(
            'UPDATE products SET is_active = :active, updated_at = :updated_at WHERE id = :id',
            ['id' => $id, 'active' => $active ? 1 : 0, 'updated_at' => gmdate('Y-m-d H:i:s')]
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createVariant(int $productId, array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO product_variants (product_id, name_ar, name_fr, sku, price, cost_price, tax_rate_id, sort_order, is_active, created_at, updated_at)
             VALUES (:product_id, :name_ar, :name_fr, :sku, :price, :cost_price, :tax_rate_id, :sort_order, :is_active, :created_at, :updated_at)',
            [
                'product_id' => $productId,
                'name_ar' => $data['name_ar'],
                'name_fr' => $data['name_fr'],
                'sku' => $data['sku'],
                'price' => $data['price'],
                'cost_price' => $data['cost_price'] ?? '0.0000',
                'tax_rate_id' => $data['tax_rate_id'] ?? null,
                'sort_order' => $data['sort_order'] ?? 0,
                'is_active' => !empty($data['is_active']) ? 1 : 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateVariant(int $variantId, array $data): void
    {
        $this->db->execute(
            'UPDATE product_variants
             SET name_ar = :name_ar,
                 name_fr = :name_fr,
                 sku = :sku,
                 price = :price,
                 tax_rate_id = :tax_rate_id,
                 sort_order = :sort_order,
                 is_active = :is_active,
                 updated_at = :updated_at
             WHERE id = :id',
            [
                'id' => $variantId,
                'name_ar' => $data['name_ar'],
                'name_fr' => $data['name_fr'],
                'sku' => $data['sku'],
                'price' => $data['price'],
                'tax_rate_id' => $data['tax_rate_id'] ?? null,
                'sort_order' => $data['sort_order'] ?? 0,
                'is_active' => !empty($data['is_active']) ? 1 : 0,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    public function softDeleteVariantsNotIn(int $productId, array $keepIds): void
    {
        $now = gmdate('Y-m-d H:i:s');
        if ($keepIds === []) {
            return;
        }
        $placeholders = [];
        $params = ['product_id' => $productId, 'deleted_at' => $now, 'updated_at' => $now];
        foreach (array_values($keepIds) as $i => $kid) {
            $key = 'id_' . $i;
            $placeholders[] = ':' . $key;
            $params[$key] = (int) $kid;
        }
        $inSql = implode(', ', $placeholders);
        $this->db->execute(
            "UPDATE product_variants
             SET deleted_at = :deleted_at, is_active = 0, updated_at = :updated_at
             WHERE product_id = :product_id AND deleted_at IS NULL AND id NOT IN ({$inSql})",
            $params
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function allAddonGroups(): array
    {
        return $this->db->fetchAll(
            'SELECT id, name_ar, name_fr, min_select, max_select, is_required, is_active
             FROM addon_groups
             WHERE deleted_at IS NULL
             ORDER BY id ASC'
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function allAddons(): array
    {
        return $this->db->fetchAll(
            'SELECT id, name_ar, name_fr, price, is_active
             FROM addons
             WHERE deleted_at IS NULL
             ORDER BY id ASC'
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function addonGroupItemsMap(): array
    {
        return $this->db->fetchAll(
            'SELECT pai.addon_group_id, a.id AS addon_id, a.name_ar, a.name_fr, a.price, a.is_active
             FROM product_addon_items pai
             INNER JOIN addons a ON a.id = pai.addon_id
             WHERE a.deleted_at IS NULL
             ORDER BY pai.sort_order ASC, a.id ASC'
        );
    }

    /**
     * @return list<int>
     */
    public function productAddonGroupIds(int $productId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT addon_group_id FROM product_addon_groups WHERE product_id = :product_id ORDER BY sort_order ASC',
            ['product_id' => $productId]
        );
        return array_map(static fn (array $r): int => (int) $r['addon_group_id'], $rows);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function productAddonGroupsWithItems(int $productId): array
    {
        $groups = $this->db->fetchAll(
            'SELECT ag.id, ag.name_ar, ag.name_fr, ag.min_select, ag.max_select, ag.is_required
             FROM product_addon_groups pag
             INNER JOIN addon_groups ag ON ag.id = pag.addon_group_id
             WHERE pag.product_id = :product_id AND ag.is_active = 1 AND ag.deleted_at IS NULL
             ORDER BY pag.sort_order ASC, ag.id ASC',
            ['product_id' => $productId]
        );

        foreach ($groups as &$group) {
            $group['items'] = $this->db->fetchAll(
                'SELECT a.id, a.name_ar, a.name_fr, a.price
                 FROM product_addon_items pai
                 INNER JOIN addons a ON a.id = pai.addon_id
                 WHERE pai.addon_group_id = :group_id AND a.is_active = 1 AND a.deleted_at IS NULL
                 ORDER BY pai.sort_order ASC, a.id ASC',
                ['group_id' => (int) $group['id']]
            );
        }
        unset($group);

        return $groups;
    }

    /**
     * @param list<int> $groupIds
     */
    public function syncProductAddonGroups(int $productId, array $groupIds): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute('DELETE FROM product_addon_groups WHERE product_id = :product_id', ['product_id' => $productId]);
        foreach (array_values(array_unique($groupIds)) as $idx => $gid) {
            $this->db->execute(
                'INSERT INTO product_addon_groups (product_id, addon_group_id, sort_order, created_at, updated_at)
                 VALUES (:product_id, :addon_group_id, :sort_order, :created_at, :updated_at)',
                [
                    'product_id' => $productId,
                    'addon_group_id' => (int) $gid,
                    'sort_order' => $idx,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    public function createAddonGroup(string $nameAr, string $nameFr, int $minSelect, int $maxSelect, bool $isRequired): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO addon_groups (name_ar, name_fr, min_select, max_select, is_required, is_active, created_at, updated_at)
             VALUES (:name_ar, :name_fr, :min_select, :max_select, :is_required, 1, :created_at, :updated_at)',
            [
                'name_ar' => $nameAr,
                'name_fr' => $nameFr,
                'min_select' => $minSelect,
                'max_select' => $maxSelect,
                'is_required' => $isRequired ? 1 : 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    public function createAddon(string $nameAr, string $nameFr, string $price): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO addons (name_ar, name_fr, price, is_active, created_at, updated_at)
             VALUES (:name_ar, :name_fr, :price, 1, :created_at, :updated_at)',
            [
                'name_ar' => $nameAr,
                'name_fr' => $nameFr,
                'price' => $price,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param list<int> $addonIds
     */
    public function syncAddonGroupItems(int $groupId, array $addonIds): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute('DELETE FROM product_addon_items WHERE addon_group_id = :gid', ['gid' => $groupId]);
        foreach (array_values(array_unique($addonIds)) as $idx => $aid) {
            $this->db->execute(
                'INSERT INTO product_addon_items (addon_group_id, addon_id, sort_order, created_at, updated_at)
                 VALUES (:gid, :aid, :sort_order, :created_at, :updated_at)',
                [
                    'gid' => $groupId,
                    'aid' => (int) $aid,
                    'sort_order' => $idx,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}
