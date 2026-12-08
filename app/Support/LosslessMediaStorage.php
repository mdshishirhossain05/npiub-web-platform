<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** Bounded original snapshot, independent of subsequent CMS file deletion. */
class LosslessMediaStorage
{
    public function snapshot(Media $media): string
    {
        return $this->archive('originals')->store($this->readOriginal($media));
    }

    public function readOriginal(Media $media): string
    {
        $stream = Storage::disk($media->disk)->readStream($media->getPathRelativeToRoot());
        if (! is_resource($stream)) {
            throw new RuntimeException('Cannot read media original.');
        }
        try {
            $bytes = stream_get_contents($stream, LosslessMediaPipeline::MAX_BYTES + 1);
            if ($bytes === false || strlen($bytes) > LosslessMediaPipeline::MAX_BYTES || ! feof($stream)
                || strlen($bytes) !== (int) $media->size) {
                throw new RuntimeException('Original is incomplete, oversized or changed.');
            }
        } finally {
            fclose($stream);
        }

        return $bytes;
    }

    public function process(string $sha): array
    {
        $originals = $this->archive('originals');

        return (new LosslessMediaPipeline($originals, $this->archive('derivatives')))
            ->process($originals->read($sha));
    }

    public function readDerivative(string $sha): string
    {
        return $this->archive('derivatives')->read($sha);
    }

    private function archive(string $kind): OriginalMediaArchive
    {
        $private = storage_path('app/private');
        if (! is_dir($private) || is_link($private)) {
            throw new RuntimeException('Private storage is not provisioned.');
        }
        $root = $private.'/lossless-media';
        $this->ensureDirectory($root, $private);
        $this->ensureDirectory($root.'/'.$kind, $root);

        return new OriginalMediaArchive($root.'/'.$kind);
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
