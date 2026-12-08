<?php

namespace App\Console\Commands;

use App\Support\LosslessMediaPipeline;
use App\Support\OriginalMediaArchive;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

final class ProcessLosslessMedia extends Command
{
    protected $signature = 'media:lossless-process {id : Existing Spatie media ID}
        {--write : Explicitly allow private archive writes}';

    protected $description = 'Prepare a verified private copy of one existing image without changing its CMS record or public file';

    public function handle(): int
    {
        if (! $this->option('write')) {
            $this->error('Pass --write to allow private archive creation. No processing performed.');

            return self::FAILURE;
        }

        $id = filter_var($this->argument('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            $this->error('Invalid media ID.');

            return self::FAILURE;
        }

        try {
            $media = Media::query()->findOrFail($id);
            if (! in_array($media->mime_type, ['image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/gif'], true)) {
                throw new RuntimeException('Unsupported media type.');
            }
            $stream = Storage::disk($media->disk)->readStream($media->getPathRelativeToRoot());
            if (! is_resource($stream)) {
                throw new RuntimeException('Cannot read existing media.');
            }
            try {
                $bytes = stream_get_contents($stream, LosslessMediaPipeline::MAX_BYTES + 1);
                if ($bytes === false || strlen($bytes) > LosslessMediaPipeline::MAX_BYTES || ! feof($stream)) {
                    throw new RuntimeException('Unable to read a bounded complete original.');
                }
            } finally {
                fclose($stream);
            }

            if (strlen($bytes) !== (int) $media->size) {
                throw new RuntimeException('Original size differs from its CMS record; audit before processing.');
            }

            $root = storage_path('app/private/lossless-media');
            $private = realpath(storage_path('app/private'));
            if ($private === false || is_link(storage_path('app/private'))) {
                throw new RuntimeException('Private storage is not provisioned.');
            }
            $this->ensureDirectory($root, $private);
            $this->ensureDirectory($root.'/originals', $root);
            $this->ensureDirectory($root.'/derivatives', $root);

            $pipeline = new LosslessMediaPipeline(
                new OriginalMediaArchive($root.'/originals'),
                new OriginalMediaArchive($root.'/derivatives'),
            );
            $result = $pipeline->process($bytes);
            $this->line(json_encode(['media_id' => $id] + $result, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
            $this->info('Private archive only. CMS record and public file unchanged.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            report($e);
            $this->error('Media processing refused or failed; public media unchanged.');

            return self::FAILURE;
        }
    }

    private function ensureDirectory(string $path, string $parent): void
    {
        if (! is_dir($path) && ! @mkdir($path, 0700) && ! is_dir($path)) {
            throw new RuntimeException('Cannot provision private archive directory.');
        }
        if (is_link($path) || realpath($path) !== realpath($parent).'/'.basename($path)
            || (fileperms($path) & 0077) !== 0) {
            throw new RuntimeException('Unsafe archive directory or permissions.');
        }
    }
}
