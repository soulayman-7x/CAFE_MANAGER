---
name: auth-rbac-audit
description: Implement authentication, sessions, granular RBAC with per-user overrides and limits, approval flows, audit logging and notifications. Use for login, roles, permissions, discount limits, manager approvals, audit_logs and notifications.
---

# Auth, RBAC & Audit

## Instructions
1. **Auth**: `password_hash`/`password_verify`/`needs_rehash`; throttling per username+IP; `must_change_password`; `session_regenerate_id(true)` on login; idle/absolute timeouts; log in/out + failures to audit.
2. **Permissions**: catalog in `config/permissions.php` as `module.action` keys (e.g. `orders.create`, `orders.cancel`, `orders.cancel_paid`, `discounts.apply`, `discounts.over_limit`, `prices.edit`, `reports.profit.view`, `stock.adjust`, `cash.open`, `cash.close`, `invoices.reprint`, `users.manage`, `permissions.manage`). Roles = default sets; users can have `allow`/`deny` overrides; limits stored as `{permission, limit_type, limit_value}` (e.g. cashier max discount 10%).
3. **Enforcement**: route middleware `->can()` + service-level `Auth::authorize()` for sensitive actions + UI visibility. Deny by default. Owner is not hard-coded bypass for audit.
4. **Approval flow**: over-limit discount / void paid order → a manager PIN or login approves; store `approved_by`.
5. **Audit**: `AuditService::log(action, entity_type, entity_id, old, new)` capturing user, branch, IP, user-agent, UTC time; append-only; viewer with filters.
6. **Notifications**: table + polling endpoint; types low_stock, out_of_stock, expiry, supplier_invoice_due, upcoming_reservation, cash_difference, sensitive_cancellation.

## Tests
Permission denial matrix per role; override beats role; limit enforcement; every sensitive action writes an audit row; session fixation test.
