# Database Entity Relationship Diagram (ERD)

> Maintained after every migration. Current scope: **Phase 1 — Core, RBAC, Branches, Employees, Settings, Audit, Notifications, Translations**.

```mermaid
erDiagram
    branches ||--o{ users : "has"
    branches ||--o{ employees : "employs"
    branches ||--o{ settings : "scoped_to"
    branches ||--o{ audit_logs : "records"
    branches ||--o{ notifications : "targets"

    employees |o--o| users : "linked_account"

    users ||--o{ user_roles : "assigned"
    roles ||--o{ user_roles : "granted_to"
    roles ||--o{ role_permissions : "includes"
    permissions ||--o{ role_permissions : "mapped_in"
    roles ||--o{ role_permission_limits : "constrains"
    permissions ||--o{ role_permission_limits : "limited_by"

    users ||--o{ user_permissions : "overrides"
    permissions ||--o{ user_permissions : "overridden_for"
    users ||--o{ user_permission_limits : "custom_limits"
    permissions ||--o{ user_permission_limits : "user_limited"

    users ||--o{ audit_logs : "performs"
    users ||--o{ notifications : "receives"
```

## Notes
- All timestamps are stored as UTC `DATETIME` (`SET time_zone = '+00:00'`) and formatted in PHP for `Africa/Casablanca`.
- `users.employee_id` references `employees(id)` (`ON DELETE RESTRICT`).
- `users.permissions_version` increments whenever a user's roles, overrides, or limits change so active sessions regenerate their session ID cleanly.
- `settings` uses `scope_key` (`'global'` or `'branch:<id>'`) + `setting_key` to enforce uniqueness even when `branch_id` is `NULL`.
- `audit_logs` is append-only; the application DB account should have `INSERT`/`SELECT` only on it.
