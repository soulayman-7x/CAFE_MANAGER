---
trigger: model_decision
description: Apply when implementing orders, POS, payments, kitchen tickets, inventory deduction, recipes, purchasing, cash sessions, expenses, profit calculations or any money/stock logic.
---

# Business Rules (non-negotiable)

## Sales / POS
- An order has many items; an item has many add-ons; an order has many payments. **Cannot confirm an order with no items.**
- **Order status, payment status and kitchen status are three independent dimensions.** Suggested: `orders.status` = `draft|open|held|confirmed|completed|cancelled`; `orders.payment_status` = `unpaid|partial|paid|refunded`; kitchen state derives from `kitchen_ticket_items` (`pending→preparing→ready→served`). An order can be Ready but unpaid, or paid before preparation.
- Types: dine-in (needs table), takeaway, delivery. Support: hold/resume, merge orders, move table, split bill, split/mixed/partial payments, item/order discounts, per-item notes.
- Discounts are limited by the user's permission limit (e.g. cashier ≤ X%). Over-limit needs a manager approval recorded in audit.
- Tax: rates are **configurable** (`tax_rates`), never hard-coded; store rate, mode (inclusive/exclusive) and amount on each line. Totals are computed server-side in `OrderService`/`PricingService`; the browser total is display-only.
- Cancel/void requires permission + reason; it creates reversing records (stock, cash), never deletes. Paid orders can't be deleted by waiters. Reprinting an invoice is logged.
- `completed` only when fully paid AND all items served/cancelled.

## Inventory & recipes
- Purchase receipt increases stock **only at actual receipt** (`receive`), not at PO creation.
- Selling deducts recipe components (by variant size + add-ons + sub-recipes), with unit conversion, in the **same DB transaction** as the sale. Decide and document timing (deduct at confirmation vs at payment) once in `docs/DECISIONS.md`; cancellation reverses exactly what was deducted.
- Direct-sale items (bottled drinks) deduct themselves 1:1.
- Waste, spoilage, stocktake variance and manual adjustments are separate movement types with reason + user. Direct balance edits are forbidden.
- Concurrency: two devices selling the last unit must not double-deduct nor create silent negative stock (policy configurable: block / allow-with-warning).
- Batches/expiry: FEFO when batch tracking is on; alerts for min stock and near-expiry.
- Item cost snapshot per movement (weighted-average cost by default); changing a price later never rewrites history.

## Cash
- Each cashier/shift has its own `cash_session` with opening balance. Cash payments/refunds/expenses/withdrawals/deposits link to the open session. A session closes **once**; expected vs actual difference is stored and triggers a notification. Approved movements are corrected only by new, documented correction entries.

## Finance
- `Gross Profit = Net Sales − COGS`; `Operating Profit = Gross Profit − Operating Expenses`.
- **Do not double count**: ingredient purchases are not operating expenses if COGS is derived from consumption. Expense categories flagged `is_cogs=false` for operating reports.
- Management reports ≠ statutory accounting; do not claim double-entry compliance.

## Audit (always)
Log: login/logout/failed login, order create/cancel/void, price change, discount, payment, refund, stock adjustment, cash open/close/movement, permission change, invoice reprint — with user, IP, old/new values, timestamp.
