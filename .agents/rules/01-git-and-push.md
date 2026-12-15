---
trigger: always_on
---

# Git Policy — commit + push to `main` after EVERY completed task

The user requires that **every change is pushed to GitHub on `main` right after each task**. This is mandatory, not optional.

## The only allowed publishing path
```bash
bash scripts/git/safe-push.sh "type(scope): short imperative message" path/one path/two ...
```
It stages ONLY the listed paths, runs the secret scan (+ `php -l`, + PHPUnit if present), commits, `pull --rebase`s, and pushes `origin main`.

## When to run it
- After each finished unit of work: a migration, a service + its tests, a view, a workflow step, a docs update. **Small, atomic commits** (one logical change each).
- Never leave finished work unpushed at the end of a task. Never batch an entire phase into one commit.
- Do not commit broken code: tests/`php -l` must pass first. If the task is only half done, finish a coherent slice first.
- Update `docs/PROGRESS.md` (checkbox + date) **in the same commit** as the work it describes.

## Commit message format (Conventional Commits, enforced by hook)
`<type>(<scope>): <summary>` with types `feat fix docs style refactor perf test build ci chore security db`.
Scope = module (`pos`, `inventory`, `auth`, `kitchen`, `cash`, `db`, `ui`, `core`…). Example: `db(inventory): add stock_movements ledger migration`.

## Hard prohibitions
- NO `git add .`, `git add -A`, `git commit -a`. Stage explicit paths only.
- NO `--force`, `--force-with-lease`, `git reset --hard`, `git push --delete`, `git filter-branch`, `git rebase -i`, history rewriting of pushed commits.
- NO `--no-verify`, no editing/removing `.githooks/` or changing `core.hooksPath`.
- NO new branches or tags unless the user asks (workflow is trunk-based on `main`).
- NO tokens, passwords or credentialed URLs in `git remote`, commit messages, scripts or logs.

## Setup & failure handling
- First time in a fresh clone: `bash scripts/git/install-hooks.sh`. The remote `origin` must already exist; if not, ask the user for the (private) GitHub repo URL. Authentication (gh CLI / credential manager / SSH key) is the user's responsibility — never ask for or handle tokens.
- If the push is rejected: `git pull --rebase origin main`, resolve conflicts carefully (never discard others' work), re-run tests, push again.
- If a hook blocks you: fix the cause. Do not bypass. If it is a confirmed false positive, add `secret-scan:allow` on that line and tell the user why.
- If a secret may already have reached a commit (even locally): STOP, tell the user immediately that it must be rotated; do not rewrite history yourself.
