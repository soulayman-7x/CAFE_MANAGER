---
name: commit-and-push
description: "Run ONLY when the user invokes /commit-and-push. Safely commit and push the current finished work to main (run at the end of every task)."
---

# /commit-and-push
1. `git status --short` — review what changed. Identify files that must NOT be committed (see protected paths). If any appear untracked/modified, leave them out and tell the user.
2. Run checks: `php -l` on changed PHP, `vendor/bin/phpunit` (if tests exist). Fix failures first.
3. Ensure `docs/PROGRESS.md` (and `docs/DECISIONS.md`, `.env.example`) are updated for this change.
4. Publish: `bash scripts/git/safe-push.sh "type(scope): summary" <explicit paths>`.
5. If blocked by the secret scan: fix the cause (never `--no-verify`). If the push is rejected: `git pull --rebase origin main`, re-test, push again.
6. Confirm with `git log -1 --stat` and `git status` (clean for the pushed paths). Report the commit hash.
