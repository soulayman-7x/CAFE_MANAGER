---
trigger: always_on
---

# Testing, Definition of Done & Working Loop

## Working loop for every task
1. Read the relevant spec section + the matching skill in `.agents/skills/`. State the plan in ≤10 lines (an artifact for big tasks).
2. Implement the **smallest coherent slice** inside the current phase. Don't build later phases early; don't invent features not in the spec — propose them instead.
3. Write/adjust tests (PHPUnit): Unit (pricing, tax, unit conversion, cost), Integration (sale → stock → cash → audit), Security (RBAC denial, CSRF, injection), Concurrency (two simultaneous sales/payments), DB (FK/constraints), UI (AR/FR parity).
4. Run: `php -l` on changed files, `vendor/bin/phpunit`, and manually exercise the screen/API when UI changed.
5. Update docs touched (`docs/PROGRESS.md`, `docs/DECISIONS.md`, ERD/API docs, `.env.example`).
6. `bash scripts/git/safe-push.sh "…" <paths>`.
7. Report briefly: what changed, how verified, what's next, any question for the user.

## Definition of Done (a module is NOT done when the UI merely renders)
- Real DB-backed logic, transactions where money/stock is touched, permissions enforced, audit entries written.
- AR + FR strings, RTL/LTR verified, responsive.
- Tests written and passing; no PHP warnings/notices in logs.
- No secrets, no TODO stubs, no fake data; docs updated; pushed to `main`.

## Phase gate
Do not start phase N+1 until phase N's acceptance checklist in its workflow is ticked in `docs/PROGRESS.md`. Final acceptance = the 14-step scenario in spec §37 runs end-to-end with no manual DB edits.

## Ask the user when
A requirement conflicts, a decision affects money/tax/legal behavior, a destructive/irreversible action is needed, credentials/remote are missing, or the spec is silent on something that changes the schema.
