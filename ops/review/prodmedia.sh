#!/usr/bin/env bash
# Re-encodes the home slider's conversions (App\Models\Slider) on review and
# production after a change to Slider::registerMediaConversions. Originals are
# never touched; each slide's current conversions are archived first.
set -uo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
source "$HERE/guard.sh"
TS="$(date -u +%Y%m%dT%H%M%SZ)"
run() { # app_root backup_dir
  local root="$1" bk="$2"; mkdir -p "$bk"
  cd "$root" || return 1
  "$PHP_BIN" artisan tinker --execute '
    foreach (Spatie\MediaLibrary\MediaCollections\Models\Media::where("model_type", App\Models\Slider::class)->get() as $m) {
      echo $m->id, " ", dirname($m->getPath()), "\n";
    }' > "$bk/slides.txt" 2>/dev/null
  echo "  slides: $(wc -l < "$bk/slides.txt")"
  while read -r id dir; do [ -d "$dir/conversions" ] && tar -czf "$bk/conversions-$id.tar.gz" -C "$dir" conversions; done < "$bk/slides.txt"
  "$PHP_BIN" -d memory_limit=1536M artisan media-library:regenerate 'App\Models\Slider' --force -n 2>&1 | tail -2 | sed 's/^/  /'
  while read -r id dir; do
    echo "  media $id: $(cd "$dir/conversions" 2>/dev/null && for f in *; do printf '%s=%sK ' "${f##*-}" "$(( $(stat -c %s "$f") / 1024 ))"; done)"
  done < "$bk/slides.txt"
  "$PHP_BIN" artisan optimize:clear >/dev/null 2>&1 || true
}
echo "== review"; run "$REVIEW_ROOT" "$BACKUP_BASE/media-$TS"
echo "== production"; run "$HOME/npiub_app" "$HOME/npiub_private_backups/prod/media-$TS"
UA='Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36'
echo "home=$(curl -s -A "$UA" -o /dev/null -w '%{http_code}' --max-time 30 https://npiub.edu.bd/)"
echo "done $TS"
