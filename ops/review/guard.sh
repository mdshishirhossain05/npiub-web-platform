#!/usr/bin/env bash
# Shared guard for every review operation run over SSH.
#
# The HostGator account also hosts the live university site and the staging
# site. Every operation here may only read or write inside the review
# application root, and refuses to run unless the review hostname's real
# document root resolves inside that root. Production and staging paths are
# never written; they are only resolved to prove they are different.
set -euo pipefail
umask 077

REVIEW_HOST="review.npiub.edu.bd"
EXPECTED_ROOT="/home2/owdfyvte/npiub_review"
BACKUP_BASE="$HOME/npiub_private_backups/review"

die() { echo "GUARD: $*" >&2; exit 90; }

docroot_of() {
  # uapi is the cPanel user's own read-only view of the domain configuration.
  uapi --output=json DomainInfo single_domain_data domain="$1" 2>/dev/null \
    | php -r '$j=json_decode(stream_get_contents(STDIN),true); echo $j["result"]["data"]["documentroot"] ?? "";'
}

REVIEW_DOCROOT_RAW="$(docroot_of "$REVIEW_HOST")"
[ -n "$REVIEW_DOCROOT_RAW" ] || die "could not read the document root of $REVIEW_HOST"
REVIEW_DOCROOT="$(readlink -f "$REVIEW_DOCROOT_RAW")"
REVIEW_ROOT="$(readlink -f "$EXPECTED_ROOT")"
[ -d "$REVIEW_ROOT" ] || die "$EXPECTED_ROOT does not exist"
case "$REVIEW_DOCROOT/" in
  "$REVIEW_ROOT"/*) ;;
  *) die "$REVIEW_HOST serves $REVIEW_DOCROOT, which is outside $REVIEW_ROOT" ;;
esac

PROD_DOCROOT="$(readlink -f "$(docroot_of npiub.edu.bd)" 2>/dev/null || true)"
STAGING_DOCROOT="$(readlink -f "$(docroot_of staging.npiub.edu.bd)" 2>/dev/null || true)"
for other in "$PROD_DOCROOT" "$STAGING_DOCROOT"; do
  [ -n "$other" ] || continue
  case "$other/" in "$REVIEW_ROOT"/*) die "another site's document root ($other) is inside the review root" ;; esac
  case "$REVIEW_ROOT/" in "$other"/*) die "the review root is inside another site's document root ($other)" ;; esac
done

PHP_BIN="${PHP_BIN:-}"
if [ -z "$PHP_BIN" ]; then
  for c in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php "$(command -v php || true)"; do
    [ -x "$c" ] && { PHP_BIN="$c"; break; }
  done
fi

# Reads one key from the review .env without echoing anything else.
env_get() { grep -E "^$1=" "$REVIEW_ROOT/.env" 2>/dev/null | tail -1 | cut -d= -f2- | sed -E 's/^"(.*)"$/\1/'; }

export REVIEW_HOST REVIEW_ROOT REVIEW_DOCROOT PROD_DOCROOT STAGING_DOCROOT BACKUP_BASE PHP_BIN
