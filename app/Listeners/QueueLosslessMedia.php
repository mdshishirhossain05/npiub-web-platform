<?php

namespace App\Listeners;

use App\Jobs\ProcessUploadedLosslessMedia;
use Illuminate\Support\Facades\Bus;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;
use Throwable;

final class QueueLosslessMedia
{
    public function handle(MediaHasBeenAddedEvent $event): void
    {
        if (! config('lossless-media.automatic')) {
            return;
        }

        $media = $event->media;
        if (! in_array($media->mime_type, ['image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/gif'], true)
            || ! is_string($media->uuid) || $media->uuid === ''
            || ! $media->getKey()) {
            return;
        }

        // Never execute expensive work inline, including if the application's
        // ordinary queue is sync. A dedicated asynchronous database queue is required.
        if (config('queue.connections.database.driver') !== 'database'
            || (int) config('queue.connections.database.retry_after') < 90) {
            return;
        }

        try {
            Bus::dispatch(new ProcessUploadedLosslessMedia((int) $media->getKey(), $media->uuid));
        } catch (Throwable $e) {
            // Existing upload behaviour must survive an unavailable queue.
            report($e);
        }
    }
}
