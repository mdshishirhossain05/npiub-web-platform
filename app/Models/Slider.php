<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Slider extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;
    use RecordsActivity;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    /**
     * The widths the hero is actually drawn at, so the browser can pick one.
     *
     * One 1920px file covered everything: a 390px phone downloading six times
     * the pixels it can draw, and a 1920px laptop at 2× device pixel ratio
     * being handed half of what it wants and stretching the difference.
     * Stretched is what "low resolution" looks like on a page that is
     * otherwise composed, which is why this is a design fix and not a
     * performance one — though it is both.
     *
     * 2560 is the top because above it the file costs more than the screen can
     * show: at 3× the saving in sharpness is past what anyone can see, and the
     * picture is already the heaviest thing on the front page.
     *
     * @var array<string, int>
     */
    public const WIDTHS = ['phone' => 960, 'tab' => 1440, 'web' => 1920, 'wide' => 2560, 'xl' => 3200, 'uhd' => 3840];

    /**
     * Phone crops of the same photograph, cut at the photograph's own
     * resolution.
     *
     * A 2.1:1 landscape filling a 390x756 phone hero has to be drawn about
     * 1,600 CSS pixels wide to cover the frame, so at 3x the screen wants
     * ~4,800 device pixels across, and the browser, told only "100vw", was
     * picking the 1440px file and stretching it about 3.4 times. A 3:5 crop
     * taken from the full height of the original carries 3-4 device pixels
     * per CSS pixel on the same phone at a fraction of the bytes.
     *
     * @var array<string, int>
     */
    public const PORTRAIT_WIDTHS = ['portrait_sm' => 720, 'portrait_md' => 900, 'portrait' => 1080, 'portrait_lg' => 1440];

    /** Width:height of the phone crop. */
    public const PORTRAIT_RATIO = 0.6;

    /**
     * What an upload has to be for any of this to help.
     *
     * Serving four widths of a 1200px photograph is four ways of showing a
     * 1200px photograph. The panel refuses anything narrower than this, with
     * the reason, rather than accepting it and letting the front page look
     * soft for reasons nobody can see from the admin.
     */
    public const MIN_UPLOAD_WIDTH = 1920;

    public function registerMediaConversions(?Media $media = null): void
    {
        // Fit::Max, not width(): width() resizes in both directions, so a
        // 1600px original would be blown up to 2560 and served as though it
        // were sharp — a bigger file carrying no more detail, which is the
        // exact fault this set of widths exists to fix. Max only ever reduces,
        // so a small original simply produces small files.
        //
        // Quality written down rather than left to the default. The default is
        // a library's opinion and it changes between versions; this is the one
        // photograph on the site that fills a screen, so the number it is
        // compressed at belongs in the repository where it can be argued with.
        //
        // 90 with sharpen(2), measured 2026-12-12 on the convocation slide at
        // 1920px against a Lanczos downscale of the original: quality 82 lost
        // visible detail (edge energy 16.5 vs 18.6) and the hero was switched to
        // the 1 MB original; GD's resample alone stays soft (17.0 at q90);
        // sharpen(2) lands on the reference (18.6, PSNR 39.3) at 440 KB.
        // sharpen(5) already over-sharpens (20.7) and grows the file.
        foreach (self::WIDTHS as $name => $width) {
            $this->addMediaConversion($name)
                ->fit(Fit::Max, $width, $width)
                ->sharpen(2)
                ->format('webp')
                ->quality(90)
                ->nonQueued();
        }

        // The phone crops are only cut where the original is tall enough to
        // supply them without enlargement; a crop wider than the original's
        // own 3:5 window would be an upscale passed off as a sharper file.
        [$w, $h] = self::originalSize($media);

        foreach (self::PORTRAIT_WIDTHS as $name => $width) {
            $window = $h ? (int) floor(min($w, $h * self::PORTRAIT_RATIO)) : $width;

            if ($w && $h && $w <= $h) {
                continue; // already upright: the landscape set serves phones well
            }

            $target = min($width, $window);
            $this->addMediaConversion($name)
                // Centre given explicitly: spatie/image's GD driver forwards a
                // null centre as 0%, which cut every crop from the left edge.
                ->focalCropAndResize($target, (int) round($target / self::PORTRAIT_RATIO), 50, 50)
                ->sharpen(2)
                ->format('webp')
                ->quality(90)
                ->nonQueued();
        }
    }

    /** @return array{0:int,1:int} */
    private static function originalSize(?Media $media): array
    {
        $path = $media?->getPath();
        $info = $path && is_file($path) ? @getimagesize($path) : false;

        return $info ? [(int) $info[0], (int) $info[1]] : [0, 0];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')->singleFile();
    }
}
