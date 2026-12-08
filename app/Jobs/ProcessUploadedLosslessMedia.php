<?php

namespace App\Jobs;

use App\Support\LosslessMediaStorage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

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
        public readonly string $originalSha256,
    ) {
        $this->onConnection('database')->onQueue('lossless-media')->afterCommit();
    }

    public function handle(LosslessMediaStorage $storage): void
    {
        // Recheck the kill switch when a queued job starts.
        if (! config('lossless-media.automatic')) {
            return;
        }

        $storage->process($this->originalSha256);
    }
}
