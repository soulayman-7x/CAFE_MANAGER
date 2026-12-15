---
name: phase-6-purchasing
description: "Run ONLY when the user invokes /phase-6-purchasing. Phase 6 — suppliers, purchase orders, goods receipt, supplier invoices, payments and debts, returns."
---

# /phase-6-purchasing
Skills: `purchasing-suppliers`, `inventory-ledger`.

1. Migrations: `suppliers, purchase_orders, purchase_order_items, goods_receipts(+items), supplier_invoices, supplier_payments, purchase_returns`.
2. PO lifecycle draft→sent→partially_received→received→closed/cancelled; receipt creates stock movements + updates weighted cost.
3. Supplier invoices/payments, outstanding balance, aging, price comparison across suppliers, returns reversing stock.
4. Notifications for unpaid supplier invoices.
5. Tests: no stock before receipt; partial receipts; cost average update; return reversal.

**Acceptance:** buying 10 kg coffee then selling drinks shows consistent stock, cost and supplier debt.
