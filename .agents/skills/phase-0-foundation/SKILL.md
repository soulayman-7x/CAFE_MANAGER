---
name: phase-0-foundation
description: "Run ONLY when the user invokes /phase-0-foundation. Phase 0 — PHP environment, custom MVC core, Router, PDO, migrations runner, auth shell, i18n, base layout."
---

# /phase-0-foundation
Skills: `php-mvc-core`, `database-migrations`, `design-system-ui`, `secrets-guard`.

1. `public/index.php` front controller + Apache `.htaccess` (rewrite, deny sensitive dirs). Push.
2. `core/`: `Application, Router (with ->can()), Request, Response, Session, Auth, Validator, Database (PDO + transaction helper), Controller, Model`. Env loader reading `.env`. Unit-test Router and Validator. Push each cohesive piece.
3. Migrations runner (`php bin/migrate up|status`), `migrations` table, test DB bootstrap. Push.
4. Base migrations: `branches, roles, permissions, role_permissions, user_roles, users, settings, audit_logs, notifications, app_translations`. Push.
5. Auth: login/logout, CSRF, session hardening, login throttling, install CLI creating the first Owner with a runtime-entered password. Push.
6. i18n: `lang/ar`, `lang/fr`, `__()` helper, locale switcher, RTL/LTR layout. Push.
7. Base layout + design tokens + Tailwind build pipeline (local), sidebar/topbar components. Push.

**Acceptance:** fresh clone + `.env` + migrate + install CLI → login works in AR and FR; unauthenticated access redirected; no secret in repo (`/security-audit` clean); tests green; `docs/PROGRESS.md` updated.
