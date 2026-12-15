#!/usr/bin/env bash
# Run once after cloning/creating the repo:  bash scripts/git/install-hooks.sh
set -euo pipefail
root="$(git rev-parse --show-toplevel)"
cd "$root"
git config core.hooksPath .githooks
chmod +x .githooks/* scripts/git/*.sh 2>/dev/null || true
git update-index --chmod=+x .githooks/pre-commit .githooks/commit-msg .githooks/pre-push scripts/git/*.sh 2>/dev/null || true
git config push.default current
git config pull.rebase true
git config core.autocrlf false
echo "Hooks installed: pre-commit (secret scan + php -l), commit-msg (conventional), pre-push (no force/no delete/no secrets)."
