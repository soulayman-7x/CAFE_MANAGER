---
name: customers-loyalty-hr
description: Implement customers, loyalty points and levels, special discounts, employees, attendance, work schedules and employee activity. Use for CRM and HR features (Phase 8) and the employees module in Phase 1.
---

# Customers, Loyalty & HR

## Instructions
1. Customers: name, phone (normalized, unique when present), email, notes, purchase history, lifetime spend, reservation history. Minimal personal data; permissioned access; no export without permission.
2. Loyalty: `loyalty_transactions` ledger (earn/redeem/adjust/expire) — balance = SUM, cached on the customer; levels by spend/points; earn rate and redemption value from settings; redeeming is part of the payment transaction and audited; cannot go negative.
3. Special discounts per customer/level are applied via `PricingService` and respect permission limits.
4. Employees: personal data, job title, hire date, status, linked user (optional). Wage/salary fields visible only with `employees.sensitive.view`.
5. Attendance: check-in/out (manual by manager or PIN on a kiosk screen), lateness/absence rules, schedules, monthly hours report, per-employee activity log from `audit_logs`.

## Tests
Points ledger reconciles with balance; negative redemption rejected; attendance double check-in rejected; sensitive fields hidden from unauthorized roles.
