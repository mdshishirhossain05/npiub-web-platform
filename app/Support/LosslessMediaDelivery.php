<?php

namespace App\Support;

use Illuminate\Support\Facades\URL;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** Only public originals explicitly prepared for verified full-size delivery. */
final class LosslessMediaDelivery
{
    public const KEY = 'npiub_lossless_v1';

    public static function manifest(Media $media): ?array
    {
        if ($media->disk !== 'public' || ! MediaDisk::isServedToTheWeb('public')
            || ! in_array($media->mime_type, ['image/jpeg', 'image/png'], true)) {
            return null;
        }
        $m = $media->getCustomProperty(self::KEY);
        if (! is_array($m) || ($m['status'] ?? null) !== 'optimized'
            || ($m['uuid'] ?? null) !== $media->uuid || ! is_string($media->uuid) || $media->uuid === ''
            || ($m['path'] ?? null) !== $media->getPathRelativeToRoot()
            || ($m['mime'] ?? null) !== $media->mime_type
            || ($m['original_bytes'] ?? null) !== (int) $media->size
            || ! is_int($m['delivery_bytes'] ?? null) || $m['delivery_bytes'] < 1 || $m['delivery_bytes'] >= $m['original_bytes']) {
            return null;
        }
        foreach (['original_sha256', 'delivery_sha256'] as $key) {
            if (! is_string($m[$key] ?? null) || ! preg_match('/\A[a-f0-9]{64}\z/', $m[$key])) {
                return null;
            }
        }

        return $m;
    }

    public static function url(Media $media): ?string
    {
        $manifest = self::manifest($media);
        if ($manifest !== null) {
            return URL::signedRoute('lossless-media.show', [
                'media' => $media->getKey(), 'sha' => $manifest['delivery_sha256'],
            ]);
        }

        return $media->getUrl() ?: null;
    }
}
