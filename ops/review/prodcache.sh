#!/usr/bin/env bash
# Browser caching for npiub.edu.bd. Inserts (or replaces) one marked block at
# the top of ~/public_html/.htaccess and leaves every other line, including
# any cPanel-generated PHP handler, as it is. The previous file is backed up
# and put back if the site stops answering.
#   /build/*            1 year, immutable (Vite file names carry a content hash)
#   images and fonts    30 days (uploads get new file names; logos rarely change)
#   other css/js        1 day
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
source "$HERE/guard.sh"
TS="$(date -u +%Y%m%dT%H%M%SZ)"
F="$HOME/public_html/.htaccess"
[ -f "$F" ] || die "no $F"
BK="$HOME/npiub_private_backups/prod/htaccess-$TS"; mkdir -p "$BK"; cp -p "$F" "$BK/.htaccess"
BLOCK='# BEGIN npiub-cache (ops/review/prodcache.sh)
<IfModule mod_headers.c>
  <FilesMatch "\.(jpe?g|png|gif|webp|avif|svg|ico|woff2?|ttf)$">
    Header set Cache-Control "public, max-age=2592000"
  </FilesMatch>
  <FilesMatch "\.(css|js|mjs)$">
    Header set Cache-Control "public, max-age=86400"
  </FilesMatch>
  <If "%{REQUEST_URI} =~ m#^/build/#">
    Header set Cache-Control "public, max-age=31536000, immutable"
  </If>
</IfModule>
# END npiub-cache'
TMP="$(mktemp)"
{ printf '%s\n\n' "$BLOCK"; sed '/^# BEGIN npiub-cache/,/^# END npiub-cache/d' "$F"; } > "$TMP"
cat "$TMP" > "$F"; rm -f "$TMP"
echo "block written; lines now $(wc -l < "$F") (was $(wc -l < "$BK/.htaccess"))"
UA='Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36'
code() { curl -s -A "$UA" -o /dev/null -w '%{http_code}' --max-time 30 "$1" || true; }
cc() { curl -s -A "$UA" -I --max-time 30 "$1" | tr -d '\r' | grep -i '^cache-control' | head -1 || true; }
sleep 2
H="$(code https://npiub.edu.bd/)"; A="$(code https://npiub.edu.bd/admin/login)"
CSS="$(curl -s -A "$UA" --max-time 30 https://npiub.edu.bd/ | grep -oE '/build/assets/[A-Za-z0-9_-]+\.css' | head -1 || true)"
echo "home=$H admin=$A"
echo "css $CSS: $(cc "https://npiub.edu.bd$CSS")"
echo "crest: $(cc https://npiub.edu.bd/images/logo-160.png)"
echo "home html: $(cc https://npiub.edu.bd/)"
if [ "$H" != "200" ] || [ "$A" != "200" ]; then
  echo "check failed: restoring"; cp -p "$BK/.htaccess" "$F"; echo "after restore home=$(code https://npiub.edu.bd/)"; exit 1
fi
echo "cached $TS (backup $BK)"
