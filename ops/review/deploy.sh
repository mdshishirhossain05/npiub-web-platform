#!/usr/bin/env bash
# Installs a release tarball (built by review-ops.yml from one Git commit) into
# the review application, keeping the release it replaces whole and ready to
# swap back.
#
#   deploy.sh <release.tar.gz> <commit-sha>
#
# Only code is replaced: app, bootstrap, config, database, lang, resources,
# routes, vendor, the top-level PHP files, and public/ except .htaccess (the
# review's Basic Auth), storage (uploaded media) and anything the server added
# (.well-known, cgi-bin). .env, storage/ and the private/ working folder are
# never touched. The replaced files are moved, not deleted, to
# ~/npiub_review_releases/<id>/previous, and rollback.sh <id> moves them back.
# Any failure after the swap starts rolls back automatically.
source "$(dirname "$0")/guard.sh"
set -E

TARBALL="${1:?release tarball}"
SHA="${2:?commit sha}"
ID="$(date -u +%Y%m%dT%H%M%SZ)-${SHA:0:12}"
REL="$HOME/npiub_review_releases/$ID"
STAGE="$REL/new"
PREV="$REL/previous"
mkdir -p "$STAGE" "$PREV/public"
echo "release id: $ID"

tar -xzf "$TARBALL" -C "$STAGE"
for f in artisan vendor/autoload.php public/index.php public/build/manifest.json bootstrap/app.php; do
  [ -e "$STAGE/$f" ] || die "release is missing $f"
done
grep -q "$SHA" "$STAGE/RELEASE" || die "release manifest does not name $SHA"
"$PHP_BIN" -l "$STAGE/bootstrap/app.php" > /dev/null

ART() { (cd "$REVIEW_ROOT" && "$PHP_BIN" -d memory_limit=1024M artisan "$@"); }

SWAPPED=()
swap_in() { # $1 = path relative to the app root
  local p="$1"
  mkdir -p "$(dirname "$PREV/$p")"
  if [ -e "$REVIEW_ROOT/$p" ] || [ -L "$REVIEW_ROOT/$p" ]; then mv "$REVIEW_ROOT/$p" "$PREV/$p"; fi
  mv "$STAGE/$p" "$REVIEW_ROOT/$p"
  SWAPPED+=("$p")
  printf '%s\n' "$p" >> "$REL/swapped.txt"
}

rollback() {
  echo "!! deploy failed; restoring the previous release" >&2
  for ((i=${#SWAPPED[@]}-1; i>=0; i--)); do
    p="${SWAPPED[$i]}"
    rm -rf "$REVIEW_ROOT/$p"
    if [ -e "$PREV/$p" ] || [ -L "$PREV/$p" ]; then mv "$PREV/$p" "$REVIEW_ROOT/$p"; fi
  done
  ART optimize:clear > /dev/null 2>&1 || true
  ART up > /dev/null 2>&1 || true
  echo "rolled back $ID" | tee -a "$REL/status"
  exit 1
}

ART down --retry=30 || true
trap rollback ERR

for d in app bootstrap config database lang resources routes vendor; do
  if [ -e "$STAGE/$d" ]; then swap_in "$d"; fi
done
for f in artisan composer.json composer.lock package.json RELEASE; do
  if [ -e "$STAGE/$f" ]; then swap_in "$f"; fi
done
for item in "$STAGE"/public/* "$STAGE"/public/.[!.]*; do
  if [ ! -e "$item" ]; then continue; fi
  name="$(basename "$item")"
  case "$name" in .htaccess|storage|.well-known|cgi-bin) continue ;; esac
  swap_in "public/$name"
done

# Extracted under umask 077; make code and public files web-readable.
bash "$(dirname "$0")/perms.sh"

# The review's bootstrap/cache held compiled package lists; rebuild them.
mkdir -p "$REVIEW_ROOT/bootstrap/cache"
ART package:discover
ART optimize:clear
ART migrate --force
ART view:cache
# Hero conversions gained wider and portrait sizes. Derived files only: the
# uploaded originals are read, never written.
ART media-library:regenerate "App\\Models\\Slider" --force --no-interaction
trap - ERR
ART up

echo "deployed $SHA as $ID" | tee "$REL/status"
printf '%s\t%s\t%s\n' "$(date -u +%FT%TZ)" "$ID" "$SHA" >> "$HOME/npiub_review_releases/deployments.log"
rm -rf "$STAGE"
ART about --only=environment 2>/dev/null | head -20 || true
