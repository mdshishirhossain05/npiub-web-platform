#!/usr/bin/env bash
# Read-only baseline of the review deployment. Writes nothing on the server
# except a temporary archive under the private backup base, which is removed
# after it has been streamed back.
source "$(dirname "$0")/guard.sh"
SAFE_KEYS='APP_NAME APP_ENV APP_DEBUG APP_URL ATLAS_EXPERIENCE DB_CONNECTION DB_HOST DB_DATABASE DB_USERNAME CACHE_STORE CACHE_PREFIX SESSION_DRIVER SESSION_DOMAIN SESSION_COOKIE SESSION_SECURE_COOKIE QUEUE_CONNECTION FILESYSTEM_DISK MEDIA_DISK MAIL_MAILER MAIL_HOST MAIL_PORT MAIL_SCHEME MAIL_ENCRYPTION MAIL_USERNAME MAIL_FROM_ADDRESS MAIL_FROM_NAME LOG_CHANNEL LOG_LEVEL IMAGE_DRIVER'

echo "## identity"; whoami; hostname; date -u
echo "## document roots"
echo "review:     $REVIEW_DOCROOT"
echo "review app: $REVIEW_ROOT"
echo "production: ${PROD_DOCROOT:-unknown}"
echo "staging:    ${STAGING_DOCROOT:-unknown}"
ls -ld "$REVIEW_ROOT" "$REVIEW_ROOT/public" "$REVIEW_ROOT/public/storage" "$REVIEW_ROOT/storage/app/public" 2>&1
echo "public/storage -> $(readlink -f "$REVIEW_ROOT/public/storage" 2>/dev/null)"
echo "storage/app/public -> $(readlink -f "$REVIEW_ROOT/storage/app/public" 2>/dev/null)"
echo "## php"; echo "$PHP_BIN"; "$PHP_BIN" -v | head -1; "$PHP_BIN" -m | tr '\n' ' '; echo
ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null
for t in convert cwebp jpegoptim pngquant optipng node composer mysqldump sqlite3; do printf '%s: %s\n' "$t" "$(command -v $t || echo missing)"; done
echo "## env (non-secret keys only)"
for k in $SAFE_KEYS; do printf '%s=%s\n' "$k" "$(env_get "$k")"; done
echo "secret keys present: $(grep -oE '^[A-Z_]*(PASSWORD|SECRET|KEY|TOKEN)[A-Z_]*=' "$REVIEW_ROOT/.env" | tr -d '=' | tr '\n' ' ')"
DBC="$(env_get DB_CONNECTION)"; DBD="$(env_get DB_DATABASE)"
if [ "$DBC" = sqlite ]; then echo "sqlite real path: $(readlink -f "$DBD")"; ls -la "$(readlink -f "$DBD")"; fi
echo "## caches"; ls -la "$REVIEW_ROOT/bootstrap/cache/"
echo "## git"; if [ -d "$REVIEW_ROOT/.git" ]; then git -C "$REVIEW_ROOT" log -3 --format='%H %ci %s'; git -C "$REVIEW_ROOT" branch -vv | head; git -C "$REVIEW_ROOT" remote -v | sed -E 's#//[^@]*@#//***@#'; git -C "$REVIEW_ROOT" status --short | head -200; else echo "not a git checkout"; fi
echo "## artisan"; (cd "$REVIEW_ROOT" && "$PHP_BIN" artisan --version && "$PHP_BIN" artisan about --only=environment,cache,drivers 2>&1 | head -40 && "$PHP_BIN" artisan migrate:status 2>&1 | tail -25)
echo "## largest dirs"; du -sh "$REVIEW_ROOT"/{app,resources,public,storage,vendor,database} 2>/dev/null
echo "## account disk"; quota -s 2>/dev/null || true; df -h "$HOME" | tail -1
echo "## crontab"; crontab -l 2>/dev/null | sed -E 's/(PASS|KEY|TOKEN)[^ ]*/***/g' || true
echo "## recent laravel errors"; tail -c 6000 "$REVIEW_ROOT/storage/logs/laravel.log" 2>/dev/null | grep -E '^\[' | tail -20 || true
echo "## review backups"; ls -la "$BACKUP_BASE" 2>/dev/null || echo none
