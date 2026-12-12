#!/usr/bin/env bash
# Ships a few changed source files to the review app and then the production
# app, backing up each file it replaces. If the production check fails,
# production's files are restored.
# Files arrive in ./patch/ next to this script, with repo-relative paths.
# Optionally ./build.tar.gz (a fresh `npm run build` of public/build) is merged
# into each site's build directory: new hashed files are added and the
# manifest replaced; old hashed files stay so pages already open keep working.
# The previous build directory is copied aside first and restored on failure.
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
source "$HERE/guard.sh"
TS="$(date -u +%Y%m%dT%H%M%SZ)"
FILES="$(cd "$HERE/patch" && find . -type f | sed 's#^\./##' | sort)"
echo "patch $TS:"; echo "$FILES" | sed 's/^/  /'
for f in $FILES; do "$PHP_BIN" -l "$HERE/patch/$f" >/dev/null || die "syntax error in $f"; done

BUILD="$HERE/build.tar.gz"
if [ -f "$BUILD" ]; then
  tar -tzf "$BUILD" > "$HERE/build.list"
  grep -qx 'build/manifest.json' "$HERE/build.list" || die "build.tar.gz has no build/manifest.json"
  echo "with assets: $(grep -c '^build/assets/.' "$HERE/build.list") files"
fi
sync_build() { # public_dir backup_dir
  local pub="$1" bk="$2"
  [ -f "$BUILD" ] || return 0
  [ -d "$pub/build" ] || { echo "  no $pub/build: skipped"; return 0; }
  mkdir -p "$bk/public_build/$(echo "$pub" | tr / _)"
  cp -a "$pub/build" "$bk/public_build/$(echo "$pub" | tr / _)/"
  echo "$pub" >> "$bk/BUILD_DIRS"
  tar -xzf "$BUILD" -C "$pub"
  find "$pub/build" -type d -exec chmod 755 {} + ; find "$pub/build" -type f -exec chmod 644 {} +
  echo "  assets synced into $pub/build"
}
restore_build() { # backup_dir
  local bk="$1"
  [ -f "$bk/BUILD_DIRS" ] || return 0
  while read -r pub; do rm -rf "$pub/build"; cp -a "$bk/public_build/$(echo "$pub" | tr / _)/build" "$pub/build"; echo "  restored $pub/build"; done < "$bk/BUILD_DIRS"
}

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
  restore_build "$bk"
  (cd "$bk" && find . -path ./public_build -prune -o -type f ! -name NEW_FILES ! -name BUILD_DIRS -print | sed 's#^\./##' | while read -r f; do cp -p "$bk/$f" "$root/$f"; done)
  [ -f "$bk/NEW_FILES" ] && while read -r f; do rm -f "$root/$f"; done < "$bk/NEW_FILES"
  (cd "$root" && "$PHP_BIN" artisan optimize:clear >/dev/null)
}

echo "== review"
sync_build "$REVIEW_DOCROOT" "$BACKUP_BASE/patch-$TS"
apply "$REVIEW_ROOT" "$BACKUP_BASE/patch-$TS"

echo "== production"
PBK="$HOME/npiub_private_backups/prod/patch-$TS"
sync_build "$HOME/public_html" "$PBK"
sync_build "$HOME/npiub_app/public" "$PBK"
apply "$HOME/npiub_app" "$PBK"
M="$(curl -s --max-time 30 https://npiub.edu.bd/faculty | grep -oE '/build/assets/[A-Za-z0-9_-]+\.css' | head -1 || true)"
echo "  faculty stylesheet: ${M:-none} $( [ -n "$M" ] && curl -s -o /dev/null -w '%{http_code}' --max-time 30 "https://npiub.edu.bd$M")"
code() { curl -s -o /dev/null -w '%{http_code}' --max-time 30 "$1" || true; }
H="$(code https://npiub.edu.bd/)"; S="$(curl -s --max-time 30 https://npiub.edu.bd/launch/status || true)"; A="$(code https://npiub.edu.bd/admin/login)"
W="$(curl -s --max-time 30 https://npiub.edu.bd/ | grep -c 'The new website opens shortly' || true)"
echo "  home=$H (waiting screen: $W) status=$S admin=$A faculty=$(code https://npiub.edu.bd/faculty)"
if [ "$A" != "200" ] || { [ "$H" != "200" ] && [ "$H" != "503" ]; }; then
  echo "production check failed: restoring"; restore "$HOME/npiub_app" "$PBK"
  echo "  after restore home=$(code https://npiub.edu.bd/)"; exit 1
fi
echo "patched $TS"
