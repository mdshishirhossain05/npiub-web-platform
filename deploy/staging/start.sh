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
export APP_KEY="$(php -r 'echo "base64:".base64_encode(random_bytes(32));')"
unset DB_URL DATABASE_URL
export DB_CONNECTION=sqlite DB_DATABASE=/var/www/html/database/staging.sqlite
export SESSION_DRIVER=file SESSION_SECURE_COOKIE=true CACHE_STORE=file QUEUE_CONNECTION=sync MAIL_MAILER=array
export ADMIN_PASSWORD= NPIUB_ADMIN_PASSWORD=
export LOG_CHANNEL=stderr
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
rm -f "$DB_DATABASE" "$DB_DATABASE-wal" "$DB_DATABASE-shm"
touch "$DB_DATABASE"
php -r 'if (!function_exists("imagecreatefromwebp")) exit(1);'
php artisan optimize:clear
php artisan migrate --force
APP_ENV=local php artisan db:seed --class=ReviewDepartmentSeeder --force
APP_ENV=local php artisan db:seed --force
APP_ENV=local php artisan db:seed --class=ShowcaseContentSeeder --force
if [ ! -L public/storage ]; then php artisan storage:link; fi
printf 'ok\n' > public/staging-health
chmod 644 public/staging-health
chown -R www-data:www-data storage bootstrap/cache database
chmod 664 "$DB_DATABASE"
apache2ctl configtest
exec apache2-foreground
