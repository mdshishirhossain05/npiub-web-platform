#!/usr/bin/env bash
# Launches the new website on npiub.edu.bd from the tested review site.
# Approved by the owner on 2026-12-11 ("এখন লাইভ করো"), for an 11:00 Dhaka
# inauguration.
#
#  - The review site, its files and its database are only read.
#  - The old site's app (~/laravel_app) and database are not touched; it keeps
#    running on old.npiub.edu.bd.
#  - New app: ~/npiub_app, new database owdfyvte_npiub_live (a copy of the
#    review database). Its password is generated here and never printed.
#  - public_html's current files are MOVED (not deleted) into the backup
#    folder, so prodrollback.sh <id> restores the old site in seconds.
#  - The home page starts with the inauguration screen switched on.
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
source "$HERE/guard.sh"

ID="$(date -u +%Y%m%dT%H%M%SZ)"
NEW="$HOME/npiub_app"
PUB="$HOME/public_html"
BK="$HOME/npiub_private_backups/prod/$ID"
DBN="owdfyvte_npiub_live"
DBU="owdfyvte_npiublive"
MYSQL="$(command -v mysql)"; MYSQLDUMP="$(command -v mysqldump)"

echo "release id: $ID"
[ "$(readlink -f "$PROD_DOCROOT")" = "$PUB" ] || die "npiub.edu.bd does not serve ~/public_html"
[ ! -e "$NEW" ] || die "$NEW already exists"
[ -f "$HERE/prod.htaccess" ] || die "prod.htaccess missing"
uapi --output=json Mysql list_databases | grep -q "\"$DBN\"" && die "database $DBN already exists"
[ "$(docroot_of old.npiub.edu.bd)" = "$HOME/npiub_old/public" ] || die "old.npiub.edu.bd is not in place"
umask 077; mkdir -p "$BK"; umask 022

uapi_ok() { "$PHP_BIN" -r '$j=json_decode(stream_get_contents(STDIN),true); $s=$j["result"]["status"]??0; echo "  status=$s errors=",json_encode($j["result"]["errors"]??null),"\n"; exit($s==1?0:1);'; }

echo "== 1. new database (copy of review)"
PASS="$(openssl rand -base64 64 | tr -dc 'A-Za-z0-9' | head -c 30)"
uapi --output=json Mysql create_database name="$DBN" | uapi_ok || die "create_database failed"
uapi --output=json Mysql create_user name="$DBU" password="$PASS" | uapi_ok || die "create_user failed"
uapi --output=json Mysql set_privileges_on_database user="$DBU" database="$DBN" privileges="ALL PRIVILEGES" | uapi_ok || die "privileges failed"

RDB="$(env_get DB_DATABASE)"
umask 077
printf '[client]\nuser=%s\npassword=%s\nhost=%s\n' "$(env_get DB_USERNAME)" "$(env_get DB_PASSWORD)" "$(H="$(env_get DB_HOST)"; echo "${H:-localhost}")" > "$BK/r.cnf"
printf '[client]\nuser=%s\npassword=%s\nhost=localhost\n' "$DBU" "$PASS" > "$BK/n.cnf"
umask 022
trap 'rm -f "$BK/r.cnf" "$BK/n.cnf"' EXIT
"$MYSQLDUMP" --defaults-extra-file="$BK/r.cnf" --single-transaction --no-tablespaces --skip-triggers "$RDB" | gzip > "$BK/review-db.sql.gz"
gunzip -c "$BK/review-db.sql.gz" | "$MYSQL" --defaults-extra-file="$BK/n.cnf" "$DBN"
for t in jobs failed_jobs job_batches sessions cache cache_locks password_reset_tokens; do
  "$MYSQL" --defaults-extra-file="$BK/n.cnf" "$DBN" -e "DELETE FROM \`$t\`" 2>/dev/null && echo "  emptied $t" || true
done
"$MYSQL" --defaults-extra-file="$BK/n.cnf" "$DBN" -e "
  UPDATE site_settings SET value='0' WHERE \`group\`='availability' AND \`key\`='offline';
  INSERT INTO site_settings (\`group\`,\`key\`,value,type,created_at,updated_at) VALUES ('launch','ceremony','1','boolean',NOW(),NOW())
    ON DUPLICATE KEY UPDATE value='1', updated_at=NOW();"
echo "  tables: review=$("$MYSQL" --defaults-extra-file="$BK/r.cnf" -N "$RDB" -e 'SHOW TABLES' | wc -l) live=$("$MYSQL" --defaults-extra-file="$BK/n.cnf" -N "$DBN" -e 'SHOW TABLES' | wc -l)"
for t in people pages media users site_settings notices news; do
  echo "  $t: review=$("$MYSQL" --defaults-extra-file="$BK/r.cnf" -N "$RDB" -e "SELECT COUNT(*) FROM \`$t\`" 2>/dev/null) live=$("$MYSQL" --defaults-extra-file="$BK/n.cnf" -N "$DBN" -e "SELECT COUNT(*) FROM \`$t\`" 2>/dev/null)"
done

echo "== 2. application files (copy of review, without its private folder and logs)"
mkdir -p "$NEW"
tar -C "$REVIEW_ROOT" \
  --exclude='./private' --exclude='./.env*' --exclude='./*.before' --exclude='*credential*.txt' --exclude='./node-v*' \
  --exclude='./storage/logs/*' --exclude='./storage/framework/sessions/*' --exclude='./storage/framework/views/*' \
  --exclude='./storage/framework/cache/data/*' --exclude='./public/.htaccess' --exclude='./public/storage' \
  --exclude='./*.zip' --exclude='./*.tar.gz' --exclude='./error_log' \
  -cf - . | tar -C "$NEW" -xf -
find "$NEW/bootstrap/cache" -maxdepth 1 -type f \( -name 'config.php' -o -name 'routes-*.php' -o -name 'events.php' \) -delete
mkdir -p "$NEW/storage/logs" "$NEW/storage/framework/sessions" "$NEW/storage/framework/views" "$NEW/storage/framework/cache/data"
cp "$HERE/prod.htaccess" "$NEW/public/.htaccess"
ln -s "$NEW/storage/app/public" "$NEW/public/storage"
du -sh "$NEW" "$NEW/storage/app/public" 2>/dev/null

echo "== 3. production .env"
umask 077
cp "$REVIEW_ROOT/.env" "$NEW/.env"
umask 022
"$PHP_BIN" -r '
$f=$argv[1]; $set=["APP_ENV"=>"production","APP_DEBUG"=>"false","APP_URL"=>"https://npiub.edu.bd","DB_HOST"=>"localhost","DB_DATABASE"=>$argv[2],"DB_USERNAME"=>$argv[3],"DB_PASSWORD"=>$argv[4]];
$lines=file($f, FILE_IGNORE_NEW_LINES); $seen=[];
foreach($lines as $i=>$l){ if(preg_match("/^([A-Z_]+)=/",$l,$m)){ $k=$m[1];
  if(isset($set[$k])){ $lines[$i]="$k=".$set[$k]; $seen[$k]=1; }
  elseif($k==="SESSION_DOMAIN"){ $lines[$i]="SESSION_DOMAIN="; } } }
foreach($set as $k=>$v){ if(!isset($seen[$k])) $lines[]="$k=$v"; }
file_put_contents($f, implode("\n",$lines)."\n");
' "$NEW/.env" "$DBN" "$DBU" "$PASS"
chmod 600 "$NEW/.env"
echo "  set: APP_ENV APP_DEBUG APP_URL DB_*; keys still naming review: $(grep -E '^[A-Z_]+=.*review' "$NEW/.env" | cut -d= -f1 | tr '\n' ' ')"
unset PASS

echo "== 4. prepare the app"
find "$NEW" -path "$NEW/storage/app/public" -prune -o -type d -print0 | xargs -0 chmod 755
find "$NEW" -path "$NEW/storage/app/public" -prune -o -type f -print0 | xargs -0 chmod 644
find "$NEW/storage/app/public" -type d -print0 | xargs -0 -r chmod 755
find "$NEW/storage/app/public" -type f -print0 | xargs -0 -r chmod 644
chmod 600 "$NEW/.env"
cd "$NEW"
"$PHP_BIN" artisan config:clear
"$PHP_BIN" artisan migrate --force
"$PHP_BIN" artisan view:cache
"$PHP_BIN" artisan about --only=environment || true
cd "$HOME"

echo "== 5. switch npiub.edu.bd to the new site"
trap 'echo "FAILED during the switch: rolling back"; bash "$HERE/prodrollback.sh" "$ID" || true; rm -f "$BK/r.cnf" "$BK/n.cnf"' ERR
KEEP_RE='^(\.well-known|\.well-knownold|cgi-bin|\.user\.ini|php\.ini|.*\.bak\..*|website_.*)$'
mkdir -p "$BK/public_html_previous"
: > "$BK/moved.txt"
for item in "$PUB"/* "$PUB"/.[!.]*; do
  [ -e "$item" ] || [ -L "$item" ] || continue
  name="$(basename "$item")"
  [[ "$name" =~ $KEEP_RE ]] && continue
  mv "$item" "$BK/public_html_previous/$name" && echo "$name" >> "$BK/moved.txt"
done
echo "  moved aside: $(tr '\n' ' ' < "$BK/moved.txt")"
tar -C "$NEW/public" --exclude='./storage' --exclude='./.htaccess' --exclude='./index.php' -cf - . | tar -C "$PUB" -xf -
cp "$HERE/prod.htaccess" "$PUB/.htaccess"
ln -s "$NEW/storage/app/public" "$PUB/storage"
cat > "$PUB/index.php" <<'PHP'
<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

if (file_exists($maintenance = __DIR__.'/../npiub_app/storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/../npiub_app/vendor/autoload.php';

$app = require_once __DIR__.'/../npiub_app/bootstrap/app.php';
// The web root is public_html, not npiub_app/public.
$app->usePublicPath(__DIR__);
$app->handleRequest(Request::capture());
PHP
chmod 644 "$PUB/index.php" "$PUB/.htaccess"
find "$PUB" -mindepth 1 -maxdepth 1 \( -name 'website_*' -o -name 'cgi-bin' -o -name '.well-known*' \) -prune -o -type d -print0 | xargs -0 -r chmod 755
echo "$ID" > "$BK/RELEASE_ID"
echo "$(date -u +%FT%TZ) golive $ID" >> "$HOME/npiub_private_backups/prod/launches.log"

echo "== 6. verify"
code() { curl -s -o /dev/null -w '%{http_code}' --max-time 30 "$1" || true; }
for i in 1 2 3; do HOME_CODE="$(code https://npiub.edu.bd/)"; [ "$HOME_CODE" = "200" ] && break; sleep 5; done
echo "  https://npiub.edu.bd/ $HOME_CODE"
for u in /board-of-trustees /faculty /chairmans-message /admin/login /sitemap.xml /robots.txt; do echo "  $u $(code "https://npiub.edu.bd$u")"; done
curl -s --max-time 30 https://npiub.edu.bd/ | grep -oE 'id="launch-ceremony"|<title>[^<]*</title>' | head -3 | sed 's/^/  /' || true
echo "  old.npiub.edu.bd $(code http://old.npiub.edu.bd/)  review $(code https://review.npiub.edu.bd/)"
if [ "$HOME_CODE" != "200" ]; then
  echo "HOME PAGE NOT 200: rolling back"
  bash "$HERE/prodrollback.sh" "$ID"
  exit 1
fi
echo "launched $ID"
