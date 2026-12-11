#!/usr/bin/env bash
# Hero slide resolution on production (read-only): what the home page sends
# for the hero, and 1:1 crops of the same photograph from the old site's
# original and the new site's conversions, for comparison.
set -uo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
source "$HERE/guard.sh"
APP="$HOME/npiub_app"; OLDST="$HOME/laravel_app/storage/app/public"
OUTD="$HERE/previews"; mkdir -p "$OUTD"
cd "$APP"
"$PHP_BIN" artisan tinker --execute='
$outd = "'"$OUTD"'"; $old = "'"$OLDST"'";
$owner = \App\Models\User::where("is_owner", 1)->first();
\Illuminate\Support\Facades\Auth::setUser($owner);
$req = \Illuminate\Http\Request::create("https://npiub.edu.bd/", "GET", [], [], [], ["HTTP_USER_AGENT" => "Mozilla/5.0 Chrome/130"]);
$res = app(\Illuminate\Contracts\Http\Kernel::class)->handle($req);
echo "home status ".$res->getStatusCode()."\n";
if (preg_match("#<script id=\"atlas-data\" type=\"application/json\">(.*?)</script>#s", $res->getContent(), $m)) {
  $d = json_decode(html_entity_decode($m[1]), true);
  foreach ($d["slides"] ?? [] as $i => $s) { echo "slide $i image=".basename($s["image"])." ratio=".($s["ratio"] ?? "-")."\n  srcset=".preg_replace("#https://npiub.edu.bd/storage/#", "", (string)($s["srcset"] ?? "NULL"))."\n"; }
}
foreach (\App\Models\Slider::query()->get() as $s) { $mm = $s->getFirstMedia("image"); if (!$mm) continue;
  foreach (["", "web", "wide", "uhd"] as $c) { $p = $c ? $mm->getPath($c) : $mm->getPath(); echo "slider {$s->id} ".($c ?: "original")." ".implode("x", array_slice(getimagesize($p),0,2))." ".round(filesize($p)/1024)."KB\n"; } }
$s = \App\Models\Slider::query()->orderBy("sort_order")->first(); $mm = $s->getFirstMedia("image");
$oldf = "$old/gallery_images/yB806Zt6EcdjREu2c1ml8PmZ6mx6O8OGNoHRYGH1.jpg";
echo "old original ".round(filesize($oldf)/1024)."KB; new original ".round(filesize($mm->getPath())/1024)."KB; same bytes: ".(md5_file($oldf) === md5_file($mm->getPath()) ? "yes" : "no")."\n";
$crop = function ($srcImg, $w, $out) { $i = imagescale($srcImg, $w); $c = imagecrop($i, ["x" => (int)($w*0.35), "y" => (int)(imagesy($i)*0.35), "width" => 900, "height" => 560]); imagepng($c, $out); };
ini_set("memory_limit", "1024M");
$crop(imagecreatefromjpeg($oldf), 1920, "$outd/old-at1920.png");
$crop(imagecreatefromwebp($mm->getPath("web")), 1920, "$outd/new-web1920.png");
$crop(imagecreatefromjpeg($mm->getPath()), 1920, "$outd/new-original-at1920.png");
echo "crops done\n";
'
cd "$OUTD" && tar -czf - . | base64 -w0 > "$HERE/previews.b64"; echo "previews: $(ls "$OUTD" | tr '\n' ' ')"
