# AGENTS.md — 7X Café Manager

Read `.agents/rules/` (always-on) before any work. Key points:

1. Source of truth: `docs/PROJECT_SPECIFICATION.md`. Custom PHP 8.3 MVC (Controllers → Services → Repositories), MySQL/InnoDB, Tailwind + Vanilla JS, Arabic RTL + French LTR, MAD, Africa/Casablanca.
2. After **every finished task**: `bash scripts/git/safe-push.sh "type(scope): message" <explicit paths>` → commit + push to `main`. Never `git add .`, never force-push, never `--no-verify`.
3. Never read, print, edit or commit secrets or runtime data: `.env*`, keys, `storage/{backups,logs,sessions,invoices,exports}`, `public/uploads`, DB dumps.
4. Never modify `.agents/`, `AGENTS.md`, `.githooks/`, `scripts/git/`, `.gitignore` without explicit user approval.
5. Money = DECIMAL (no floats); stock = append-only ledger; financial records are never deleted; snapshot prices/taxes/costs at sale time; all sensitive actions audited.
6. Work phase by phase (`/start-project`, `/phase-0-foundation` … — these are skills). Don't build ahead. Ask when the spec is silent or conflicting.
