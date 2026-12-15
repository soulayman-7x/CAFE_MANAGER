---
name: purchasing-suppliers
description: Implement suppliers, purchase orders, goods receipt, supplier invoices, supplier payments and debts, purchase returns and supplier price comparison. Use for anything under purchasing.
---

# Purchasing & Suppliers

## Instructions
1. Tables: `suppliers`, `purchase_orders`, `purchase_order_items`, `goods_receipts(+items)`, `supplier_invoices`, `supplier_payments`, `purchase_returns(+items)`.
2. PO status: `draft → sent → partially_received → received → closed | cancelled`. Creating/sending a PO does **not** change stock.
3. `receive()` (permission `purchases.receive`): per line quantity, unit, unit cost, expiry/batch → `InventoryService::receive` in the same transaction; weighted cost updated; PO status recalculated.
4. Supplier invoice links to receipts; payments (cash/bank/other) reduce balance; cash payments tie to the open cash session or are recorded as expenses **without double counting** with COGS.
5. Returns create reversing stock movements and a credit on the supplier balance.
6. Reports: supplier balance/aging, price history per item, cheapest supplier comparison. Notification for unpaid invoices near due date.
7. Totals: DECIMAL, tax via configurable rates, no float.

## Tests
No stock before receipt; partial receipts; over-receipt policy; payment cannot exceed balance; return reverses stock and debt.
