#!/usr/bin/env bash
# Ships a few changed source files (no asset build needed) to the review app
# and then the production app, backing up each file it replaces. If the
# production check fails, production's files are restored.
# Files arrive in ./patch/ next to this script, with repo-relative paths.
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
source "$HERE/guard.sh"
TS="$(date -u +%Y%m%dT%H%M%SZ)"
FILES="$(cd "$HERE/patch" && find . -type f | sed 's#^\./##' | sort)"
echo "patch $TS:"; echo "$FILES" | sed 's/^/  /'
for f in $FILES; do "$PHP_BIN" -l "$HERE/patch/$f" >/dev/null || die "syntax error in $f"; done

apply() { # app_root backup_dir
  local root="$1" bk="$2"
  mkdir -p "$bk"
  for f in $FILES; do
    if [ -f "$root/$f" ]; then mkdir -p "$bk/$(dirname "$f")"; cp -p "$root/$f" "$bk/$f"; else echo "$f" >> "$bk/NEW_FILES"; fi
    mkdir -p "$root/$(dirname "$f")"; cp "$HERE/patch/$f" "$root/$f"; chmod 644 "$root/$f"
  done
  (cd "$root" && "$PHP_BIN" artisan optimize:clear >/dev/null && "$PHP_BIN" artisan view:cache >/dev/null && "$PHP_BIN" artisan route:list --path=launch 2>&1 | grep -E 'launch' | sed 's/^/  /')
}
restore() { # app_root backup_dir
  local root="$1" bk="$2"
  (cd "$bk" && find . -type f ! -name NEW_FILES | sed 's#^\./##' | while read -r f; do cp -p "$bk/$f" "$root/$f"; done)
  [ -f "$bk/NEW_FILES" ] && while read -r f; do rm -f "$root/$f"; done < "$bk/NEW_FILES"
  (cd "$root" && "$PHP_BIN" artisan optimize:clear >/dev/null)
}

echo "== review"
apply "$REVIEW_ROOT" "$BACKUP_BASE/patch-$TS"

echo "== production"
PBK="$HOME/npiub_private_backups/prod/patch-$TS"
apply "$HOME/npiub_app" "$PBK"
code() { curl -s -o /dev/null -w '%{http_code}' --max-time 30 "$1" || true; }
H="$(code https://npiub.edu.bd/)"; S="$(curl -s --max-time 30 https://npiub.edu.bd/launch/status || true)"; A="$(code https://npiub.edu.bd/admin/login)"
W="$(curl -s --max-time 30 https://npiub.edu.bd/ | grep -c 'The new website opens shortly' || true)"
echo "  home=$H (waiting screen: $W) status=$S admin=$A faculty=$(code https://npiub.edu.bd/faculty)"
if [ "$A" != "200" ] || { [ "$H" != "200" ] && [ "$H" != "503" ]; }; then
  echo "production check failed: restoring"; restore "$HOME/npiub_app" "$PBK"
  echo "  after restore home=$(code https://npiub.edu.bd/)"; exit 1
fi
echo "patched $TS"
