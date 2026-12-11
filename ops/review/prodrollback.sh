#!/usr/bin/env bash
# Puts the previous site back on npiub.edu.bd after golive.sh <id>.
# The new site's files in public_html are moved to the backup folder (not
# deleted) and the old files moved back. ~/npiub_app and its database stay,
# so the launch can be repeated.
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
source "$HERE/guard.sh"
ID="${1:?release id}"
case "$ID" in *[!0-9TZ]*) die "bad id";; esac
PUB="$HOME/public_html"
BK="$HOME/npiub_private_backups/prod/$ID"
[ -s "$BK/moved.txt" ] || die "no moved.txt for $ID"
KEEP_RE='^(\.well-known|\.well-knownold|cgi-bin|\.user\.ini|php\.ini|.*\.bak\..*|website_.*)$'
mkdir -p "$BK/public_html_new"
for item in "$PUB"/* "$PUB"/.[!.]*; do
  [ -e "$item" ] || [ -L "$item" ] || continue
  name="$(basename "$item")"
  [[ "$name" =~ $KEEP_RE ]] && continue
  mv "$item" "$BK/public_html_new/$name"
done
while read -r name; do
  [ -n "$name" ] && mv "$BK/public_html_previous/$name" "$PUB/$name"
done < "$BK/moved.txt"
echo "$(date -u +%FT%TZ) rollback $ID" >> "$HOME/npiub_private_backups/prod/launches.log"
echo "restored old site; https://npiub.edu.bd/ -> $(curl -s -o /dev/null -w '%{http_code}' --max-time 30 https://npiub.edu.bd/)"
