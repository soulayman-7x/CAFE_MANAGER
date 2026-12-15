---
name: recipes-costing
description: Implement recipes per product variant, add-on consumption, sub-recipes, recipe cost, margin analysis and COGS recording at sale time. Use for recipes, recipe_items and any costing or margin calculation.
---

# Recipes & Costing

## Instructions
1. `recipes(product_id, variant_id, name, yield)` + `recipe_items(inventory_item_id | sub_recipe_id, quantity, unit_id)`. Example: Cappuccino Medium = 18 g coffee beans + 150 ml milk + 1 cup.
2. A variant may have its own recipe (sizes differ); an add-on may define extra consumption; sub-recipes (e.g. syrup, dough) are expanded recursively with cycle detection.
3. `RecipeService::explode(variantId, addons, qty)` → list of `{inventory_item_id, base_qty}` used by `OrderService` → `InventoryService::consume`.
4. `CostingService`: recipe cost = Σ(qty × current weighted cost); expose cost vs selling price (ex-tax), margin DH and %; history of cost changes (snapshot on each sale in the movement `unit_cost`).
5. COGS for an order = Σ consumption movements' (qty × unit_cost); stored on `order_items.cogs_snapshot` for reporting without recomputation.
6. UI: recipe editor with live cost and margin, warnings for products without recipe (unless direct-sale).

## Tests
Explosion with size + add-on; sub-recipe cycle rejected; cost changes after a new purchase do not alter old COGS; margin matches hand calculation.
