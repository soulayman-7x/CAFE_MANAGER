---
name: phase-1-core-management
description: "Run ONLY when the user invokes /phase-1-core-management. Phase 1 — users, roles & granular permissions, branches, settings, employees, activity log."
---

# /phase-1-core-management
Skills: `auth-rbac-audit`, `customers-loyalty-hr`, `php-mvc-core`.

1. Permission catalog in `config/permissions.php` (keys + descriptions) seeded to DB; default role matrices (Owner, Manager, Cashier, Waiter, Barista, Chef, Stock Manager, Accountant).
2. Per-user overrides and limits (discount %, can-void, can-view-profit). Middleware + service-level checks.
3. CRUD: users, roles, branches, settings (tax rates, currency, receipt header, shift mode, stock policy).
4. Employees (job title, hire date, linked user) and audit-log viewer (filter/search/paginate).
5. Tests: permission denial matrix, privilege change audited, session regenerated.

**Acceptance:** a Cashier cannot open profit reports or cancel paid orders; every permission change appears in the audit log; all screens AR/FR.
