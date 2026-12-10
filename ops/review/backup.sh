#!/usr/bin/env bash
# Private backup of the review application: files (incl. .env and media) and
# database, stored outside every document root with SHA-256 checksums, then
# verified by re-reading the archives. Prints only paths, sizes and hashes.
source "$(dirname "$0")/guard.sh"
TS="$(date -u +%Y%m%dT%H%M%SZ)"; DEST="$BACKUP_BASE/$TS"
mkdir -p "$DEST"; chmod 700 "$BACKUP_BASE" "$DEST"
case "$DEST/" in "$REVIEW_ROOT"/*|"${PROD_DOCROOT:-/nonexistent}"/*|"${STAGING_DOCROOT:-/nonexistent}"/*) die "backup destination inside a site";; esac
cd "$(dirname "$REVIEW_ROOT")"
tar -czf "$DEST/review-app.tar.gz" --exclude="$(basename "$REVIEW_ROOT")/vendor" --exclude="$(basename "$REVIEW_ROOT")/node_modules" "$(basename "$REVIEW_ROOT")"
# Media may live behind a symlink outside the app root; archive its real target too.
MEDIA="$(readlink -f "$REVIEW_ROOT/storage/app/public")"
case "$MEDIA/" in "$REVIEW_ROOT"/*) ;; *) tar -czf "$DEST/review-media.tar.gz" -C "$(dirname "$MEDIA")" "$(basename "$MEDIA")";; esac
DBC="$(env_get DB_CONNECTION)"
if [ "$DBC" = sqlite ]; then
  DBF="$(readlink -f "$(env_get DB_DATABASE)")"
  sqlite3 "$DBF" ".backup '$DEST/review-db.sqlite'" 2>/dev/null || cp -p "$DBF" "$DEST/review-db.sqlite"
  sqlite3 "$DEST/review-db.sqlite" 'PRAGMA integrity_check;' 2>/dev/null || true
  gzip "$DEST/review-db.sqlite"
elif [ "$DBC" = mysql ]; then
  CNF="$(mktemp)"; chmod 600 "$CNF"
  printf '[client]\nuser=%s\npassword=%s\nhost=%s\n' "$(env_get DB_USERNAME)" "$(env_get DB_PASSWORD)" "$(env_get DB_HOST)" > "$CNF"
  mysqldump --defaults-extra-file="$CNF" --single-transaction --routines --no-tablespaces "$(env_get DB_DATABASE)" | gzip > "$DEST/review-db.sql.gz"
  rm -f "$CNF"
fi
cd "$DEST"; sha256sum * > SHA256SUMS; sha256sum -c SHA256SUMS
for f in *.tar.gz; do tar -tzf "$f" > /dev/null && echo "$f lists OK"; done
for f in *.gz; do gzip -t "$f" && echo "$f gzip OK"; done
ls -la "$DEST"; echo "BACKUP_DIR=$DEST"
