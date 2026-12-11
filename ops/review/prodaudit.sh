#!/usr/bin/env bash
# READ-ONLY look at the live site (npiub.edu.bd), to plan old.npiub.edu.bd and
# the cutover. Writes nothing anywhere except a temporary file under this
# run's own folder; prints no passwords, keys or tokens. Output is encrypted
# by the workflow before upload.
set -uo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
source "$HERE/guard.sh"

section() { printf '\n===== %s =====\n' "$*"; }
safe_env() {
  # Only non-secret keys, by name.
  [ -f "$1" ] || { echo "(no $1)"; return; }
  grep -E '^(APP_NAME|APP_ENV|APP_DEBUG|APP_URL|ATLAS_EXPERIENCE|DB_CONNECTION|DB_HOST|DB_PORT|DB_DATABASE|CACHE_STORE|CACHE_DRIVER|SESSION_DRIVER|QUEUE_CONNECTION|FILESYSTEM_DISK|MAIL_MAILER|MAIL_HOST|MAIL_PORT|MAIL_SCHEME|MAIL_ENCRYPTION|MAIL_FROM_ADDRESS|MAIL_FROM_NAME|LOG_CHANNEL)=' "$1"
  echo "keys present: $(grep -cE '^[A-Z_]+=' "$1")"
}

section "domains"
uapi --output=json DomainInfo list_domains 2>/dev/null | "$PHP_BIN" -r '$j=json_decode(stream_get_contents(STDIN),true)["result"]["data"]??[]; foreach(["main_domain","addon_domains","sub_domains","parked_domains"] as $k){echo "$k: ",json_encode($j[$k]??null),"\n";}'
for d in npiub.edu.bd www.npiub.edu.bd staging.npiub.edu.bd review.npiub.edu.bd old.npiub.edu.bd; do
  echo "$d -> $(docroot_of "$d" || true)"
done
echo "PROD_DOCROOT=$PROD_DOCROOT"

section "disk and limits"
uapi --output=json Quota get_quota_info 2>/dev/null | "$PHP_BIN" -r '$j=json_decode(stream_get_contents(STDIN),true)["result"]["data"]??[]; echo json_encode(array_intersect_key($j,array_flip(["megabytes_used","megabyte_limit","inodes_used","inode_limit"]))),"\n";'
uapi --output=json Mysql get_restrictions 2>/dev/null | "$PHP_BIN" -r 'echo json_encode(json_decode(stream_get_contents(STDIN),true)["result"]["data"]??null),"\n";'
uapi --output=json Mysql list_databases 2>/dev/null | "$PHP_BIN" -r 'foreach(json_decode(stream_get_contents(STDIN),true)["result"]["data"]??[] as $d){echo $d["database"]," ",round(($d["disk_usage"]??0)/1048576,1)," MB users=",implode(",",$d["users"]??[]),"\n";}'
df -h "$HOME" 2>/dev/null | tail -1

section "production document root"
P="$PROD_DOCROOT"
[ -d "$P" ] || { echo "no prod docroot"; exit 0; }
ls -la "$P" | head -60
echo "size: $(du -sh "$P" 2>/dev/null | cut -f1)"
echo "files: $(find "$P" -type f 2>/dev/null | wc -l)"
echo "--- index.php (first 40 lines, comments kept) ---"
head -40 "$P/index.php" 2>/dev/null
echo "--- .htaccess ---"
sed -E 's/(AuthUserFile|Require user).*/\1 [redacted]/' "$P/.htaccess" 2>/dev/null | head -80
[ -f "$P/wp-config.php" ] && echo "WORDPRESS: wp-config.php present"

section "which application serves production"
APP=""
for cand in "$P/.." "$P" $(grep -oE "__DIR__ ?\. ?'[^']+'" "$P/index.php" 2>/dev/null | sed -E "s/__DIR__ ?\. ?'//; s/'$//" | sed -E 's#/(vendor/autoload.php|bootstrap/app.php|storage/framework/maintenance.php)$##' | sort -u | sed "s#^#$P#"); do
  c="$(readlink -f "$cand" 2>/dev/null)"; [ -n "$c" ] && [ -f "$c/artisan" ] && { APP="$c"; break; }
done
echo "laravel app root: ${APP:-none found}"
if [ -n "$APP" ]; then
  ls -la "$APP" | head -50
  echo "--- composer.json name / laravel ---"
  "$PHP_BIN" -r '$c=json_decode(file_get_contents($argv[1]),true); echo ($c["name"]??"?")," laravel=",($c["require"]["laravel/framework"]??"?")," filament=",($c["require"]["filament/filament"]??"-"),"\n";' "$APP/composer.json"
  [ -f "$APP/RELEASE" ] && echo "RELEASE: $(cat "$APP/RELEASE")"
  [ -d "$APP/.git" ] && echo "git: $(git -C "$APP" log -1 --format='%h %ci %s' 2>/dev/null) branch=$(git -C "$APP" rev-parse --abbrev-ref HEAD 2>/dev/null) dirty=$(git -C "$APP" status --porcelain 2>/dev/null | wc -l)"
  echo "--- .env (non-secret keys only) ---"
  safe_env "$APP/.env"
  echo "--- storage ---"
  du -sh "$APP/storage/app/public" "$APP/storage/logs" 2>/dev/null
  echo "public/storage -> $(readlink "$P/storage" 2>/dev/null || echo 'not a link')"
  echo "newest uploads:"; find "$APP/storage/app/public" -type f -printf '%TY-%Tm-%Td %TH:%TM %p\n' 2>/dev/null | sort | tail -5 | sed "s#$APP/##"
  echo "--- migrations on disk (last 5) ---"; ls "$APP/database/migrations" 2>/dev/null | tail -5
fi

section "databases: production vs review (read-only, counts only)"
"$PHP_BIN" "$HERE/prodaudit.php" "${APP:+$APP/.env}" "$REVIEW_ROOT/.env" "$P/wp-config.php"

section "mailboxes on npiub.edu.bd (addresses only)"
uapi --output=json Email list_pops 2>/dev/null | "$PHP_BIN" -r 'foreach(json_decode(stream_get_contents(STDIN),true)["result"]["data"]??[] as $m){echo $m["email"],"\n";}'

section "ssl"
uapi --output=json SSL installed_hosts 2>/dev/null | "$PHP_BIN" -r 'foreach(json_decode(stream_get_contents(STDIN),true)["result"]["data"]??[] as $h){echo implode(",",$h["certificate"]["domains"]??[])," until ",date("Y-m-d",(int)($h["certificate"]["not_after"]??0)),"\n";}'

section "cron"
crontab -l 2>/dev/null | sed -E 's/(password|pass|token)=[^ ]+/\1=[redacted]/Ig'
echo "done"
