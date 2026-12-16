<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ProductType;
use App\Repositories\CategoryRepository;
use App\Repositories\MenuRepository;
use Core\Auth;
use Core\Database;
use Core\Exceptions\ValidationException;

final class MenuService
{
    public function __construct(
        private readonly Database $db,
        private readonly CategoryRepository $categories,
        private readonly MenuRepository $menu,
        private readonly UploadService $uploads,
        private readonly AuditService $audit,
        private readonly Auth $auth,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listCategories(): array
    {
        $this->auth->authorize('menu.view');
        return $this->categories->allWithStats();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function activeCategories(): array
    {
        $this->auth->authorize('menu.view');
        return $this->categories->allActive();
    }

    /**
     * @param array<string, mixed> $input
     */
    public function createCategory(array $input, string $ipAddress, string $userAgent): int
    {
        $this->auth->authorize('menu.manage');

        $parentId = !empty($input['parent_id']) ? (int) $input['parent_id'] : null;
        if ($parentId !== null && $this->categories->findById($parentId) === null) {
            throw new ValidationException(['parent_id' => [__('common.not_found')]]);
        }

        $payload = [
            'parent_id' => $parentId,
            'name_ar' => trim((string) $input['name_ar']),
            'name_fr' => trim((string) $input['name_fr']),
            'sort_order' => (int) ($input['sort_order'] ?? 0),
        ];

        return $this->db->transaction(function () use ($payload, $ipAddress, $userAgent): int {
            $id = $this->categories->create($payload);
            $this->audit->log('menu.category_created', 'category', $id, null, $payload, null, null, $ipAddress, $userAgent);
            return $id;
        });
    }

    /**
     * @param array<string, mixed> $input
     */
    public function updateCategory(int $id, array $input, string $ipAddress, string $userAgent): void
    {
        $this->auth->authorize('menu.manage');

        $existing = $this->categories->findById($id);
        if ($existing === null) {
            throw new ValidationException(['category' => [__('common.not_found')]]);
        }

        $parentId = !empty($input['parent_id']) ? (int) $input['parent_id'] : null;
        if ($parentId === $id || ($parentId !== null && $this->categories->findById($parentId) === null)) {
            throw new ValidationException(['parent_id' => [__('menu.invalid_parent_category')]]);
        }

        $payload = [
            'parent_id' => $parentId,
            'name_ar' => trim((string) $input['name_ar']),
            'name_fr' => trim((string) $input['name_fr']),
            'sort_order' => (int) ($input['sort_order'] ?? 0),
        ];

        $this->db->transaction(function () use ($id, $existing, $payload, $ipAddress, $userAgent): void {
            $this->categories->update($id, $payload);
            $this->audit->log(
                'menu.category_updated',
                'category',
                $id,
                ['name_ar' => $existing['name_ar'], 'name_fr' => $existing['name_fr'], 'sort_order' => (int) $existing['sort_order']],
                $payload,
                null,
                null,
                $ipAddress,
                $userAgent
            );
        });
    }

    public function toggleCategory(int $id, string $ipAddress, string $userAgent): bool
    {
        $this->auth->authorize('menu.manage');

        $existing = $this->categories->findById($id);
        if ($existing === null) {
            throw new ValidationException(['category' => [__('common.not_found')]]);
        }

        $next = !(bool) $existing['is_active'];
        $this->db->transaction(function () use ($id, $existing, $next, $ipAddress, $userAgent): void {
            $this->categories->setActive($id, $next);
            $this->audit->log(
                'menu.category_toggled',
                'category',
                $id,
                ['is_active' => (bool) $existing['is_active']],
                ['is_active' => $next],
                null,
                null,
                $ipAddress,
                $userAgent
            );
        });

        return $next;
    }

    /**
     * @param array{q?: ?string, category_id?: ?int, product_type?: ?string, active_only?: bool} $filters
     * @return array{products: list<array<string, mixed>>, categories: list<array<string, mixed>>}
     */
    public function catalogIndex(array $filters): array
    {
        $this->auth->authorize('menu.view');
        return [
            'products' => $this->menu->listProducts($filters),
            'categories' => $this->categories->allActive(),
        ];
    }

    /**
     * @return array{
     *   product: ?array<string, mixed>,
     *   variants: list<array<string, mixed>>,
     *   categories: list<array<string, mixed>>,
     *   taxRates: list<array<string, mixed>>,
     *   addonGroups: list<array<string, mixed>>,
     *   attachedGroupIds: list<int>
     * }
     */
    public function productFormContext(?int $productId = null): array
    {
        $this->auth->authorize('menu.manage');

        $product = null;
        $variants = [];
        $attachedGroupIds = [];

        if ($productId !== null) {
            $product = $this->menu->findProductById($productId);
            if ($product === null) {
                throw new ValidationException(['product' => [__('common.not_found')]]);
            }
            $variants = $this->menu->variantsByProduct($productId);
            $attachedGroupIds = $this->menu->productAddonGroupIds($productId);
        }

        return [
            'product' => $product,
            'variants' => $variants,
            'categories' => $this->categories->allActive(),
            'taxRates' => $this->menu->activeTaxRates(),
            'addonGroups' => $this->menu->allAddonGroups(),
            'attachedGroupIds' => $attachedGroupIds,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @param list<array<string, mixed>> $variantInputs
     * @param list<int> $addonGroupIds
     */
    public function createProduct(
        array $input,
        array $variantInputs,
        array $addonGroupIds,
        mixed $imageFile,
        string $ipAddress,
        string $userAgent,
    ): int {
        $this->auth->authorize('menu.manage');

        $productData = $this->validateAndNormalizeProduct($input);
        $variants = $this->normalizeVariants($variantInputs, null);
        $imagePath = $this->uploads->storeMenuImage($imageFile);
        $productData['image'] = $imagePath;

        return $this->db->transaction(function () use ($productData, $variants, $addonGroupIds, $ipAddress, $userAgent): int {
            $productId = $this->menu->createProduct($productData);

            foreach ($variants as $idx => $v) {
                $v['sort_order'] = $idx;
                $this->menu->createVariant($productId, $v);
            }

            if ($addonGroupIds !== []) {
                $this->menu->syncProductAddonGroups($productId, $addonGroupIds);
            }

            $this->audit->log(
                'menu.product_created',
                'product',
                $productId,
                null,
                [
                    'name_ar' => $productData['name_ar'],
                    'name_fr' => $productData['name_fr'],
                    'variants' => array_map(static fn (array $v): array => ['sku' => $v['sku'], 'price' => $v['price']], $variants),
                ],
                null,
                null,
                $ipAddress,
                $userAgent
            );

            return $productId;
        });
    }

    /**
     * @param array<string, mixed> $input
     * @param list<array<string, mixed>> $variantInputs
     * @param list<int> $addonGroupIds
     */
    public function updateProduct(
        int $productId,
        array $input,
        array $variantInputs,
        array $addonGroupIds,
        mixed $imageFile,
        string $ipAddress,
        string $userAgent,
    ): void {
        $this->auth->authorize('menu.manage');

        $existing = $this->menu->findProductById($productId);
        if ($existing === null) {
            throw new ValidationException(['product' => [__('common.not_found')]]);
        }

        $oldVariants = $this->menu->variantsByProduct($productId);
        $productData = $this->validateAndNormalizeProduct($input);
        $variants = $this->normalizeVariants($variantInputs, $productId);

        $newImage = $this->uploads->storeMenuImage($imageFile);
        $productData['image'] = $newImage ?? $existing['image'];

        $this->db->transaction(function () use ($productId, $existing, $oldVariants, $productData, $variants, $addonGroupIds, $ipAddress, $userAgent): void {
            $this->menu->updateProduct($productId, $productData);

            $keepIds = [];
            foreach ($variants as $idx => $v) {
                $v['sort_order'] = $idx;
                if (!empty($v['id'])) {
                    $vid = (int) $v['id'];
                    $this->menu->updateVariant($vid, $v);
                    $keepIds[] = $vid;
                } else {
                    $keepIds[] = $this->menu->createVariant($productId, $v);
                }
            }

            $this->menu->softDeleteVariantsNotIn($productId, $keepIds);
            $this->menu->syncProductAddonGroups($productId, $addonGroupIds);

            $oldPrices = array_map(static fn (array $v): array => ['sku' => $v['sku'], 'price' => $v['price']], $oldVariants);
            $newPrices = array_map(static fn (array $v): array => ['sku' => $v['sku'], 'price' => $v['price']], $variants);

            $this->audit->log(
                'menu.product_updated',
                'product',
                $productId,
                ['name_fr' => $existing['name_fr'], 'variants' => $oldPrices],
                ['name_fr' => $productData['name_fr'], 'variants' => $newPrices],
                null,
                null,
                $ipAddress,
                $userAgent
            );
        });
    }

    public function toggleProduct(int $id, string $ipAddress, string $userAgent): bool
    {
        $this->auth->authorize('menu.manage');

        $existing = $this->menu->findProductById($id);
        if ($existing === null) {
            throw new ValidationException(['product' => [__('common.not_found')]]);
        }

        $next = !(bool) $existing['is_active'];
        $this->db->transaction(function () use ($id, $existing, $next, $ipAddress, $userAgent): void {
            $this->menu->setProductActive($id, $next);
            $this->audit->log(
                'menu.product_toggled',
                'product',
                $id,
                ['is_active' => (bool) $existing['is_active']],
                ['is_active' => $next],
                null,
                null,
                $ipAddress,
                $userAgent
            );
        });

        return $next;
    }

    /**
     * @return array{groups: list<array<string, mixed>>, addons: list<array<string, mixed>>, groupItems: array<int, list<array<string, mixed>>>}
     */
    public function addonsDashboard(): array
    {
        $this->auth->authorize('menu.view');
        $groups = $this->menu->allAddonGroups();
        $addons = $this->menu->allAddons();
        $rows = $this->menu->addonGroupItemsMap();

        $groupItems = [];
        foreach ($rows as $row) {
            $groupItems[(int) $row['addon_group_id']][] = $row;
        }

        return [
            'groups' => $groups,
            'addons' => $addons,
            'groupItems' => $groupItems,
        ];
    }

    public function createAddonGroup(string $nameAr, string $nameFr, int $minSelect, int $maxSelect, bool $isRequired, string $ipAddress, string $userAgent): int
    {
        $this->auth->authorize('menu.manage');
        if ($minSelect < 0 || $maxSelect < 1 || $maxSelect < $minSelect) {
            throw new ValidationException(['max_select' => [__('menu.invalid_addon_bounds')]]);
        }

        return $this->db->transaction(function () use ($nameAr, $nameFr, $minSelect, $maxSelect, $isRequired, $ipAddress, $userAgent): int {
            $id = $this->menu->createAddonGroup(trim($nameAr), trim($nameFr), $minSelect, $maxSelect, $isRequired);
            $this->audit->log(
                'menu.addon_group_created',
                'addon_group',
                $id,
                null,
                ['name_fr' => trim($nameFr), 'min_select' => $minSelect, 'max_select' => $maxSelect],
                null,
                null,
                $ipAddress,
                $userAgent
            );
            return $id;
        });
    }

    public function createAddon(string $nameAr, string $nameFr, string $price, string $ipAddress, string $userAgent): int
    {
        $this->auth->authorize('menu.manage');
        $formattedPrice = $this->formatMoney($price);

        return $this->db->transaction(function () use ($nameAr, $nameFr, $formattedPrice, $ipAddress, $userAgent): int {
            $id = $this->menu->createAddon(trim($nameAr), trim($nameFr), $formattedPrice);
            $this->audit->log(
                'menu.addon_created',
                'addon',
                $id,
                null,
                ['name_fr' => trim($nameFr), 'price' => $formattedPrice],
                null,
                null,
                $ipAddress,
                $userAgent
            );
            return $id;
        });
    }

    /**
     * @param list<int> $addonIds
     */
    public function assignAddonsToGroup(int $groupId, array $addonIds, string $ipAddress, string $userAgent): void
    {
        $this->auth->authorize('menu.manage');
        $this->db->transaction(function () use ($groupId, $addonIds, $ipAddress, $userAgent): void {
            $this->menu->syncAddonGroupItems($groupId, $addonIds);
            $this->audit->log(
                'menu.addon_group_items_updated',
                'addon_group',
                $groupId,
                null,
                ['addon_ids' => $addonIds],
                null,
                null,
                $ipAddress,
                $userAgent
            );
        });
    }

    /**
     * Validate selected add-ons for a product against each attached group's min_select / max_select / is_required rules.
     *
     * @param list<int> $selectedAddonIds
     * @return list<array<string, mixed>> Validated addon snapshot rows
     */
    public function validateSelectedAddons(int $productId, array $selectedAddonIds): array
    {
        $groups = $this->menu->productAddonGroupsWithItems($productId);
        $selectedSet = array_flip(array_map('intval', $selectedAddonIds));
        $resolvedAddons = [];

        foreach ($groups as $group) {
            $groupItemIds = [];
            $itemsById = [];
            foreach ($group['items'] as $item) {
                $aid = (int) $item['id'];
                $groupItemIds[] = $aid;
                $itemsById[$aid] = $item;
            }

            $pickedInGroup = array_values(array_filter(
                $groupItemIds,
                static fn (int $aid): bool => isset($selectedSet[$aid])
            ));

            $min = (int) $group['min_select'];
            $max = (int) $group['max_select'];
            $requiredMin = !empty($group['is_required']) ? max(1, $min) : $min;
            $count = count($pickedInGroup);

            if ($count < $requiredMin || $count > $max) {
                throw new ValidationException([
                    'addons' => [__('menu.addon_selection_invalid', [
                        'group' => $group['name_fr'],
                        'min' => $requiredMin,
                        'max' => $max,
                    ])],
                ]);
            }

            foreach ($pickedInGroup as $aid) {
                $resolvedAddons[$aid] = $itemsById[$aid];
            }
        }

        // Reject unknown addon IDs not belonging to any attached group of this product
        foreach ($selectedSet as $aid => $_) {
            if (!isset($resolvedAddons[(int) $aid])) {
                throw new ValidationException(['addons' => [__('menu.addon_not_allowed')]]);
            }
        }

        return array_values($resolvedAddons);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getVariantSnapshot(int $variantId): ?array
    {
        return $this->menu->findVariantSnapshot($variantId);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function validateAndNormalizeProduct(array $input): array
    {
        $categoryId = (int) ($input['category_id'] ?? 0);
        if ($this->categories->findById($categoryId) === null) {
            throw new ValidationException(['category_id' => [__('common.not_found')]]);
        }

        $taxRateId = !empty($input['tax_rate_id']) ? (int) $input['tax_rate_id'] : null;
        if ($taxRateId !== null && $this->menu->findTaxRateById($taxRateId) === null) {
            throw new ValidationException(['tax_rate_id' => [__('common.not_found')]]);
        }

        $type = trim((string) ($input['product_type'] ?? 'drink'));
        if (!in_array($type, ProductType::values(), true)) {
            throw new ValidationException(['product_type' => [__('common.validation_failed')]]);
        }

        $station = trim((string) ($input['station_type'] ?? 'bar'));
        if (!in_array($station, ['bar', 'cold_drinks', 'kitchen', 'desserts', 'direct'], true)) {
            $station = 'bar';
        }

        return [
            'category_id' => $categoryId,
            'tax_rate_id' => $taxRateId,
            'name_ar' => trim((string) $input['name_ar']),
            'name_fr' => trim((string) $input['name_fr']),
            'description_ar' => isset($input['description_ar']) && trim((string) $input['description_ar']) !== '' ? trim((string) $input['description_ar']) : null,
            'description_fr' => isset($input['description_fr']) && trim((string) $input['description_fr']) !== '' ? trim((string) $input['description_fr']) : null,
            'product_type' => $type,
            'station_type' => $station,
            'is_active' => in_array($input['is_active'] ?? '1', [true, 1, '1', 'true', 'on'], true),
        ];
    }

    /**
     * @param list<array<string, mixed>> $variantInputs
     * @return list<array<string, mixed>>
     */
    private function normalizeVariants(array $variantInputs, ?int $productId): array
    {
        $normalized = [];
        $seenSkus = [];

        foreach ($variantInputs as $row) {
            $nameAr = trim((string) ($row['name_ar'] ?? ''));
            $nameFr = trim((string) ($row['name_fr'] ?? ''));
            $sku = strtoupper(trim((string) ($row['sku'] ?? '')));
            $priceRaw = trim((string) ($row['price'] ?? ''));

            if ($nameAr === '' && $nameFr === '' && $sku === '' && $priceRaw === '') {
                continue;
            }

            if ($nameAr === '' || $nameFr === '' || $sku === '' || !preg_match('/^\d+(\.\d{1,2})?$/', $priceRaw)) {
                throw new ValidationException(['variants' => [__('menu.variant_row_invalid')]]);
            }

            if (isset($seenSkus[$sku])) {
                throw new ValidationException(['variants' => [__('menu.variant_sku_duplicate')]]);
            }
            $seenSkus[$sku] = true;

            $existingSku = $this->menu->findVariantBySku($sku);
            $variantId = !empty($row['id']) ? (int) $row['id'] : null;
            if ($existingSku !== null && (int) $existingSku['id'] !== (int) ($variantId ?? 0)) {
                throw new ValidationException(['variants' => [__('menu.variant_sku_taken')]]);
            }

            $taxRateId = !empty($row['tax_rate_id']) ? (int) $row['tax_rate_id'] : null;
            if ($taxRateId !== null && $this->menu->findTaxRateById($taxRateId) === null) {
                throw new ValidationException(['variants' => [__('common.not_found')]]);
            }

            $normalized[] = [
                'id' => $variantId,
                'name_ar' => $nameAr,
                'name_fr' => $nameFr,
                'sku' => $sku,
                'price' => $this->formatMoney($priceRaw),
                'tax_rate_id' => $taxRateId,
                'is_active' => in_array($row['is_active'] ?? '1', [true, 1, '1', 'true', 'on'], true),
            ];
        }

        if ($normalized === []) {
            throw new ValidationException(['variants' => [__('menu.variant_required')]]);
        }

        return $normalized;
    }

    private function formatMoney(string $raw): string
    {
        $clean = trim($raw);
        if (!preg_match('/^\d+(\.\d{1,2})?$/', $clean)) {
            throw new ValidationException(['price' => [__('common.validation_failed')]]);
        }
        [$w, $f] = array_pad(explode('.', $clean, 2), 2, '0');
        $w = ltrim($w, '0');
        return ($w === '' ? '0' : $w) . '.' . str_pad(substr($f, 0, 2), 2, '0');
    }
}
