---
name: pos-orders-payments
description: Implement the POS and order engine: order types, cart, pricing/tax/discounts, hold/resume, merge, move table, split bill, payments (cash/card/other, mixed, partial), invoices, cancellation, reprint, idempotency and the sale transaction. Use for anything touching orders, order_items, payments or the POS screen.
---

# POS, Orders & Payments

## Instructions
1. `PricingService` (pure, heavily unit-tested): line = (unit_price + addons) × qty − line discount; tax per `tax_rates` (inclusive/exclusive); order discount allocation; rounding policy from settings; returns a full breakdown. The browser never decides totals.
2. `OrderService` public API: `create`, `addItem`, `updateItem`, `removeItem` (before confirm), `setNotes`, `hold`, `resume`, `merge`, `moveTable`, `confirm`, `cancel(reason)`, `complete`. Each mutating call runs in a transaction, writes `order_status_history` and audit.
3. **Confirm = one transaction**: lock order → validate (≥1 item, table free/owned) → snapshot names/prices/taxes/cost → create kitchen tickets (`KitchenService`) → deduct stock (`InventoryService`) → set status. Rollback everything on any failure.
4. `PaymentService`: `pay(order, [methods…])` supports cash/card/other configurable methods, mixed and partial; `payment_status` derived from SUM(payments) vs total; cash lines attach to the open cash session; refunds are negative reversing rows; split bill creates child invoices or item-based sub-payments without altering history.
5. Numbering: `sequences` table with row lock → `YYYYMMDD-BR-0001`. Unique `client_request_uuid` on orders/payments for double-click safety.
6. Invoice: unique number, date/time (Casablanca), cashier, lines, discounts, tax, paid/remaining; print + logged reprint (`invoice_prints`).
7. Cancel/void: permission + reason; reverses stock and cash by new rows; paid-order deletion forbidden for waiters.
8. Statuses are independent (order / payment / kitchen). See rule `05-business-rules`.

## Tests
Double submit → one order; two cashiers same table; discount over limit denied; sale rollback leaves no partial stock/kitchen rows; split + mixed payments sum correctly; reprint logged.
