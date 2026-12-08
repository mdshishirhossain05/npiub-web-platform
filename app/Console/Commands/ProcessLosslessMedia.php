<?php

namespace App\Console\Commands;

use App\Support\LosslessMediaStorage;
use Illuminate\Console\Command;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

final class ProcessLosslessMedia extends Command
{
    protected $signature = 'media:lossless-process {id : Existing Spatie media ID}
        {--write : Explicitly allow private archive writes}';

    protected $description = 'Prepare a verified private copy of one existing image without changing its CMS record or public file';

    public function handle(LosslessMediaStorage $storage): int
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
            $result = $storage->process($storage->snapshot($media));
            $this->line(json_encode(['media_id' => $id] + $result, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
            $this->info('Private archive only. CMS record and public file unchanged.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            report($e);
            $this->error('Media processing refused or failed; public media unchanged.');

            return self::FAILURE;
        }
    }

}
