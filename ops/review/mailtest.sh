#!/usr/bin/env bash
# Sends one plain test message from the review site to the owner's approved
# test address, through the review's configured mailer, and reports whether
# the SMTP server accepted it. Also lists recent bounce subjects in the
# review sender's own mailbox. Prints no credentials or tokens.
source "$(dirname "$0")/guard.sh"
cd "$REVIEW_ROOT"
REF="$(date -u +%Y%m%dT%H%M%SZ)"
echo "reference: $REF"
echo "mailer: $(env_get MAIL_MAILER) host=$(env_get MAIL_HOST):$(env_get MAIL_PORT) scheme=$(env_get MAIL_SCHEME) from=$(env_get MAIL_FROM_ADDRESS)"
"$PHP_BIN" artisan tinker --execute='
$to = "mdshishirhossain3@gmail.com";
$ref = "'"$REF"'";
try {
    \Illuminate\Support\Facades\Mail::raw("This is a test message from the NPIUB review website (review.npiub.edu.bd).\n\nReference: $ref\nNo action is needed.", function ($m) use ($to, $ref) {
        $m->to($to)->subject("NPIUB review mail test $ref");
    });
    echo "SMTP accepted the message for $to from ".config("mail.from.address")."\n";
} catch (\Throwable $e) {
    echo "SMTP error: ".get_class($e).": ".substr($e->getMessage(), 0, 400)."\n";
}'
MB="$HOME/mail/review.npiub.edu.bd/notifications"
if [ -d "$MB" ]; then
  echo "## bounce-like messages in the sender mailbox (newest 10, subject and date only)"
  { grep -rlis -E '^Subject:.*(undeliver|delivery status|failure|returned|rejected)' "$MB"/{new,cur} 2>/dev/null | xargs -r ls -t 2>/dev/null | head -10 | while read -r f; do
    printf '%s | %s\n' "$(grep -m1 -i '^Date:' "$f" | cut -c1-60)" "$(grep -m1 -i '^Subject:' "$f" | cut -c1-120)"
  done; } || true
else
  echo "sender mailbox folder not found at the usual cPanel path"
fi
echo "## exim log access"; ls -la /var/log/exim_mainlog 2>&1 | head -1
