---
name: phase-8-crm-hr
description: "Run ONLY when the user invokes /phase-8-crm-hr. Phase 8 — customers & loyalty, employees, attendance, schedules."
---

# /phase-8-crm-hr
Skills: `customers-loyalty-hr`.

1. Migrations: `customers, loyalty_levels, loyalty_transactions, attendance, work_schedules`.
2. Customers: profile, purchase history, points earn/redeem (ledger, not a bare counter), levels, special discounts, notes.
3. Attendance check-in/out, lateness/absence, hours report, activity log per employee.
4. Integrate loyalty into POS payment step (permissioned).
5. Tests: points ledger reconciles; redeeming cannot go negative.

**Acceptance:** a customer earns/redeems points on an order and the history shows both.
