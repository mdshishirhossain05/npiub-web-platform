<?php

namespace App\Console\Commands;

use App\Support\LosslessMediaDelivery;
use App\Support\LosslessMediaStorage;
use App\Support\MediaDisk;
use Illuminate\Console\Command;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

final class PrepareLosslessDelivery extends Command
{
    protected $signature = 'media:lossless-prepare {id : Explicitly reviewed public image ID} {--apply : Write private archive and CMS manifest}';
    protected $description = 'Prepare one approved public JPEG/PNG for verified full-resolution delivery';

    public function handle(LosslessMediaStorage $storage): int
    {
        if (! $this->option('apply')) {
            $this->error('No changes made. Explicit --apply is required.');
            return self::FAILURE;
        }
        $id = filter_var($this->argument('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            return self::FAILURE;
        }
        try {
            $media = Media::query()->findOrFail($id);
            if ($media->disk !== 'public' || ! MediaDisk::isServedToTheWeb('public')
                || ! in_array($media->mime_type, ['image/jpeg', 'image/png'], true)
                || ! is_string($media->uuid) || $media->uuid === '') {
                $this->error('Only reviewed public JPEG/PNG records with a UUID are eligible.');
                return self::FAILURE;
            }

            $result = $storage->process($storage->snapshot($media));
            $fresh = $media->fresh();
            if (! $fresh || $fresh->uuid !== $media->uuid || $fresh->disk !== 'public'
                || $fresh->getPathRelativeToRoot() !== $media->getPathRelativeToRoot()
                || $fresh->mime_type !== $result['mime']
                || ! hash_equals($result['original_sha256'], hash('sha256', $storage->readOriginal($fresh)))) {
                $this->error('Media changed while processing; manifest not written.');
                return self::FAILURE;
            }
            $fresh->setCustomProperty(LosslessMediaDelivery::KEY, $result + [
                'uuid' => $fresh->uuid, 'path' => $fresh->getPathRelativeToRoot(),
            ]);
            $fresh->save();
            $this->line(json_encode(['media_id' => $id] + $result, JSON_THROW_ON_ERROR));
            $this->info('Private manifest prepared; public original and existing conversions unchanged.');
            return self::SUCCESS;
        } catch (Throwable $e) {
            report($e);
            $this->error('Preparation failed.');
            return self::FAILURE;
        }
    }
}
