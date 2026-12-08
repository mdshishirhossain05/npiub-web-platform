<?php

namespace App\Console\Commands;

use App\Support\ImageGuidance;
use App\Support\LosslessMediaStorage;
use Illuminate\Console\Command;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

final class ReviewImageResolution extends Command
{
    protected $signature = 'media:review-resolution {--limit=0 : Maximum image records, zero means all} {--all : Include adequate-resolution records}';

    protected $description = 'Read-only image replacement inventory: actual dimensions, minimum and media ID';

    public function handle(LosslessMediaStorage $storage): int
    {
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($limit === false) {
            return self::FAILURE;
        }

        $query = Media::query()->where('mime_type', 'like', 'image/%')->orderBy('id');
        if ($limit > 0) {
            $query->limit($limit);
        }

        $counts = ['below minimum' => 0, 'meets minimum' => 0, 'unreadable' => 0, 'manual review' => 0];
        $rows = [];
        foreach ($query->cursor() as $media) {
            $model = class_basename($media->model_type);
            $collection = $media->collection_name;
            $kind = match (true) {
                $model === 'Slider', $collection === 'hero' => ImageGuidance::BANNER,
                $model === 'GalleryImage' => ImageGuidance::GALLERY,
                in_array($collection, ['photo', 'portrait'], true) => ImageGuidance::PORTRAIT,
                $collection === 'cover' => ImageGuidance::COVER,
                default => null,
            };
            $minimum = $kind === null ? null : ImageGuidance::minimum($kind);
            $dimensions = 'unknown';
            try {
                $info = @getimagesizefromstring($storage->readOriginal($media));
                if ($info === false) {
                    throw new \RuntimeException('Unsupported raster.');
                }
                $dimensions = $info[0].' × '.$info[1];
                $status = $minimum === null ? 'manual review' : ($info[0] < $minimum ? 'below minimum' : 'meets minimum');
            } catch (Throwable) {
                $status = 'unreadable';
            }
            $counts[$status]++;
            if ($this->option('all') || $status !== 'meets minimum') {
                $rows[] = [$media->id, $model, $media->model_id, $collection, $dimensions, $minimum ?? 'review', $status];
            }
        }
        $this->table(['Media ID', 'Model', 'Owner ID', 'Collection', 'Actual pixels', 'Min width', 'Status'], $rows);
        $this->table(['Status', 'Count'], array_map(fn ($key, $value) => [$key, $value], array_keys($counts), array_values($counts)));
        $this->warn('Meeting a pixel minimum is not evidence of original camera quality. Review every legacy image against its source.');
        $this->info('Read-only; no files or records changed.');

        return $counts['unreadable'] === 0 ? self::SUCCESS : self::FAILURE;
    }
}
