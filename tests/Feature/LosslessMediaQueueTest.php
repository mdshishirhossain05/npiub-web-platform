<?php

use App\Jobs\ProcessUploadedLosslessMedia;
use App\Listeners\QueueLosslessMedia;
use Illuminate\Support\Facades\Bus;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

function losslessUploadEvent(string $mime = 'image/jpeg'): MediaHasBeenAddedEvent
{
    $media = new Media;
    $media->forceFill(['id' => 123, 'uuid' => 'c5874029-6d72-43c6-a330-bfa6dd0ba16a', 'mime_type' => $mime]);

    return new MediaHasBeenAddedEvent($media);
}

it('leaves ordinary uploads unchanged by default', function () {
    Bus::fake();
    config(['lossless-media.automatic' => false]);
    app(QueueLosslessMedia::class)->handle(losslessUploadEvent());
    Bus::assertNothingDispatched();
});

it('queues eligible images after commit on a dedicated database queue', function () {
    Bus::fake();
    config([
        'lossless-media.automatic' => true,
        'queue.connections.database.driver' => 'database',
        'queue.connections.database.retry_after' => 90,
        'queue.default' => 'sync',
    ]);
    event(losslessUploadEvent());
    Bus::assertDispatchedTimes(ProcessUploadedLosslessMedia::class, 1);
    Bus::assertDispatched(ProcessUploadedLosslessMedia::class, fn ($job) =>
        $job->mediaId === 123 && $job->connection === 'database'
        && $job->queue === 'lossless-media' && $job->afterCommit === true
        && $job->timeout < 90);
});

it('does not queue documents or use an unsafe queue configuration', function () {
    Bus::fake();
    config(['lossless-media.automatic' => true, 'queue.connections.database.retry_after' => 90]);
    app(QueueLosslessMedia::class)->handle(losslessUploadEvent('application/pdf'));
    config(['queue.connections.database.retry_after' => 30]);
    app(QueueLosslessMedia::class)->handle(losslessUploadEvent());
    Bus::assertNothingDispatched();
});

it('does not run pending work if automatic processing is disabled', function () {
    config(['lossless-media.automatic' => false]);
    Illuminate\Support\Facades\Artisan::shouldReceive('call')->never();
    (new ProcessUploadedLosslessMedia(123, 'c5874029-6d72-43c6-a330-bfa6dd0ba16a'))->handle();
});
