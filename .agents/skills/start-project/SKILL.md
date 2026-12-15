---
name: start-project
description: "Run ONLY when the user invokes /start-project. Bootstrap the 7X Café Manager repo from scratch (checks, hooks, skeleton, first push). Run once at the very beginning."
---

# /start-project

1. Confirm `docs/PROJECT_SPECIFICATION.md` exists. If not, stop and ask the user to add it.
2. Check the environment (read-only): `php -v` (≥ 8.3), `composer -V`, `mysql --version`, `git --version`, Node (only for the Tailwind build). Report anything missing; do not install system packages without asking.
3. Ensure a git repo on branch `main` with an `origin` remote. If there is no remote, ask the user for the **private** GitHub URL. Never handle tokens.
4. Run `bash scripts/git/install-hooks.sh`.
5. Verify protection works: `git check-ignore -v .env storage/backups/x.sql public/uploads/x.jpg` must print matches.
6. Create the skeleton from spec §34 (empty folders with `.gitkeep`, `composer.json` with PSR-4 `App\` and `Core\`, `README.md`, `docs/PROGRESS.md`, `docs/DECISIONS.md`). Do not create `.env`; tell the user to copy `.env.example` to `.env` and fill DB credentials themselves.
7. Commit & push: `bash scripts/git/safe-push.sh "chore(core): project skeleton" <explicit paths>`.
8. Report and propose running `/phase-0-foundation`.
