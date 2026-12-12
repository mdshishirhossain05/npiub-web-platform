<?php

namespace App\Support;

use App\Models\Person;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The best picture a record actually has.
 *
 * Media Library builds a conversion's URL from a naming convention and does not
 * look to see whether the file is there — so asking for a conversion that was
 * never generated returns a perfectly well-formed URL to nothing. The browser
 * then draws an empty frame, and every conclusion drawn from that empty frame
 * is about the wrong thing: a slideshow looks broken when what is missing is
 * one derived file.
 *
 * This happens for a specific and entirely ordinary reason. A conversion added
 * to a model today does not exist for anything uploaded yesterday, because
 * conversions are generated when the file is stored. The originals are intact;
 * only the derivatives are missing, and only for the older rows.
 *
 * So each conversion is offered only if the record says it was generated, and
 * the original is the last resort. `php artisan media-library:regenerate` fills
 * the gaps in properly; this makes the page correct in the meantime, and
 * correct in the general case, since nothing guarantees a queued conversion has
 * finished by the time somebody loads the page.
 */
class Picture
{
    /**
     * The first usable URL: each named conversion in turn, then the original.
     *
     * @param  string  ...$conversions  preferred first
     */
    public static function from(?HasMedia $record, string $collection, string ...$conversions): ?string
    {
        $url = self::of($record, $collection, ...$conversions);

        if ($url !== null) {
            return $url;
        }

        // One person, one face. Somebody holding two posts has a record in each
        // list, and the photograph is usually uploaded to only one of them — so
        // the same man appeared with his portrait among the faculty and with
        // his initials in a grey box at the IQAC. Where the two records have
        // been joined, the other one's picture is his picture.
        //
        // Only when this record has none of its own: a photograph uploaded here
        // is never passed over in favour of another.
        //
        // One look, not a second call to this method. Two records pointing at
        // each other — which the panel does not prevent, and a slip produces —
        // sent it round and round until the process died, taking the page with
        // it. The same trap as profileUrl(), missed here because a photograph
        // is fetched in a different place from a link.
        if ($record instanceof Person) {
            $canonical = $record->canonical();

            if ($canonical->is_active && $canonical->getKey() !== $record->getKey()) {
                return self::of($canonical, $collection, ...$conversions);
            }
        }

        return null;
    }

    /**
     * The same picture at every width that was actually generated.
     *
     * A full-bleed photograph served at one size is the single loudest signal
     * that a site was assembled rather than made. One 1920px file has to cover
     * a 390px phone, which downloads six times the pixels it can draw, and a
     * 1920px laptop at 2× device pixel ratio, which wants 3840 and is handed
     * half of that to stretch. Stretched is what "low resolution" looks like,
     * and it is why a page can be perfectly composed and still read as cheap.
     *
     * The browser picks from this list using the real viewport and the real
     * screen, which is knowledge no server has. Descriptors are the
     * conversions' own widths, so a conversion that was never generated is
     * simply absent rather than a well-formed URL to nothing.
     *
     * @param  array<string, int>  $widths  conversion name => its pixel width
     */
    public static function srcset(?HasMedia $record, string $collection, array $widths, bool $withOriginal = true): ?string
    {
        $media = $record?->getMedia($collection)->first();

        if (! $media instanceof Media) {
            return null;
        }

        return self::mediaSrcset($media, array_keys($widths), $withOriginal);
    }

    /**
     * srcset for one media item from the named conversions, described by the
     * files' real widths. Null when there is no choice to offer.
     *
     * @param  array<int, string>  $conversions
     */
    public static function mediaSrcset(Media $media, array $conversions, bool $withOriginal = true): ?string
    {
        // Descriptors are the generated files' real widths, read from their
        // headers. Conversions only ever reduce, so a smaller original yields
        // files narrower than their names; describing them by name told the
        // browser it had pixels that were not there.
        $sizes = self::conversionWidths($media, $conversions);
        $set = [];

        foreach ($sizes as $conversion => $width) {
            $url = $media->getUrl($conversion);

            if ($url !== '' && ! isset($set[$width])) {
                $set[$width] = $url.' '.$width.'w';
            }
        }

        // The original joins the set when it is wider than every conversion:
        // a 4000px gallery photograph capped at a 1280px "large" left 2x and
        // 3x screens upscaling. The review server carried this change. Not for
        // art-directed crops, whose original has a different shape.
        $original = $withOriginal ? self::fileSize($media, '') : null;

        if ($set && $original && $original[0] > max(array_keys($set))) {
            $set[$original[0]] = $media->getUrl().' '.$original[0].'w';
        }

        ksort($set);

        // One candidate is not a choice; the browser would take it whatever the
        // screen, which is what src already does. Saying so in a srcset only
        // adds a header's worth of bytes to every page that carries it.
        return count($set) > 1 ? implode(', ', $set) : null;
    }

    /**
     * Width / height of a record's original, or null when unknown.
     */
    public static function ratio(?HasMedia $record, string $collection): ?float
    {
        $media = $record?->getMedia($collection)->first();
        $size = $media instanceof Media ? self::fileSize($media, '') : null;

        return $size && $size[1] > 0 ? round($size[0] / $size[1], 4) : null;
    }

    /**
     * @param  array<int, string>  $conversions
     * @return array<string, int> conversion => real pixel width
     */
    private static function conversionWidths(Media $media, array $conversions): array
    {
        $out = [];

        foreach ($conversions as $conversion) {
            if (! $media->hasGeneratedConversion($conversion)) {
                continue;
            }

            $size = self::fileSize($media, $conversion);

            if ($size) {
                $out[$conversion] = $size[0];
            }
        }

        return $out;
    }

    /** @return array{0:int,1:int}|null */
    private static function fileSize(Media $media, string $conversion): ?array
    {
        $key = 'media-size:'.$media->getKey().':'.$conversion.':'.optional($media->updated_at)->timestamp;

        return cache()->remember($key, now()->addDays(30), function () use ($media, $conversion): ?array {
            $path = $conversion === '' ? $media->getPath() : $media->getPath($conversion);
            $info = is_file($path) ? @getimagesize($path) : false;

            return $info ? [(int) $info[0], (int) $info[1]] : null;
        });
    }

    /**
     * A portrait with the facts a card needs to frame it well.
     *
     * Directory photographs arrive as passport crops, square studio shots,
     * tall phone pictures and the odd landscape group photo, at anything from
     * 300 to 3000 pixels. A card can only treat them consistently if it knows
     * which of those it has, so this reads the real pixel size of the original
     * and of the generated thumbnail (headers only, cached per file) and
     * returns:
     *
     *  - src/srcset with true width descriptors, so the browser never picks a
     *    file on the strength of a width it does not have;
     *  - width/height of the original, so the frame can reserve space;
     *  - shape: portrait | square | landscape, so a landscape photograph is
     *    shown whole on a quiet ground instead of having its subject cropped.
     *
     * Same fallback as from(): a joined record's photograph stands in only
     * when this record has none of its own.
     *
     * @return array{src:string,srcset:?string,width:?int,height:?int,shape:string}|null
     */
    public static function portrait(?HasMedia $record, string $collection = 'photo'): ?array
    {
        $media = $record?->getMedia($collection)->first();

        if (! $media instanceof Media && $record instanceof Person) {
            $canonical = $record->canonical();

            if ($canonical->is_active && $canonical->getKey() !== $record->getKey()) {
                $media = $canonical->getMedia($collection)->first();
            }
        }

        if (! $media instanceof Media) {
            return null;
        }

        $src = $media->getUrl();

        if ($src === '') {
            return null;
        }

        $key = 'portrait:'.$media->getKey().':'.optional($media->updated_at)->timestamp.':'.json_encode($media->generated_conversions);

        $facts = cache()->remember($key, now()->addDays(30), function () use ($media): array {
            $size = static function (string $path): ?array {
                $info = is_file($path) ? @getimagesize($path) : false;

                return $info ? [(int) $info[0], (int) $info[1]] : null;
            };

            $original = $size($media->getPath());
            $thumb = $media->hasGeneratedConversion('thumb') ? $size($media->getPath('thumb')) : null;
            $portrait = $media->hasGeneratedConversion('portrait') ? $size($media->getPath('portrait')) : null;

            return ['original' => $original, 'thumb' => $thumb, 'portrait' => $portrait];
        });

        [$w, $h] = $facts['original'] ?? [null, null];
        $set = [];

        if ($facts['thumb'] && (! $w || $facts['thumb'][0] < $w)) {
            $set[] = $media->getUrl('thumb').' '.$facts['thumb'][0].'w';
        }

        // The sized portrait stands in for a larger original: the original is
        // offered only when no portrait exists or it is barely bigger.
        $portrait = $facts['portrait'] ?? null;

        if ($portrait && (! $w || $portrait[0] < $w)) {
            $set[] = $media->getUrl('portrait').' '.$portrait[0].'w';
            $src = $media->getUrl('portrait');
        } elseif ($w) {
            $set[] = $src.' '.$w.'w';
        }

        $ratio = ($w && $h) ? $w / $h : 0.8;

        return [
            'src' => $src,
            'srcset' => count($set) > 1 ? implode(', ', $set) : null,
            'width' => $w,
            'height' => $h,
            'shape' => $ratio > 1.15 ? 'landscape' : ($ratio >= 0.9 ? 'square' : 'portrait'),
        ];
    }

    /**
     * The best URL this one record has, with nothing borrowed from anywhere.
     *
     * @param  string  ...$conversions  preferred first
     */
    private static function of(?HasMedia $record, string $collection, string ...$conversions): ?string
    {
        // getMedia() rather than getFirstMedia(): the first is on the HasMedia
        // interface, the second only on the trait that implements it, and a
        // helper that takes the interface has to stay inside it.
        $media = $record?->getMedia($collection)->first();

        if (! $media instanceof Media) {
            return null;
        }

        foreach ($conversions as $conversion) {
            if ($media->hasGeneratedConversion($conversion)) {
                $url = $media->getUrl($conversion);

                if ($url !== '') {
                    return $url;
                }
            }
        }

        return $media->getUrl() ?: null;
    }
}
