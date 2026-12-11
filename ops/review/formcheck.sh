#!/usr/bin/env bash
# Public form QA helper.
#   formcheck.sh check          where form notifications would be sent, and counts
#   formcheck.sh verify <REF>   shows test submissions carrying REF, then deletes
#                               only those (QA data this run created)
source "$(dirname "$0")/guard.sh"
cd "$REVIEW_ROOT"
MODE="${1:-check}"; REF="${2:-}"
case "$REF" in ''|QA-[A-Za-z0-9-]*) ;; *) die "bad reference" ;; esac
"$PHP_BIN" artisan tinker --execute='
$mode = "'"$MODE"'"; $ref = "'"$REF"'";
echo "contact notification address: ".(App\Models\SiteSetting::get("contact", "email", config("mail.from.address")) ?: "(none)")."\n";
echo "contact messages: ".App\Models\ContactMessage::count().", admission inquiries: ".App\Models\AdmissionInquiry::count()."\n";
if ($mode === "verify" && $ref !== "") {
    foreach ([App\Models\ContactMessage::class, App\Models\AdmissionInquiry::class] as $m) {
        $rows = $m::where("message", "like", "%$ref%")->get();
        foreach ($rows as $r) { echo class_basename($m)." #{$r->id} received {$r->created_at} from {$r->email}\n"; }
        echo class_basename($m).": found ".$rows->count()."\n";
        $rows->each->forceDelete();
    }
    echo "test submissions removed\n";
}'
