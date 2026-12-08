<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

/**
 * Inventory only: never converts, deletes, repairs or updates any media.
 */
class AuditMediaIntegrity extends Command
{
    protected $signature = 'media:audit-integrity
        {--limit=0 : Maximum number of image records to inspect (0 = all)}';

    protected $description = 'Read-only inventory of stored original images and recorded file sizes';

    public function handle(): int
    {
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0],
        ]);

        if ($limit === false) {
            $this->error('Limit must be a non-negative integer.');

            return self::FAILURE;
        }

        $counts = [
            'Inspected' => 0,
            'Present, size matches record' => 0,
            'Present, size differs from record' => 0,
            'Missing' => 0,
            'Unreadable or unknown disk' => 0,
            'Stored original bytes (readable files)' => 0,
        ];

        $query = Media::query()->where('mime_type', 'like', 'image/%')->orderBy('id');

        if ($limit > 0) {
            $query->limit($limit);
        }

        foreach ($query->cursor() as $media) {
            $counts['Inspected']++;

            try {
                $disk = Storage::disk($media->disk);
                $path = $media->getPathRelativeToRoot();

                if (! $disk->exists($path)) {
                    $counts['Missing']++;

                    continue;
                }

                $size = $disk->size($path);
                $counts['Stored original bytes (readable files)'] += $size;
                $counts[$size === (int) $media->size
                    ? 'Present, size matches record'
                    : 'Present, size differs from record']++;
            } catch (Throwable) {
                $counts['Unreadable or unknown disk']++;
            }
        }

        $this->table(['Check', 'Result'], array_map(
            static fn (string $key, int $value): array => [$key, $value],
            array_keys($counts),
            array_values($counts),
        ));

        $this->warn('Size matching is not proof of identical pixels or original camera-file integrity.');
        $this->info('Read-only audit completed. No media or database records were changed.');

        return $counts['Missing'] + $counts['Present, size differs from record']
            + $counts['Unreadable or unknown disk'] === 0 ? self::SUCCESS : self::FAILURE;
    }
}
