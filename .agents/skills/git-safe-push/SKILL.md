---
name: git-safe-push
description: Commit and push finished work to GitHub main after every task using the guarded script, with Conventional Commits and secret scanning. Use at the end of every task, migration, feature slice or documentation change.
---

# Git Safe Push

## Instructions
1. Confirm hooks are installed: `git config core.hooksPath` → `.githooks`. If not: `bash scripts/git/install-hooks.sh`.
2. `git status --short`; decide the explicit paths that belong to this task. Exclude anything protected (see `secrets-guard`).
3. Run checks (`php -l`, PHPUnit). Update `docs/PROGRESS.md` in the same commit.
4. `bash scripts/git/safe-push.sh "type(scope): imperative summary" path1 path2 …`
5. On failure: read the message; fix the cause; never `--no-verify`; never force-push; on rejection `git pull --rebase origin main`, re-test, retry.
6. Report the short hash and what was pushed.

## Message examples
`feat(pos): add split payment service` · `db(inventory): create stock ledger tables` · `fix(auth): rotate session id on login` · `docs(progress): tick phase 2`

## Constraints
No `git add .`/`-A`, no history rewriting, no branches/tags unless asked, no credentials in remote URLs. If no `origin`, ask the user for the private repo URL.
