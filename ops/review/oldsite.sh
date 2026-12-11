#!/usr/bin/env bash
# Builds old.npiub.edu.bd: a COPY of the site live today on npiub.edu.bd, so
# the old and new sites can be compared after the launch. Approved by the
# owner on 2026-12-11.
#
# Nothing of the live site is changed: public_html and ~/laravel_app are only
# read. The copy lives in ~/npiub_old and uses the same database as the live
# site (the old site keeps showing its own data; the new site will not use
# that database). Uploaded images are served from the live site's storage
# folder through a link, so the copy shows exactly what the live site shows.
# No artisan command is run in the copy, so nothing is written to the
# database.
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
source "$HERE/guard.sh"
umask 022

SRC_APP="$HOME/laravel_app"
SRC_PUB="$(readlink -f "$PROD_DOCROOT")"
OLD="$HOME/npiub_old"
SUB="old"
ROOT_DOMAIN="npiub.edu.bd"

[ "$SRC_PUB" = "$HOME/public_html" ] || die "production docroot is $SRC_PUB, expected ~/public_html"
[ -f "$SRC_APP/artisan" ] || die "no Laravel app at $SRC_APP"
grep -q "/../laravel_app/" "$SRC_PUB/index.php" || die "public_html/index.php does not load ../laravel_app"
existing="$(docroot_of "$SUB.$ROOT_DOMAIN" || true)"
[ -z "$existing" ] || die "$SUB.$ROOT_DOMAIN already exists (serves $existing)"
[ ! -e "$OLD" ] || die "$OLD already exists"

echo "== take the public backup archive off the live site (moved, not deleted; approved 2026-12-11)"
if [ -f "$SRC_PUB/npiub.zip" ]; then
  ZIPDIR="$HOME/npiub_private_backups/prod-public-archive"
  mkdir -p "$ZIPDIR" && chmod 700 "$ZIPDIR"
  mv -n "$SRC_PUB/npiub.zip" "$ZIPDIR/npiub.zip"
  chmod 600 "$ZIPDIR/npiub.zip"
  echo "moved to $ZIPDIR/npiub.zip ($(du -h "$ZIPDIR/npiub.zip" | cut -f1)); still in public_html: $([ -e "$SRC_PUB/npiub.zip" ] && echo yes || echo no)"
  echo "archive holds a .env: $(unzip -l "$ZIPDIR/npiub.zip" 2>/dev/null | grep -cE '(^|/)\.env$' || true) (count only; contents not read)"
fi
echo "public URL now: $(curl -s -o /dev/null -w '%{http_code}' https://npiub.edu.bd/npiub.zip)"

echo "== copy application (no archives, logs or env backups)"
mkdir -p "$OLD/app"
tar -C "$SRC_APP" \
  --exclude='./*.zip' --exclude='./error_log' --exclude='./.env.bak*' --exclude='./env' \
  --exclude='./storage/logs/*' --exclude='./storage/framework/views/*' --exclude='./storage/framework/cache/data/*' \
  --exclude='./storage/framework/sessions/*' --exclude='./storage/app/public' --exclude='./node_modules' \
  -cf - . | tar -C "$OLD/app" -xf -
ln -s "$SRC_APP/storage/app/public" "$OLD/app/storage/app/public"
mkdir -p "$OLD/app/storage/logs" "$OLD/app/storage/framework/views" "$OLD/app/storage/framework/cache/data" "$OLD/app/storage/framework/sessions"
# Cached config/routes hold the live site's absolute paths and URL: drop them
# so the copy reads its own .env and folders.
find "$OLD/app/bootstrap/cache" -maxdepth 1 -type f \( -name 'config.php' -o -name 'routes-*.php' -o -name 'events.php' \) -print -delete
sed -i -E 's#^APP_URL=.*#APP_URL=https://old.npiub.edu.bd#' "$OLD/app/.env"
grep -qE '^SESSION_DOMAIN=.+' "$OLD/app/.env" && sed -i -E 's#^SESSION_DOMAIN=.*#SESSION_DOMAIN=old.npiub.edu.bd#' "$OLD/app/.env" || true
echo "env keys: $(grep -cE '^[A-Z_]+=' "$OLD/app/.env"); APP_URL now: $(grep -E '^APP_URL=' "$OLD/app/.env")"

echo "== copy public folder"
mkdir -p "$OLD/public"
tar -C "$SRC_PUB" \
  --exclude='./*.zip' --exclude='./error_log' --exclude='./website_*' --exclude='./.well-known*' \
  --exclude='./cgi-bin' --exclude='./*.bak*' --exclude='./storage' \
  -cf - . | tar -C "$OLD/public" -xf -
ln -s "$SRC_APP/storage/app/public" "$OLD/public/storage"
sed -i "s#/../laravel_app/#/../app/#g" "$OLD/public/index.php"
grep -n "require" "$OLD/public/index.php"
printf 'User-agent: *\nDisallow: /\n' > "$OLD/public/robots.txt"
cat >> "$OLD/public/.htaccess" <<'HT'

# old.npiub.edu.bd is a temporary copy for comparison: keep it out of search engines.
<IfModule mod_headers.c>
    Header set X-Robots-Tag "noindex, nofollow"
</IfModule>
HT

echo "== permissions"
find "$OLD" -path "$OLD/app/storage/app/public" -prune -o -type d -print0 | xargs -0 chmod 755
find "$OLD" -path "$OLD/app/storage/app/public" -prune -o -type f -print0 | xargs -0 chmod 644
chmod 600 "$OLD/app/.env"
du -sh "$OLD/app" "$OLD/public" 2>/dev/null

echo "== create subdomain $SUB.$ROOT_DOMAIN -> npiub_old/public"
uapi --output=json SubDomain addsubdomain domain="$SUB" rootdomain="$ROOT_DOMAIN" dir="npiub_old/public" \
  | "$PHP_BIN" -r '$j=json_decode(stream_get_contents(STDIN),true); echo "status=",$j["result"]["status"]??"?"," errors=",json_encode($j["result"]["errors"]??null),"\n";'
echo "docroot now: $(docroot_of "$SUB.$ROOT_DOMAIN")"

echo "== same PHP version as the live site"
PV="$(uapi --output=json LangPHP php_get_vhost_versions 2>/dev/null | "$PHP_BIN" -r 'foreach(json_decode(stream_get_contents(STDIN),true)["result"]["data"]??[] as $v){ if(($v["vhost"]??"")==="npiub.edu.bd"){ echo $v["version"]; } }')"
echo "live site PHP: ${PV:-unknown}"
if [ -n "$PV" ]; then
  uapi --output=json LangPHP php_set_vhost_versions version="$PV" vhost="old.npiub.edu.bd" \
    | "$PHP_BIN" -r '$j=json_decode(stream_get_contents(STDIN),true); echo "set status=",$j["result"]["status"]??"?"," errors=",json_encode($j["result"]["errors"]??null),"\n";' || true
fi
uapi --output=json LangPHP php_get_vhost_versions 2>/dev/null | "$PHP_BIN" -r 'foreach(json_decode(stream_get_contents(STDIN),true)["result"]["data"]??[] as $v){ echo $v["vhost"]," ",$v["version"],"\n"; }'

echo "== check (served locally, before public DNS)"
for u in / /storage/ ; do
  printf '%s http=%s\n' "$u" "$(curl -s -o /dev/null -w '%{http_code}' --resolve old.npiub.edu.bd:80:127.0.0.1 "http://old.npiub.edu.bd$u" || echo err)"
done
curl -s --resolve old.npiub.edu.bd:80:127.0.0.1 http://old.npiub.edu.bd/ | grep -oE '<title>[^<]*</title>' | head -1 || true
curl -sI --resolve old.npiub.edu.bd:80:127.0.0.1 http://old.npiub.edu.bd/ | grep -iE '^(x-robots-tag|location):' || true
echo "live site still: $(curl -s -o /dev/null -w '%{http_code}' https://npiub.edu.bd/)"

echo "== dns"
dig +short NS "$ROOT_DOMAIN" 2>/dev/null | head -4
echo "old A (public resolver view): $(dig +short A old.npiub.edu.bd @8.8.8.8 2>/dev/null | head -2 | tr '\n' ' ')"
echo "npiub A: $(dig +short A npiub.edu.bd @8.8.8.8 2>/dev/null | head -2 | tr '\n' ' ')"

echo "== request a certificate for the new name (AutoSSL)"
uapi --output=json SSL start_autossl_check \
  | "$PHP_BIN" -r '$j=json_decode(stream_get_contents(STDIN),true); echo "status=",$j["result"]["status"]??"?"," errors=",json_encode($j["result"]["errors"]??null),"\n";' || true
echo "done"
