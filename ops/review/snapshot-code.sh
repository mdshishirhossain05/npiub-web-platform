#!/usr/bin/env bash
# Streams the review application's source (no secrets, no data) to stdout as a
# tar.gz, for reconciliation with Git. Excludes .env*, databases, dumps,
# uploaded media, logs, caches, vendor, hosting backups and the operator's
# private working folder (private/, which held copies of .env and SMTP files).
source "$(dirname "$0")/guard.sh"
cd "$REVIEW_ROOT"
tar -czf - \
  --exclude='./.env*' --exclude='./.git' --exclude='./vendor' --exclude='./node_modules' \
  --exclude='./storage' --exclude='./public/storage' --exclude='./bootstrap/cache/*.php' \
  --exclude='*.sqlite' --exclude='*.sqlite3' --exclude='*.db' --exclude='*.sql' --exclude='*.sql.gz' \
  --exclude='*.zip' --exclude='*.tar' --exclude='*.tar.gz' --exclude='*.tgz' --exclude='*.bak' \
  --exclude='./error_log' --exclude='*/error_log' --exclude='./composer.phar' \
  --exclude='*.pem' --exclude='*.key' --exclude='./public/build' \
  --exclude='./private' --exclude='*.before' --exclude='*credential*.txt' --exclude='*.log' --exclude='./node-v*' \
  .
