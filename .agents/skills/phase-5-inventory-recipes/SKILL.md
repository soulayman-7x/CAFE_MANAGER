---
name: phase-5-inventory-recipes
description: "Run ONLY when the user invokes /phase-5-inventory-recipes. Phase 5 — inventory items, units & conversions, stock ledger, recipes, costing, stocktake, waste, alerts."
---

# /phase-5-inventory-recipes
Skills: `inventory-ledger`, `recipes-costing`, `testing-concurrency`.

1. Migrations: `units, unit_conversions, inventory_items, stock_locations, stock_balances, stock_movements, inventory_batches, stocktakes, stocktake_items, recipes, recipe_items`.
2. `InventoryService` (the only writer of movements/balances): receive, consume, adjust, waste, transfer, reverse; row-locked.
3. Recipes by variant, add-on consumption, sub-recipes, cost rollup, margin vs price.
4. Hook `OrderService` → `InventoryService` inside the sale transaction; cancellation reverses exactly.
5. Stocktake workflow with variance → adjustment movements; min-stock and expiry notifications.
6. Tests: 18 g coffee + 150 ml milk + 1 cup deducted for Cappuccino M; concurrent last-unit sale; balance == SUM(movements).

**Acceptance:** zero direct balance edits in code (grep check); ledger reconciles; cost & margin reports match hand calculation.
