#!/usr/bin/env bash
# Hero slide resolution on production.
#   inspect            read-only: slide media sizes and conversions; small previews
#   fix <old-file>     replace the slide's picture with the full-size original from
#                      the old site's storage (old file kept; previous media backed up)
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
source "$HERE/guard.sh"
MODE="${1:-inspect}"; SRC="${2:-}"
APP="$HOME/npiub_app"; OLDST="$HOME/laravel_app/storage/app/public"
OUTD="$HERE/previews"; mkdir -p "$OUTD"
cd "$APP"
"$PHP_BIN" artisan tinker --execute='
$mode = "'"$MODE"'"; $src = "'"$SRC"'"; $outd = "'"$OUTD"'"; $old = "'"$OLDST"'";
foreach (\App\Models\Slider::query()->get() as $s) {
  foreach ($s->getMedia("image") as $m) {
    $p = $m->getPath(); [$w,$h] = @getimagesize($p) ?: [0,0];
    echo "slider {$s->id} active=".(int)($s->is_active ?? 1)." media {$m->id} file={$m->file_name} original={$w}x{$h} bytes=".filesize($p)." updated={$m->updated_at}\n";
    foreach ($m->getGeneratedConversions() as $c => $done) { if ($done) { $cp = $m->getPath($c); [$cw,$ch] = @getimagesize($cp) ?: [0,0]; echo "   $c {$cw}x{$ch}\n"; } }
    @copy($m->getPath("phone") ?: $p, "$outd/new-slider-{$s->id}.jpg");
  }
}
if ($mode === "inspect") {
  $files = glob("$old/gallery_images/*") ?: []; usort($files, fn($a,$b) => filemtime($b) <=> filemtime($a));
  foreach (array_slice($files, 0, 6) as $f) { [$w,$h] = @getimagesize($f) ?: [0,0]; echo "old gallery ".basename($f)." {$w}x{$h} ".date("Y-m-d H:i", filemtime($f))."\n"; }
}
if ($mode === "fix") {
  $file = "$old/gallery_images/".basename($src);
  if (!is_file($file)) { echo "no such old file\n"; exit(1); }
  $s = \App\Models\Slider::query()->orderBy("id")->first();
  $prev = $s->getFirstMedia("image");
  $bk = getenv("HOME")."/npiub_private_backups/prod/slider-media-".date("Ymd\THis");
  if ($prev) { @mkdir($bk, 0700, true); copy($prev->getPath(), "$bk/".$prev->file_name); file_put_contents("$bk/media.json", json_encode($prev->toArray())); }
  $s->addMedia($file)->preservingOriginal()->usingName($prev?->name ?: "Hero")->toMediaCollection("image");
  $m = $s->fresh()->getFirstMedia("image"); [$w,$h] = getimagesize($m->getPath());
  echo "new media {$m->id} original={$w}x{$h}; previous backed up to $bk\n";
  foreach ($m->getGeneratedConversions() as $c => $done) { echo "   $c ".($done ? implode("x", array_slice(getimagesize($m->getPath($c)),0,2)) : "pending")."\n"; }
}
'
if [ "$MODE" = "inspect" ]; then
  f="$(ls -t "$OLDST"/gallery_images/* | head -1)"
  "$PHP_BIN" -r '$i=imagecreatefromjpeg($argv[1]); $t=imagescale($i,960); imagejpeg($t,$argv[2],80);' "$f" "$OUTD/old-newest.jpg" 2>/dev/null || true
fi
cd "$OUTD" && tar -czf - . | base64 -w0 > "$HERE/previews.b64"; echo; echo "previews: $(ls "$OUTD" | tr '\n' ' ')"
