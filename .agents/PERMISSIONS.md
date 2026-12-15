# Recommended Antigravity permissions (set by the USER, not by agents)

Antigravity evaluates `Deny` > `Ask` > `Allow` lists (Settings → Permissions, or `/permissions` in the CLI).
Entries use the `action(target)` form. Exact resource names for file access are shown in the permission UI — confirm them there; the command entries below use the documented `command(prefix)` form.

## Allow (auto-approve)
- `command(bash scripts/git/safe-push.sh)`
- `command(bash scripts/git/secret-scan.sh)`
- `command(git status)` · `command(git diff)` · `command(git log)` · `command(git check-ignore)`
- `command(php -l)` · `command(vendor/bin/phpunit)` · `command(composer install)` · `command(composer audit)`

## Ask (prompt every time)
- `command(git push)` (raw pushes bypass the wrapper; the pre-push hook still protects)
- `command(git commit)` · `command(git add)` · `command(git pull)`
- `command(composer require)` · `command(npm install)` · `command(mysql)` · `command(mysqldump)`
- Any browser action on a domain you did not approve.

## Deny (block)
- `command(git push --force)` · `command(git push -f)` · `command(git push --delete)`
- `command(git reset --hard)` · `command(git clean)` · `command(git filter-branch)` · `command(git rebase)`
- `command(git commit --no-verify)` · `command(git push --no-verify)` · `command(git config core.hooksPath)`
- `command(rm -rf)` · `command(sudo)` · `command(chmod -R 777)`
- `command(curl)` and `command(wget)` piped to a shell
- Reading or writing: `.env`, `.env.*` (except `.env.example`), `*.pem`, `*.key`, `storage/backups/**`, `storage/logs/**`, `public/uploads/**`, `~/.ssh/**`, `~/.aws/**`, `~/.config/gh/**`
- Writing: `.agents/**`, `AGENTS.md`, `.githooks/**`, `scripts/git/**`

## Also check in Settings
- Terminal sandbox ON; non-workspace file access OFF.
- Do not let agents access git-ignored files if that option exists in your version.
- Use a **private** GitHub repository; authenticate with `gh auth login`, Git Credential Manager or an SSH key that YOU configure. Enable GitHub secret scanning + push protection on the repo.
