#!/usr/bin/env bash
# Makes the review application's code and public files readable by the web
# server again (files 644, directories 755). The scripts run with umask 077 so
# that backups stay private; a release extracted under that umask came out
# 600/700, and Apache answered 403 for every stylesheet and script.
# storage/, .env and the private/ folder keep their own permissions.
source "$(dirname "$0")/guard.sh"
cd "$REVIEW_ROOT"
for p in app bootstrap config database lang resources routes vendor public artisan composer.json composer.lock package.json RELEASE; do
  [ -e "$p" ] || continue
  find "$p" \( -path public/storage -o -path public/.well-known -o -path public/cgi-bin \) -prune -o -type d -exec chmod 755 {} + 
  find "$p" \( -path public/storage -o -path public/.well-known -o -path public/cgi-bin -o -path public/.htaccess \) -prune -o -type f -exec chmod 644 {} +
done
chmod 755 bootstrap/cache 2>/dev/null || true
echo "permissions fixed"
