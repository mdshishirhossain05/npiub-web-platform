#!/usr/bin/env bash
# Read-only admin panel smoke test on the review data (see admincheck.php).
source "$(dirname "$0")/guard.sh"
"$PHP_BIN" -d memory_limit=1024M "$(dirname "$0")/admincheck.php" "$REVIEW_ROOT"
