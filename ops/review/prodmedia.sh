#!/usr/bin/env bash
# Re-encodes media conversions on review and production after a change to a
# model's registerMediaConversions. Originals are never touched; each item's
# current conversions are archived first.
#   MEDIA_MODEL    Slider (default) | Person
#   MEDIA_ONLY     optional conversion name (e.g. portrait)
#   MEDIA_MISSING  1 = only conversions not generated yet
set -uo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
source "$HERE/guard.sh"
TS="$(date -u +%Y%m%dT%H%M%SZ)"
MODEL="${MEDIA_MODEL:-Slider}"; case "$MODEL" in Slider|Person) ;; *) die "model $MODEL not allowed";; esac
ONLY="${MEDIA_ONLY:-}"; [[ "$ONLY" =~ ^[a-z_]*$ ]] || die "bad conversion name"
ARGS=(); [ -n "$ONLY" ] && ARGS+=("--only=$ONLY"); [ "${MEDIA_MISSING:-}" = "1" ] && ARGS+=(--only-missing)
echo "model=$MODEL ${ARGS[*]:-}"
run() { # app_root backup_dir
  local root="$1" bk="$2"; mkdir -p "$bk"
  cd "$root" || return 1
  "$PHP_BIN" artisan tinker --execute '
    foreach (Spatie\MediaLibrary\MediaCollections\Models\Media::where("model_type", App\Models\'"$MODEL"'::class)->get() as $m) {
      echo $m->id, " ", dirname($m->getPath()), "\n";
    }' > "$bk/slides.txt" 2>/dev/null
  echo "  items: $(wc -l < "$bk/slides.txt")"
  while read -r id dir; do [ -d "$dir/conversions" ] && tar -czf "$bk/conversions-$id.tar.gz" -C "$dir" conversions; done < "$bk/slides.txt"
  "$PHP_BIN" -d memory_limit=1536M artisan media-library:regenerate "App\\Models\\$MODEL" ${ARGS[@]+"${ARGS[@]}"} --force -n 2>&1 | tail -2 | sed 's/^/  /'
  [ "$MODEL" = "Slider" ] && while read -r id dir; do
    echo "  media $id: $(cd "$dir/conversions" 2>/dev/null && for f in *; do printf '%s=%sK ' "${f##*-}" "$(( $(stat -c %s "$f") / 1024 ))"; done)"
  done < "$bk/slides.txt"
  [ "$MODEL" = "Person" ] && echo "  portraits now: $(find "$root/storage/app/public" -path '*/conversions/*-portrait.webp' | wc -l)"
  "$PHP_BIN" artisan optimize:clear >/dev/null 2>&1; "$PHP_BIN" artisan optimize >/dev/null 2>&1 || true
}
echo "== review"; run "$REVIEW_ROOT" "$BACKUP_BASE/media-$TS"
echo "== production"; run "$HOME/npiub_app" "$HOME/npiub_private_backups/prod/media-$TS"
UA='Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36'
echo "home=$(curl -s -A "$UA" -o /dev/null -w '%{http_code}' --max-time 30 https://npiub.edu.bd/)"
echo "done $TS"
