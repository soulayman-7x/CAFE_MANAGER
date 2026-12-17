<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Money;
use App\Repositories\InventoryRepository;
use App\Repositories\MenuRepository;
use App\Repositories\RecipeRepository;
use App\Repositories\SettingRepository;

final class CostingService
{
    public function __construct(
        private readonly RecipeService $recipes,
        private readonly RecipeRepository $recipeRepo,
        private readonly InventoryRepository $inventory,
        private readonly MenuRepository $menu,
        private readonly SettingRepository $settings,
    ) {
    }

    /**
     * Calculate live recipe cost breakdown for 1 batch of a recipe.
     *
     * @return array{
     *   recipe_id: int,
     *   total_cost: string,
     *   components: array<int, array{inventory_item_id: int, sku: string, name_ar: string, name_fr: string, unit_symbol: string, quantity: string, unit_cost: string, line_cost: string}>
     * }
     */
    public function calculateRecipeCost(int $recipeId): array
    {
        $reqs = $this->recipes->explodeRecipe($recipeId, '1.000');
        $total = '0.0000';
        $components = [];

        foreach ($reqs as $invItemId => $baseQty) {
            $item = $this->inventory->findItemById((int) $invItemId);
            if ($item === null) {
                continue;
            }
            $unitCost = Money::normalize((string) $item['weighted_cost'], 4);
            $lineCost = Money::mul($baseQty, $unitCost, 4);
            $total = Money::add($total, $lineCost, 4);

            $components[] = [
                'inventory_item_id' => (int) $invItemId,
                'sku' => (string) $item['sku'],
                'name_ar' => (string) $item['name_ar'],
                'name_fr' => (string) $item['name_fr'],
                'unit_symbol' => (string) $item['unit_symbol'],
                'quantity' => $baseQty,
                'unit_cost' => $unitCost,
                'line_cost' => $lineCost,
            ];
        }

        return [
            'recipe_id' => $recipeId,
            'total_cost' => $total,
            'components' => $components,
        ];
    }

    /**
     * Compute ex-tax selling price, current ingredient/direct cost, gross margin (DH), and margin %.
     *
     * @return array{
     *   variant_id: int,
     *   selling_price: string,
     *   net_selling_price: string,
     *   cost_price: string,
     *   margin_amount: string,
     *   margin_percent: string,
     *   has_cost_source: bool
     * }|null
     */
    public function calculateVariantMargin(int $variantId): ?array
    {
        $snap = $this->menu->findVariantSnapshot($variantId);
        if ($snap === null) {
            return null;
        }

        $sellingPrice = Money::normalize((string) $snap['unit_price'], 2);
        $taxEnabled = $this->settings->getValue('tax_enabled', '0') === '1';
        $taxMode = $this->settings->getValue('tax_mode', 'inclusive');
        $taxRate = Money::normalize((string) ($snap['effective_tax_rate'] ?? '0.00'), 2);

        $netPrice = $sellingPrice;
        if ($taxEnabled && $taxMode === 'inclusive' && Money::isPositive($taxRate, 2)) {
            $divisor = Money::add('1.0000', Money::div($taxRate, '100', 4), 4);
            $netPrice = Money::div($sellingPrice, $divisor, 2);
        }

        $costPrice = '0.0000';
        $hasSource = false;

        $variantRecipe = $this->recipeRepo->findByVariantId($variantId);
        if ($variantRecipe !== null) {
            $costData = $this->calculateRecipeCost((int) $variantRecipe['id']);
            $costPrice = $costData['total_cost'];
            $hasSource = true;
        } else {
            $directItemId = $this->recipeRepo->findProductDirectInventoryItem((int) $snap['product_id']);
            if ($directItemId !== null) {
                $invItem = $this->inventory->findItemById($directItemId);
                if ($invItem !== null) {
                    $costPrice = Money::normalize((string) $invItem['weighted_cost'], 4);
                    $hasSource = true;
                }
            }
        }

        $costRounded2 = Money::roundHalfUp($costPrice, 2);
        $marginAmount = Money::sub($netPrice, $costRounded2, 2);
        $marginPercent = Money::isPositive($netPrice, 2)
            ? Money::mul(Money::div($marginAmount, $netPrice, 4), '100', 2)
            : '0.00';

        return [
            'variant_id' => $variantId,
            'selling_price' => $sellingPrice,
            'net_selling_price' => $netPrice,
            'cost_price' => $costPrice,
            'margin_amount' => $marginAmount,
            'margin_percent' => $marginPercent,
            'has_cost_source' => $hasSource,
        ];
    }

    public function refreshVariantCostCache(int $variantId): string
    {
        $margin = $this->calculateVariantMargin($variantId);
        if ($margin === null) {
            return '0.0000';
        }

        $this->recipeRepo->updateVariantCostPrice($variantId, $margin['cost_price']);
        return $margin['cost_price'];
    }
}
