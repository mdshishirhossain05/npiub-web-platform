<?php

namespace App\Support;

use Spatie\MediaLibrary\MediaCollections\Models\Media;

final class MediaReviewSummary
{
    /** Metadata-only summary. Does not attest that the files still exist. */
    public static function counts(): array
    {
        $result = ['images' => 0, 'bytes' => 0, 'prepared' => 0, 'potential_savings' => 0];
        foreach (Media::query()->whereIn('mime_type', [
            'image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/gif',
        ])->cursor() as $media) {
            $result['images']++;
            $result['bytes'] += (int) $media->size;
            $manifest = LosslessMediaDelivery::manifest($media);
            if ($manifest !== null) {
                $result['prepared']++;
                $result['potential_savings'] += $manifest['original_bytes'] - $manifest['delivery_bytes'];
            }
        }

        return $result;
    }
}
