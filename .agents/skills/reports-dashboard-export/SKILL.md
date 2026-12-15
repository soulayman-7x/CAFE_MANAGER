---
name: reports-dashboard-export
description: Implement the dashboard and all reports with period filters, search, sorting, pagination, charts, PDF/Excel export and print. Use for Phase 9 and any report/KPI/export work.
---

# Reports, Dashboard & Export

## Instructions
1. Every KPI/report reads real data via report repositories using indexed range queries (`created_at`, `branch_id`, `status`). No hard-coded or demo numbers.
2. Dashboard widgets: today's sales, orders, average ticket, revenue by payment method, expenses, estimated profit, orders in preparation, tables occupied/free, top products, low stock, staff performance, period comparison. Date range picker applies to all.
3. Report contract: `{filters, sort, page, per_page}` → `{rows, totals, meta}`; same query powers screen, PDF, Excel and print. Server-side pagination; exports stream and have a row cap/warning.
4. Libraries (Composer, verify current maintained versions): an Arabic-capable PDF library (mPDF recommended for RTL shaping) and PhpSpreadsheet. Embed Arabic font; test AR and FR output. Save exports temporarily in `storage/exports/` (git-ignored) and delete after download.
5. Charts: lightweight self-hosted library (e.g. Chart.js build in `public/assets/js/vendor/`), data from JSON endpoints.
6. Hide cost/profit panels without `reports.profit.view`.

## Tests
Dashboard totals equal raw SQL aggregates; filters/pagination correctness; PDF/Excel open and show Arabic correctly; EXPLAIN shows index use on the main queries.
