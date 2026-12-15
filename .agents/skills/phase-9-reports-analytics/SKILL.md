---
name: phase-9-reports-analytics
description: "Run ONLY when the user invokes /phase-9-reports-analytics. Phase 9 — final dashboard, reports with filters, charts, PDF/Excel export, print."
---

# /phase-9-reports-analytics
Skills: `reports-dashboard-export`, `design-system-ui`.

1. Dashboard widgets from real queries with date range (sales, orders, average ticket, revenue by method, expenses, estimated profit, in-preparation, tables, top products, low stock, staff performance, period comparison).
2. Reports (period, filter, search, sort, pagination) for sales, purchases, inventory, expenses, profit, debts, cash, staff.
3. Export PDF (Arabic-safe library) and Excel; print views.
4. Performance: indexes verified with `EXPLAIN`; pages < 2 s on LAN with realistic volume.
5. Tests: totals equal raw SQL; permissions hide profit from unauthorized roles.

**Acceptance:** spec §37 step 12–14 pass; exports open correctly in Arabic and French.
