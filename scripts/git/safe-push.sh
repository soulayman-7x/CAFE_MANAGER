#!/usr/bin/env bash
# The ONLY way agents publish work. One finished task = one commit = one push to main.
# Usage: bash scripts/git/safe-push.sh "feat(pos): add split payment" path1 [path2 ...]
set -euo pipefail

msg="${1:-}"; shift || true
if [ -z "$msg" ] || [ "$#" -eq 0 ]; then
  echo "usage: safe-push.sh \"type(scope): message\" <explicit paths...>" >&2; exit 2
fi
for p in "$@"; do
  case "$p" in .|./|-A|--all|-u|'*'|:/|/) echo "Refusing blanket staging ('$p'). List explicit files/folders." >&2; exit 2;; esac
done

cd "$(git rev-parse --show-toplevel)"
[ "$(git config core.hooksPath)" = ".githooks" ] || { echo "Hooks not installed. Run: bash scripts/git/install-hooks.sh" >&2; exit 1; }

branch="$(git rev-parse --abbrev-ref HEAD)"
[ "$branch" = "main" ] || { echo "Current branch is '$branch', expected 'main'. Ask the user." >&2; exit 1; }
git remote get-url origin >/dev/null 2>&1 || { echo "No 'origin' remote. Ask the user for the GitHub repository URL (never invent one, never embed tokens)." >&2; exit 1; }

# Optional quality gate
if [ -x vendor/bin/phpunit ] && ls tests/*/*.php >/dev/null 2>&1; then
  echo "Running PHPUnit..."; vendor/bin/phpunit --no-progress
fi

git add -- "$@"
if git diff --cached --quiet; then echo "Nothing to commit for the given paths."; exit 0; fi

echo "Staged files:"; git diff --cached --name-status
git commit -m "$msg"

if git ls-remote --exit-code --heads origin main >/dev/null 2>&1; then
  git pull --rebase --autostash origin main
fi
git push -u origin main
echo "Pushed to origin/main: $(git log -1 --pretty='%h %s')"
