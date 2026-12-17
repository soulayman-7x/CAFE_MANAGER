<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Money;
use App\Helpers\UnitConverter;
use App\Repositories\InventoryRepository;
use App\Repositories\MenuRepository;
use App\Repositories\RecipeRepository;
use Core\Auth;
use Core\Database;
use Core\Exceptions\AuthorizationException;
use Core\Exceptions\ValidationException;
use Core\Validator;

final class RecipeService
{
    private const CALC_SCALE = 8;

    public function __construct(
        private readonly Database $db,
        private readonly RecipeRepository $recipes,
        private readonly InventoryRepository $inventory,
        private readonly MenuRepository $menu,
        private readonly AuditService $audit,
        private readonly Auth $auth,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listRecipes(): array
    {
        return $this->recipes->listRecipes();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listSubRecipes(?int $excludeId = null): array
    {
        return $this->recipes->listSubRecipes($excludeId);
    }

    /**
     * @return array{recipe: array<string, mixed>, items: array<int, array<string, mixed>>}|null
     */
    public function findWithItems(int $id): ?array
    {
        $recipe = $this->recipes->findById($id);
        if ($recipe === null) {
            return null;
        }

        return [
            'recipe' => $recipe,
            'items' => $this->recipes->itemsForRecipe($id),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function variantsMissingRecipe(): array
    {
        return $this->recipes->variantsMissingRecipeOrDirect();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function activeVariantsForSelect(): array
    {
        return $this->recipes->allActiveVariantsForSelect();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function activeAddonsForSelect(): array
    {
        return $this->recipes->allActiveAddonsForSelect();
    }

    /**
     * Create or update a recipe (variant recipe, addon recipe, or reusable sub-recipe) with cycle detection.
     *
     * @param array<string, mixed> $input
     * @param array<int, array<string, mixed>> $itemsInput
     */
    public function saveRecipe(?int $id, array $input, array $itemsInput, string $ipAddress = '127.0.0.1', string $userAgent = ''): int
    {
        $this->requirePermission('recipes.manage');

        $validator = Validator::make($input, [
            'code' => ['required', 'string', 'max:60'],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_fr' => ['required', 'string', 'max:150'],
            'yield_quantity' => ['required', 'string', 'max:20'],
            'yield_unit_id' => ['required', 'integer'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), 'Invalid recipe data.');
        }

        $code = strtoupper(trim((string) $input['code']));
        $dupCode = $this->recipes->findByCode($code);
        if ($dupCode !== null && (int) $dupCode['id'] !== (int) $id) {
            throw new ValidationException(['code' => ['Recipe code already exists.']], 'Recipe code already exists.');
        }

        $yieldQty = Money::normalize((string) $input['yield_quantity'], 3);
        if (!Money::isPositive($yieldQty, 3)) {
            throw new ValidationException(['yield_quantity' => ['Yield quantity must be positive.']], 'Yield quantity must be positive.');
        }

        $yieldUnitId = (int) $input['yield_unit_id'];
        if ($this->inventory->findUnitById($yieldUnitId) === null) {
            throw new ValidationException(['yield_unit_id' => ['Yield unit not found.']], 'Yield unit not found.');
        }

        $isSubRecipe = !empty($input['is_sub_recipe']) ? 1 : 0;
        $variantId = isset($input['variant_id']) && (int) $input['variant_id'] > 0 ? (int) $input['variant_id'] : null;
        $addonId = isset($input['addon_id']) && (int) $input['addon_id'] > 0 ? (int) $input['addon_id'] : null;
        $productId = null;

        if ($isSubRecipe === 1) {
            $variantId = null;
            $addonId = null;
        } else {
            if ($variantId === null && $addonId === null) {
                throw new ValidationException(['target' => ['Select a product variant, add-on, or mark as sub-recipe.']], 'Recipe target required.');
            }
            if ($variantId !== null && $addonId !== null) {
                throw new ValidationException(['target' => ['Recipe cannot belong to both a variant and an add-on.']], 'Invalid recipe target.');
            }
            if ($variantId !== null) {
                $snap = $this->menu->findVariantSnapshot($variantId);
                if ($snap === null) {
                    throw new ValidationException(['variant_id' => ['Product variant not found.']], 'Variant not found.');
                }
                $productId = (int) $snap['product_id'];
                $existingVarRecipe = $this->recipes->findByVariantId($variantId);
                if ($existingVarRecipe !== null && (int) $existingVarRecipe['id'] !== (int) $id) {
                    throw new ValidationException(['variant_id' => ['Variant already has a recipe.']], 'Variant already has a recipe.');
                }
            }
            if ($addonId !== null) {
                $existingAddonRecipe = $this->recipes->findByAddonId($addonId);
                if ($existingAddonRecipe !== null && (int) $existingAddonRecipe['id'] !== (int) $id) {
                    throw new ValidationException(['addon_id' => ['Add-on already has a recipe.']], 'Add-on already has a recipe.');
                }
            }
        }

        if ($itemsInput === []) {
            throw new ValidationException(['items' => ['Recipe must contain at least one ingredient or sub-recipe.']], 'Recipe items required.');
        }

        $factorMap = $this->inventory->allConversionFactors();
        $validatedItems = [];
        $proposedChildSubIds = [];

        foreach ($itemsInput as $row) {
            $invItemId = isset($row['inventory_item_id']) && (int) $row['inventory_item_id'] > 0 ? (int) $row['inventory_item_id'] : null;
            $subRecipeId = isset($row['sub_recipe_id']) && (int) $row['sub_recipe_id'] > 0 ? (int) $row['sub_recipe_id'] : null;

            if (($invItemId === null && $subRecipeId === null) || ($invItemId !== null && $subRecipeId !== null)) {
                throw new ValidationException(['items' => ['Each recipe line must reference either an inventory item or a sub-recipe.']], 'Invalid recipe line.');
            }

            $lineQty = Money::normalize((string) ($row['quantity'] ?? '0'), 3);
            if (!Money::isPositive($lineQty, 3)) {
                throw new ValidationException(['items' => ['Ingredient quantity must be greater than zero.']], 'Invalid ingredient quantity.');
            }

            $unitId = (int) ($row['unit_id'] ?? 0);
            if ($this->inventory->findUnitById($unitId) === null) {
                throw new ValidationException(['items' => ['Ingredient unit not found.']], 'Invalid unit.');
            }

            if ($invItemId !== null) {
                $invItem = $this->inventory->findItemById($invItemId);
                if ($invItem === null) {
                    throw new ValidationException(['items' => ['Inventory item not found.']], 'Invalid inventory item.');
                }
                // Verify unit conversion exists to the item's base unit
                UnitConverter::convert($lineQty, $unitId, (int) $invItem['base_unit_id'], $factorMap);
            } else {
                if ($id !== null && $subRecipeId === $id) {
                    throw new ValidationException(['items' => ['A recipe cannot reference itself as a sub-recipe.']], 'Cycle detected in sub-recipes.');
                }
                $sub = $this->recipes->findById((int) $subRecipeId);
                if ($sub === null || (int) $sub['is_sub_recipe'] !== 1) {
                    throw new ValidationException(['items' => ['Referenced sub-recipe is invalid or inactive.']], 'Invalid sub-recipe.');
                }
                // Verify unit conversion exists to the sub-recipe's yield unit
                UnitConverter::convert($lineQty, $unitId, (int) $sub['yield_unit_id'], $factorMap);
                $proposedChildSubIds[] = (int) $subRecipeId;
            }

            $validatedItems[] = [
                'inventory_item_id' => $invItemId,
                'sub_recipe_id' => $subRecipeId,
                'quantity' => $lineQty,
                'unit_id' => $unitId,
            ];
        }

        // Cycle check against existing sub-recipe DAG when updating an existing recipe
        if ($id !== null && $proposedChildSubIds !== []) {
            $edges = $this->recipes->allSubRecipeEdges();
            $edges[$id] = $proposedChildSubIds;
            $this->assertNoCyclesStartingFrom($id, $edges);
        }

        $userId = $this->auth->id();
        $branchId = $this->resolveBranchId();

        $recipeId = $this->db->transaction(function () use (
            $id,
            $productId,
            $variantId,
            $addonId,
            $code,
            $input,
            $yieldQty,
            $yieldUnitId,
            $isSubRecipe,
            $validatedItems,
            $userId,
            $branchId,
            $ipAddress,
            $userAgent
        ): int {
            $payload = [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'addon_id' => $addonId,
                'code' => $code,
                'name_ar' => trim((string) $input['name_ar']),
                'name_fr' => trim((string) $input['name_fr']),
                'yield_quantity' => $yieldQty,
                'yield_unit_id' => $yieldUnitId,
                'is_sub_recipe' => $isSubRecipe,
                'is_active' => array_key_exists('is_active', $input) ? (!empty($input['is_active']) ? 1 : 0) : 1,
                'notes' => isset($input['notes']) && trim((string) $input['notes']) !== '' ? trim((string) $input['notes']) : null,
            ];

            if ($id === null) {
                $savedId = $this->recipes->createRecipe($payload);
                $action = 'recipes.created';
            } else {
                $this->recipes->updateRecipe($id, $payload);
                $savedId = $id;
                $action = 'recipes.updated';
            }

            $this->recipes->replaceRecipeItems($savedId, $validatedItems);

            if ($variantId !== null) {
                $cost = $this->computeRecipeTotalCost($savedId);
                $this->recipes->updateVariantCostPrice($variantId, $cost);
            }

            $this->audit->log(
                $action,
                'recipe',
                $savedId,
                null,
                ['code' => $code, 'variant_id' => $variantId, 'addon_id' => $addonId, 'items_count' => count($validatedItems)],
                $userId,
                $branchId,
                $ipAddress,
                $userAgent
            );

            return $savedId;
        });

        return $recipeId;
    }

    public function linkDirectInventoryItem(int $productId, ?int $inventoryItemId, string $ipAddress = '127.0.0.1', string $userAgent = ''): void
    {
        $this->requirePermission('recipes.manage');

        $product = $this->menu->findProductById($productId);
        if ($product === null) {
            throw new ValidationException(['product_id' => ['Product not found.']], 'Product not found.');
        }

        if ($inventoryItemId !== null) {
            $item = $this->inventory->findItemById($inventoryItemId);
            if ($item === null) {
                throw new ValidationException(['inventory_item_id' => ['Inventory item not found.']], 'Inventory item not found.');
            }
        }

        $this->recipes->setProductDirectInventoryItem($productId, $inventoryItemId);

        if ($inventoryItemId !== null) {
            $invItem = $this->inventory->findItemById($inventoryItemId);
            if ($invItem !== null) {
                foreach ($this->menu->variantsByProduct($productId) as $variant) {
                    $this->recipes->updateVariantCostPrice((int) $variant['id'], (string) $invItem['weighted_cost']);
                }
            }
        }

        $this->audit->log(
            'recipes.direct_item_linked',
            'product',
            $productId,
            null,
            ['direct_inventory_item_id' => $inventoryItemId],
            $this->auth->id(),
            $this->resolveBranchId(),
            $ipAddress,
            $userAgent
        );
    }

    /**
     * Explode all raw/packaging inventory requirements (in each item's base_unit_id)
     * for a sold variant + its selected add-ons.
     *
     * @param array<int, int> $addonIds
     * @return array<int, string> Map of inventory_item_id => base_quantity (scale 3)
     */
    public function explodeOrderItemRequirements(int $productId, int $variantId, array $addonIds, string $orderQty): array
    {
        $qty = Money::normalize($orderQty, 3);
        if (!Money::isPositive($qty, 3)) {
            return [];
        }

        $factorMap = $this->inventory->allConversionFactors();
        $requirements = [];

        $variantRecipe = $this->recipes->findByVariantId($variantId);
        if ($variantRecipe !== null) {
            $yield = Money::normalize((string) $variantRecipe['yield_quantity'], 3);
            $scale = bcdiv($qty, $yield, self::CALC_SCALE);
            $this->explodeRecipeRecursive((int) $variantRecipe['id'], $scale, $factorMap, $requirements, []);
        } else {
            $directItemId = $this->recipes->findProductDirectInventoryItem($productId);
            if ($directItemId !== null) {
                $requirements[$directItemId] = isset($requirements[$directItemId])
                    ? Money::add($requirements[$directItemId], $qty, 3)
                    : $qty;
            }
        }

        foreach ($addonIds as $addonId) {
            $addonRecipe = $this->recipes->findByAddonId((int) $addonId);
            if ($addonRecipe === null) {
                continue;
            }
            $yield = Money::normalize((string) $addonRecipe['yield_quantity'], 3);
            $scale = bcdiv($qty, $yield, self::CALC_SCALE);
            $this->explodeRecipeRecursive((int) $addonRecipe['id'], $scale, $factorMap, $requirements, []);
        }

        return $requirements;
    }

    /**
     * Explode a single recipe's total base inventory quantities for 1 yield batch (or multiplier).
     *
     * @return array<int, string> Map of inventory_item_id => base_quantity (scale 3)
     */
    public function explodeRecipe(int $recipeId, string $multiplier = '1.000'): array
    {
        $factorMap = $this->inventory->allConversionFactors();
        $requirements = [];
        $this->explodeRecipeRecursive($recipeId, $multiplier, $factorMap, $requirements, []);

        return $requirements;
    }

    /**
     * @param array<string, string> $factorMap
     * @param array<int, string> $requirements
     * @param array<int, bool> $visiting
     */
    private function explodeRecipeRecursive(int $recipeId, string $multiplier, array $factorMap, array &$requirements, array $visiting): void
    {
        if (isset($visiting[$recipeId])) {
            throw new ValidationException(['recipe' => ['Cycle detected while expanding sub-recipe ' . $recipeId . '.']], 'Cycle detected in sub-recipes.');
        }

        $visiting[$recipeId] = true;
        $lines = $this->recipes->itemsForRecipe($recipeId);

        foreach ($lines as $line) {
            $rawQty = bcmul((string) $line['quantity'], $multiplier, self::CALC_SCALE);
            $unitId = (int) $line['unit_id'];

            if ($line['inventory_item_id'] !== null) {
                $itemId = (int) $line['inventory_item_id'];
                $baseUnitId = (int) $line['item_base_unit_id'];
                $converted = $this->convertHighPrecision($rawQty, $unitId, $baseUnitId, $factorMap);
                $rounded = Money::roundHalfUp($converted, 3);

                $requirements[$itemId] = isset($requirements[$itemId])
                    ? Money::add($requirements[$itemId], $rounded, 3)
                    : $rounded;
            } elseif ($line['sub_recipe_id'] !== null) {
                $subId = (int) $line['sub_recipe_id'];
                $subYieldUnitId = (int) $line['sub_yield_unit_id'];
                $subYieldQty = (string) $line['sub_yield_quantity'];

                $neededInSubYieldUnit = $this->convertHighPrecision($rawQty, $unitId, $subYieldUnitId, $factorMap);
                $subMultiplier = bcdiv($neededInSubYieldUnit, $subYieldQty, self::CALC_SCALE);

                $this->explodeRecipeRecursive($subId, $subMultiplier, $factorMap, $requirements, $visiting);
            }
        }
    }

    private function computeRecipeTotalCost(int $recipeId): string
    {
        $reqs = $this->explodeRecipe($recipeId, '1.000');
        $total = '0.0000';

        foreach ($reqs as $invItemId => $baseQty) {
            $item = $this->inventory->findItemById((int) $invItemId);
            if ($item === null) {
                continue;
            }
            $lineCost = Money::mul($baseQty, (string) $item['weighted_cost'], 4);
            $total = Money::add($total, $lineCost, 4);
        }

        return $total;
    }

    /**
     * @param array<int, array<int, int>> $edges
     */
    private function assertNoCyclesStartingFrom(int $startId, array $edges): void
    {
        $visited = [];
        $stack = $edges[$startId] ?? [];

        while ($stack !== []) {
            $node = array_pop($stack);
            if ($node === $startId) {
                throw new ValidationException(['items' => ['Cycle detected in sub-recipes.']], 'Cycle detected in sub-recipes.');
            }
            if (isset($visited[$node])) {
                continue;
            }
            $visited[$node] = true;
            foreach ($edges[$node] ?? [] as $next) {
                $stack[] = $next;
            }
        }
    }

    /**
     * @param array<string, string> $factorMap
     */
    private function convertHighPrecision(string $quantity, int $fromUnitId, int $toUnitId, array $factorMap): string
    {
        if ($fromUnitId === $toUnitId) {
            return $quantity;
        }

        $directKey = $fromUnitId . ':' . $toUnitId;
        if (isset($factorMap[$directKey])) {
            return bcmul($quantity, $factorMap[$directKey], self::CALC_SCALE);
        }

        $inverseKey = $toUnitId . ':' . $fromUnitId;
        if (isset($factorMap[$inverseKey]) && bccomp($factorMap[$inverseKey], '0', self::CALC_SCALE) > 0) {
            return bcdiv($quantity, $factorMap[$inverseKey], self::CALC_SCALE);
        }

        throw new ValidationException(
            ['unit_id' => ["No unit conversion defined between unit {$fromUnitId} and {$toUnitId}."]],
            "No unit conversion defined between unit {$fromUnitId} and {$toUnitId}."
        );
    }

    private function resolveBranchId(): ?int
    {
        $user = $this->auth->user();
        return ($user !== null && !empty($user['branch_id'])) ? (int) $user['branch_id'] : null;
    }

    private function requirePermission(string $permission): void
    {
        if (!$this->auth->can($permission)) {
            throw new AuthorizationException('Permission denied: ' . $permission);
        }
    }
}
