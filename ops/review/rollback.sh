#!/usr/bin/env bash
# Puts back the release that deploy.sh <id> replaced.
#
#   rollback.sh <release-id>      (see ~/npiub_review_releases/deployments.log)
#
# Moves the current code aside to ~/npiub_review_releases/<id>/rolled-back and
# the kept previous files back into place. Data (.env, storage, database) is
# untouched; a database restore, if ever needed, uses the backup taken before
# that deploy (backup.sh output), and is a separate, deliberate step.
source "$(dirname "$0")/guard.sh"
ID="${1:?release id}"
REL="$HOME/npiub_review_releases/$ID"
[ -f "$REL/swapped.txt" ] || die "no swapped.txt for $ID"
[ -d "$REL/previous" ] || die "no previous release kept for $ID"
OUT="$REL/rolled-back"; mkdir -p "$OUT"
ART() { (cd "$REVIEW_ROOT" && "$PHP_BIN" -d memory_limit=1024M artisan "$@"); }
ART down --retry=30 || true
tac "$REL/swapped.txt" | while read -r p; do
  [ -n "$p" ] || continue
  mkdir -p "$(dirname "$OUT/$p")"
  if [ -e "$REVIEW_ROOT/$p" ] || [ -L "$REVIEW_ROOT/$p" ]; then mv "$REVIEW_ROOT/$p" "$OUT/$p"; fi
  if [ -e "$REL/previous/$p" ] || [ -L "$REL/previous/$p" ]; then mv "$REL/previous/$p" "$REVIEW_ROOT/$p"; fi
done
ART optimize:clear || true
ART view:cache || true
ART up
printf '%s\t%s\t%s\n' "$(date -u +%FT%TZ)" "$ID" "rolled back" >> "$HOME/npiub_review_releases/deployments.log"
echo "rolled back $ID"
