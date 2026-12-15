---
name: inventory-ledger
description: Implement inventory items, units and conversions, locations, the append-only stock ledger (stock_movements) with derived balances, batches/expiry, stocktakes, waste and alerts. Use for any stock quantity change or inventory screen.
---

# Inventory (Stock Ledger)

## Instructions
1. Tables: `units`, `unit_conversions`, `inventory_items` (type: raw/finished/direct/packaging/supplies, base unit, min stock, track_batches), `stock_locations`, `stock_balances`, `stock_movements`, `inventory_batches`, `stocktakes(+items)`.
2. **`InventoryService` is the ONLY code allowed to write `stock_movements`/`stock_balances`.** API: `receive`, `consume`, `adjust`, `waste`, `transfer`, `reverse(movementId)`. Each call: transaction → `SELECT … FOR UPDATE` on the balance row → insert movement (type, qty signed, unit_cost, reference_type/id, user_id) → update cached balance.
3. All quantities converted to the item's base unit via `UnitConverter` (DECIMAL math, no floats).
4. Cost: weighted average updated on `receive`; consumption movements snapshot the cost at that moment.
5. Negative stock policy from settings (`block|warn|allow`).
6. FEFO consumption when `track_batches`; near-expiry and min-stock notifications (scheduled check or on-read).
7. Stocktake: count sheet → variance vs theoretical → adjustment movements with reason; approve with permission.
8. `bin/stock-reconcile` command proving `SUM(movements) = balance` per item/location.
9. Stock formula: Current = Opening + Incoming − Outgoing + Adjustments.

## Constraints / Tests
Grep must find no `UPDATE stock_balances` outside the repository used by InventoryService. Tests: receive 10 kg then consume 18 g; concurrent consumption of the last unit; reverse restores exact quantity and cost; unit conversion kg↔g, l↔ml.
