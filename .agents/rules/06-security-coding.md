---
trigger: always_on
---

# Application Security Rules (apply from day one)

- **Auth**: `password_hash(PASSWORD_ARGON2ID|BCRYPT)` / `password_verify` / `password_needs_rehash`. Login rate-limit + lockout; generic error messages; `session_regenerate_id(true)` on login and privilege change; cookies `HttpOnly`, `SameSite=Lax`, `Secure` when HTTPS; idle + absolute session timeout; logout destroys the session.
- **Authorization**: RBAC middleware on every route, deny by default. Permissions are granular keys (`orders.cancel`, `discounts.apply`, `reports.profit.view`…) assigned to roles AND overridable per user, with optional limits (max discount %). Check permission in the service for sensitive actions too (defense in depth). The UI hiding a button is never the control.
- **CSRF**: token on every state-changing request (forms and `fetch` header `X-CSRF-Token`), verified server-side, rotated per session.
- **XSS**: escape all output (`htmlspecialchars` via `e()`), never `innerHTML` with user data (use `textContent`); set CSP (no inline scripts if feasible), `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`.
- **SQL injection**: PDO prepared statements, `ATTR_EMULATE_PREPARES=false`, exceptions on error.
- **Uploads**: validate MIME by content (finfo), extension allowlist (jpg/png/webp), size limit, random filenames, store under `public/uploads/` with PHP execution disabled by `.htaccess`.
- **Input**: validate type/range/length in `Validators` with localized messages; reject unknown fields on critical endpoints.
- **Errors**: production `display_errors=0`; log to `storage/logs` (no secrets/PII/passwords in logs); user sees a generic message + reference code.
- **LAN**: restrict Apache to the café subnet, HTTPS inside LAN when certificates are available, MySQL not reachable from staff devices.
- **Dependencies**: minimal; pin versions in `composer.lock`; run `composer audit` before release; prefer well-maintained libraries.
- **Audit log** is append-only; the app DB user cannot UPDATE/DELETE it.
- **Never** trust client-supplied prices, totals, user ids, branch ids or permissions — recompute/derive them server-side from the session and DB.
