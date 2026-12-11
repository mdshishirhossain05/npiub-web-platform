#!/usr/bin/env bash
# Public form QA helper.
#   formcheck.sh check          where form notifications would be sent, and counts
#   formcheck.sh redirect       points form notifications at the approved test
#                               address for a QA run (old value saved privately)
#   formcheck.sh verify <REF>   shows test submissions carrying REF, deletes only
#                               those, and restores the saved notification address
source "$(dirname "$0")/guard.sh"
cd "$REVIEW_ROOT"
MODE="${1:-check}"; REF="${2:-}"
case "$REF" in ''|QA-[A-Za-z0-9-]*) ;; *) die "bad reference" ;; esac
SAVED="$BACKUP_BASE/contact-email.saved"
mkdir -p "$BACKUP_BASE"
"$PHP_BIN" artisan tinker --execute='
$mode = "'"$MODE"'"; $ref = "'"$REF"'"; $saved = "'"$SAVED"'";
if ($mode === "redirect") {
    if (! is_file($saved)) { file_put_contents($saved, (string) App\Models\SiteSetting::where("group", "contact")->where("key", "email")->value("value")); }
    App\Models\SiteSetting::updateOrCreate(["group" => "contact", "key" => "email"], ["value" => "mdshishirhossain3@gmail.com"]);
}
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
    if (is_file($saved)) {
        $old = file_get_contents($saved);
        if ($old === "") { App\Models\SiteSetting::where("group", "contact")->where("key", "email")->delete(); }
        else { App\Models\SiteSetting::updateOrCreate(["group" => "contact", "key" => "email"], ["value" => $old]); }
        unlink($saved);
        echo "notification address restored\n";
    }
}
echo "contact notification address now: ".App\Models\SiteSetting::get("contact", "email")."\n";'
