#!/usr/bin/env bash
# Production mail sender for npiub.edu.bd.
# - Always: sender name "NPI University of Bangladesh".
# - If a password arrives on stdin (from the repository secret
#   NOREPLY_MAIL_PASSWORD, entered by the owner in GitHub, never in chat):
#   send as no-reply@npiub.edu.bd through mail.npiub.edu.bd, then send one test
#   message to the approved test address. If that fails, the previous .env is
#   restored. The mailbox password itself is never changed or printed.
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
source "$HERE/guard.sh"
NEW="$HOME/npiub_app"
[ -f "$NEW/.env" ] || die "no production app"
PW="$(cat)"
TS="$(date -u +%Y%m%dT%H%M%SZ)"
BKF="$HOME/npiub_private_backups/prod/env-before-mail-$TS"
umask 077; cp "$NEW/.env" "$BKF"; umask 022

"$PHP_BIN" -r '
$f=$argv[1]; $pw=$argv[2];
$set=["MAIL_FROM_NAME"=>"\"NPI University of Bangladesh\""];
if($pw!==""){ $set+=["MAIL_MAILER"=>"smtp","MAIL_HOST"=>"mail.npiub.edu.bd","MAIL_PORT"=>"465","MAIL_SCHEME"=>"smtps","MAIL_ENCRYPTION"=>"ssl",
  "MAIL_USERNAME"=>"no-reply@npiub.edu.bd","MAIL_PASSWORD"=>"\"".addcslashes($pw,"\"\\\$")."\"","MAIL_FROM_ADDRESS"=>"no-reply@npiub.edu.bd"]; }
$lines=file($f, FILE_IGNORE_NEW_LINES); $seen=[];
foreach($lines as $i=>$l){ if(preg_match("/^([A-Z_]+)=/",$l,$m) && isset($set[$m[1]])){ $lines[$i]=$m[1]."=".$set[$m[1]]; $seen[$m[1]]=1; } }
foreach($set as $k=>$v){ if(!isset($seen[$k])) $lines[]="$k=$v"; }
file_put_contents($f, implode("\n",$lines)."\n");
' "$NEW/.env" "$PW"
chmod 600 "$NEW/.env"
[ -n "$PW" ] && echo "switching sender to no-reply@npiub.edu.bd" || echo "no password given: only the sender name changes"
unset PW

cd "$NEW"
"$PHP_BIN" artisan config:clear >/dev/null
REF="$TS"
OUT="$("$PHP_BIN" artisan tinker --execute='
$to = "mdshishirhossain3@gmail.com"; $ref = "'"$REF"'";
try {
    \Illuminate\Support\Facades\Mail::raw("Test message from npiub.edu.bd.\n\nReference: $ref\nNo action is needed.", function ($m) use ($to, $ref) { $m->to($to)->subject("NPIUB mail test $ref"); });
    echo "SMTP accepted the message for $to from ".config("mail.from.name")." <".config("mail.from.address").">\n";
} catch (\Throwable $e) { echo "SMTP error: ".get_class($e).": ".substr($e->getMessage(), 0, 300)."\n"; }' 2>&1 || true)"
echo "reference: $REF"
echo "$OUT"
if echo "$OUT" | grep -q "SMTP accepted"; then
  echo "kept new mail settings (previous .env saved privately)"
else
  cp "$BKF" "$NEW/.env"; chmod 600 "$NEW/.env"; "$PHP_BIN" artisan config:clear >/dev/null
  echo "test failed: previous mail settings restored"
  exit 1
fi
