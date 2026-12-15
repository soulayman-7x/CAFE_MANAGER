# .agents — Antigravity kit for 7X Café Manager

```
AGENTS.md                      entry point (loaded automatically)
.agents/
  rules/        00–08          always-on / model-decision guardrails (flat folder, each < 12k chars)
  skills/       34 skills: 18 domain skills + 16 slash-command skills
                               (/start-project, /phase-0-foundation … /phase-10-security-deployment,
                               /commit-and-push, /security-audit, /new-migration, /phase-gate-review)
                               domain skills:      php-mvc-core, database-migrations, auth-rbac-audit, design-system-ui,
                               menu-tables-reservations, pos-orders-payments, kitchen-bar-realtime,
                               inventory-ledger, recipes-costing, purchasing-suppliers, cash-management,
                               expenses-finance-reports, customers-loyalty-hr, reports-dashboard-export,
                               git-safe-push, secrets-guard, backup-restore-lan-deploy, testing-concurrency
  PERMISSIONS.md               recommended allow/ask/deny lists (you apply them in Antigravity)
.githooks/  pre-commit · commit-msg · pre-push
scripts/git/ install-hooks.sh · safe-push.sh · secret-scan.sh
.gitignore · .gitattributes · .env.example · docs/
```

## Install
1. Copy everything into the **root of the new project repo** (keep hidden files).
2. Save your specification as `docs/PROJECT_SPECIFICATION.md`.
3. `git init -b main` (or clone), `git remote add origin <PRIVATE-GITHUB-URL>`.
4. `bash scripts/git/install-hooks.sh` (on Windows use Git Bash).
5. Apply `.agents/PERMISSIONS.md` in Antigravity settings.
6. Open the folder in Antigravity, start a New Conversation inside the CAFE_MANAGER project, type `/` and confirm the skills appear. Then run `/start-project`.

## Notes
- This kit uses the current default folder `.agents/`. Workflows are shipped as skills (invoked with `/name`) because newer Antigravity versions treat workflows as legacy.
- Rules use the `trigger:` frontmatter (`always_on`, `model_decision`). If your version shows different activation options, adjust them in the Rules panel.
- Git hooks and `.gitignore` protect the repo even if an agent ignores a rule; permissions in Antigravity add a second layer. Neither replaces GitHub secret scanning.
- Direct pushes to `main` have no review step. Use small commits and the phase gates; consider GitHub branch protection later if you add collaborators.
