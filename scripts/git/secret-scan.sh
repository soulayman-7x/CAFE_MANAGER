#!/usr/bin/env bash
# Blocks sensitive files and secret-like content from being committed or pushed.
# Usage: secret-scan.sh --staged
#        secret-scan.sh --range <git-range>
# Escape hatch for a CONFIRMED false positive: put "secret-scan:allow" on that line.
set -uo pipefail

mode="${1:---staged}"
range="${2:-}"
G="git -c core.quotepath=false"

if [ "$mode" = "--staged" ]; then
  list_files() { $G diff --cached --name-only --diff-filter=ACMR; }
  file_diff()  { $G diff --cached -U0 --no-color -- "$1"; }
  blob_size()  { git cat-file -s ":$1" 2>/dev/null || echo 0; }
elif [ "$mode" = "--range" ] && [ -n "$range" ]; then
  list_files() { $G diff --name-only --diff-filter=ACMR "$range"; }
  file_diff()  { $G diff -U0 --no-color "$range" -- "$1"; }
  blob_size()  { echo 0; }
else
  echo "usage: secret-scan.sh --staged | --range <git-range>" >&2; exit 2
fi

BLOCKED_PATH='(^|/)(\.env(\..*)?|auth\.json|id_rsa[^/]*|id_ed25519[^/]*|[^/]+\.(pem|key|p12|pfx|jks|kdbx|secret|secrets|sqlite3?|dump|bak))$|^storage/(backups|logs|sessions|invoices|exports|cache)/|^public/uploads/|^config/[^/]+\.local\.php$|^config/secrets\.php$|^\.gemini/'
ALLOWED_PATH='(^|/)\.env\.example$|(^|/)\.gitkeep$'
MAX_BYTES=5242880

read -r -d '' CRED_ASSIGN <<'RX'
(^|[^$A-Za-z0-9_])(DB_PASS(WORD)?|[A-Z0-9_]*(PASSWORD|PASSWD|SECRET|API_?KEY|APP_KEY|PRIVATE_KEY|ACCESS_TOKEN|AUTH_TOKEN|TOKEN))[[:space:]]*(=|:)[[:space:]]*["']?[^[:space:]"'$<{(>\[][^[:space:]"']{7,}
RX
read -r -d '' PHP_LITERAL <<'RX'
\$[A-Za-z_]*(pass(word)?|secret|token|api_?key)[A-Za-z_]*[[:space:]]*=[[:space:]]*["'][^"']{6,}["']
RX
read -r -d '' ARRAY_LITERAL <<'RX'
["'](DB_PASS(WORD)?|[A-Za-z_]*(password|secret|token|api_?key))["'][[:space:]]*=>[[:space:]]*["'][^"']{6,}["']
RX
PLACEHOLDER='example|change_?me|your[_-]|xxxx|placeholder|<[a-z_]+>|\*{3,}|getenv|\$_ENV|\$_SERVER|env\('

labels=(); regexes=(); filter=()
add() { labels+=("$1"); regexes+=("$2"); filter+=("$3"); }
add "private key block"        '-----BEGIN ([A-Z]+ )?PRIVATE KEY' 0
add "AWS access key"           'AKIA[0-9A-Z]{16}' 0
add "GitHub token"             'gh[pousr]_[A-Za-z0-9]{30,}|github_pat_[A-Za-z0-9_]{20,}' 0
add "Google API key"           'AIza[0-9A-Za-z_-]{35}' 0
add "Slack token"              'xox[baprs]-[0-9A-Za-z-]{10,}' 0
add "generic sk- key"          'sk-[A-Za-z0-9]{32,}' 0
add "password hash (bcrypt/argon2) — never commit real hashes" '\$2[aby]\$[0-9]{2}\$[./A-Za-z0-9]{53}|\$argon2(id|i|d)\$' 0
add "credential assignment"    "$CRED_ASSIGN" 1
add "PHP literal credential"   "$PHP_LITERAL" 1
add "array literal credential" "$ARRAY_LITERAL" 1

fail=0
report() { printf '\033[31m[secret-scan] BLOCKED:\033[0m %s\n' "$*" >&2; fail=1; }

while IFS= read -r f; do
  [ -z "$f" ] && continue
  if ! printf '%s' "$f" | grep -Eq "$ALLOWED_PATH"; then
    if printf '%s' "$f" | grep -Eq "$BLOCKED_PATH"; then
      report "protected file path: $f"; continue
    fi
  fi
  size=$(blob_size "$f")
  if [ "${size:-0}" -gt "$MAX_BYTES" ]; then report "file larger than 5MB: $f"; continue; fi

  added=$(file_diff "$f" | grep -E '^\+' | grep -vE '^\+\+\+' | grep -v 'secret-scan:allow' || true)
  [ -z "$added" ] && continue
  for i in "${!regexes[@]}"; do
    m=$(printf '%s\n' "$added" | grep -Ei -e "${regexes[$i]}" || true)
    if [ -n "$m" ] && [ "${filter[$i]}" = "1" ]; then
      m=$(printf '%s\n' "$m" | grep -viE "$PLACEHOLDER" || true)
    fi
    [ -n "$m" ] && report "${labels[$i]} in $f (value not shown)"
  done
done < <(list_files)

if [ "$fail" -ne 0 ]; then
  cat >&2 <<'MSG'

Commit/push aborted. Do NOT bypass with --no-verify.
- Move the value to .env (git-ignored) and read it via config.
- If a real secret was already committed locally, STOP and tell the user (it must be rotated).
- Only for a CONFIRMED false positive, append  // secret-scan:allow  to that line and tell the user.
MSG
  exit 1
fi
exit 0
