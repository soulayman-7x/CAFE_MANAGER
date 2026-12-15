---
name: phase-7-cash-finance
description: "Run ONLY when the user invokes /phase-7-cash-finance. Phase 7 — cash sessions/shifts, cash movements, expenses, financial reports, profit."
---

# /phase-7-cash-finance
Skills: `cash-management`, `expenses-finance-reports`.

1. Migrations: `cash_sessions, cash_movements, expense_categories, expenses`.
2. Open/close shift (once), expected vs actual, difference recorded + notification; X/Z-style report.
3. Hook cash payments/refunds/expenses/withdrawals/deposits to the open session.
4. Expenses by category with attachments (safe upload); void via correction entry.
5. Reports: sales, purchases, expenses, gross/operating profit (no double counting), cash flow, supplier debt.
6. Tests: cannot sell cash without open session (per setting), cannot close twice, profit formula.

**Acceptance:** spec §37 steps 2, 11, 13 pass; Accountant sees finance, Cashier does not see profit.
