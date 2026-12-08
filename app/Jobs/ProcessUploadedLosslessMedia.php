<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final class ProcessUploadedLosslessMedia implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries = 2;
    public int $timeout = 65;
    public bool $failOnTimeout = true;
    public int $backoff = 30;

    public function __construct(
        public readonly int $mediaId,
        public readonly string $mediaUuid,
    ) {
        $this->onConnection('database')->onQueue('lossless-media')->afterCommit();
    }

    public function handle(): void
    {
        // Recheck the kill switch when a queued job starts.
        if (! config('lossless-media.automatic')) {
            return;
        }

        $media = Media::query()->find($this->mediaId);
        if (! $media || $media->uuid !== $this->mediaUuid) {
            return;
        }

        if (Artisan::call('media:lossless-process', ['id' => $this->mediaId, '--write' => true]) !== 0) {
            throw new RuntimeException('Lossless media preparation failed.');
        }
    }
}
