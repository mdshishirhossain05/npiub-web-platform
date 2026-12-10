#!/bin/sh
set -eu
cd /var/www/html
: "${STAGING_REVIEW_PASSWORD:?Set a strong staging-only password}"
if [ "${#STAGING_REVIEW_PASSWORD}" -lt 12 ]; then echo "Staging password must have at least 12 characters" >&2; exit 1; fi
umask 027
printf '%s\n' "$STAGING_REVIEW_PASSWORD" | htpasswd -i -cB /etc/apache2/npiub-review.htpasswd reviewer >/dev/null
chown root:www-data /etc/apache2/npiub-review.htpasswd
chmod 640 /etc/apache2/npiub-review.htpasswd
unset STAGING_REVIEW_PASSWORD
export APP_ENV=production APP_DEBUG=false ATLAS_EXPERIENCE=true
export APP_NAME="NPIUB Design Review"
export APP_URL="https://${RENDER_EXTERNAL_HOSTNAME:-${STAGING_HOST:-review.example.test}}"
export ASSET_URL="$APP_URL"
unset DB_URL DATABASE_URL
export DB_CONNECTION=sqlite
case "${STAGING_CONTENT_MODE:-demo}" in
  demo)
    export APP_KEY="$(php -r 'echo "base64:".base64_encode(random_bytes(32));')"
    export DB_DATABASE=/var/www/html/database/staging.sqlite
    ;;
  imported)
    # An explicitly provisioned, isolated snapshot only. Never point staging
    # at the production database or accept a production application key.
    : "${STAGING_APP_KEY:?Set a separate staging-only APP_KEY}"
    export APP_KEY="$STAGING_APP_KEY"
    export DB_DATABASE=/var/data/npiub-review/database.sqlite
    test -s "$DB_DATABASE" || { echo "Imported staging database is missing" >&2; exit 1; }
    test -d /var/data/npiub-review/public || { echo "Imported staging media is missing" >&2; exit 1; }
    ;;
  *) echo "Unknown staging content mode" >&2; exit 1;;
esac
export SESSION_DRIVER=file SESSION_SECURE_COOKIE=true CACHE_STORE=file QUEUE_CONNECTION=sync MAIL_MAILER=array
export ADMIN_PASSWORD= NPIUB_ADMIN_PASSWORD=
export LOG_CHANNEL=stderr
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
if [ "${STAGING_CONTENT_MODE:-demo}" = demo ]; then
    rm -f "$DB_DATABASE" "$DB_DATABASE-wal" "$DB_DATABASE-shm"
    touch "$DB_DATABASE"
else
    # Preserve the attached snapshot and media on every restart/deployment.
    if [ -d storage/app/public ] && [ ! -L storage/app/public ]; then
        # The repository contains only a tracked .gitignore placeholder.
        # No real content may be removed to make space for the volume.
        if [ -f storage/app/public/.gitignore ]; then rm storage/app/public/.gitignore; fi
        rmdir storage/app/public || { echo "Refusing to replace nonempty local media" >&2; exit 1; }
    fi
    mkdir -p storage/app
    if [ ! -L storage/app/public ]; then ln -s /var/data/npiub-review/public storage/app/public; fi
    test "$(readlink storage/app/public)" = /var/data/npiub-review/public
    chown www-data:www-data /var/data/npiub-review "$DB_DATABASE"
    chown -R www-data:www-data /var/data/npiub-review/public
fi
php -r 'if (!function_exists("imagecreatefromwebp")) exit(1);'
php artisan optimize:clear
php artisan migrate --force
if [ "${STAGING_CONTENT_MODE:-demo}" = demo ]; then
    APP_ENV=local php artisan db:seed --class=ReviewDepartmentSeeder --force
    APP_ENV=local php artisan db:seed --force
    APP_ENV=local php artisan db:seed --class=ShowcaseContentSeeder --force
fi
# Admin access is opt-in and ONLY for the disposable demo database.
# A separate secret is required; Apache's outer review password stays in force.
admin_review=0
if [ -n "${STAGING_ADMIN_PASSWORD:-}" ]; then
    test "${STAGING_CONTENT_MODE:-demo}" = demo || { echo "Demo administrator cannot be enabled on imported content" >&2; exit 1; }
    test "${#STAGING_ADMIN_PASSWORD}" -ge 24 || { echo "Use a strong, unique review admin password" >&2; exit 1; }
    php artisan db:seed --class=StagingReviewAdminSeeder --force
    admin_review=1
fi
unset STAGING_ADMIN_PASSWORD
if [ ! -L public/storage ]; then php artisan storage:link; fi
printf 'ok\n' > public/staging-health
chmod 644 public/staging-health
chown -R www-data:www-data storage bootstrap/cache database
chmod 664 "$DB_DATABASE"
if [ "$admin_review" = 1 ]; then
    apache2ctl configtest -D STAGING_ADMIN_REVIEW
    exec apache2-foreground -D STAGING_ADMIN_REVIEW
fi
apache2ctl configtest
exec apache2-foreground
