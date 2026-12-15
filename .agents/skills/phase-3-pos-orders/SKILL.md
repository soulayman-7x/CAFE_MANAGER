---
name: phase-3-pos-orders
description: "Run ONLY when the user invokes /phase-3-pos-orders. Phase 3 — POS screen, orders, pricing/tax, discounts, payments, invoices, printing, split bill. The most critical phase."
---

# /phase-3-pos-orders
Skills: `pos-orders-payments`, `testing-concurrency`, `design-system-ui`, `auth-rbac-audit`.

1. Migrations: `orders, order_items, order_item_addons, payments, order_status_history, order_cancellations, invoice_prints, sequences` (+ idempotency keys).
2. `PricingService` (subtotal, discounts, tax inclusive/exclusive, rounding) with exhaustive unit tests.
3. `OrderService`: create, add/edit/remove items before confirm, notes, hold/resume, merge, move table, confirm, cancel (reason+permission).
4. `PaymentService`: cash/card/other, mixed, partial, split payment, split bill; payment_status derived; refunds as reversing rows.
5. POS UI (tablet/desktop friendly), invoice view + 80 mm receipt print + logged reprint.
6. Tests: double-click creates one order; two cashiers on one table; over-limit discount denied; paid order cannot be deleted by a waiter.

**Acceptance:** spec §37 steps 3–9 work manually and by automated Feature tests; audit rows exist for every sensitive action.
