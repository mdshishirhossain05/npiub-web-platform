<?php

namespace App\Http\Controllers;

use App\Support\LosslessMediaDelivery;
use App\Support\LosslessMediaStorage;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

final class LosslessMediaController
{
    public function __invoke(Request $request, int $media, string $sha, LosslessMediaStorage $storage)
    {
        abort_unless(config('lossless-media.delivery'), 404);
        abort_unless($request->hasValidSignature(), 403);
        $record = Media::query()->findOrFail($media);
        $manifest = LosslessMediaDelivery::manifest($record);
        abort_unless($manifest !== null && hash_equals($manifest['delivery_sha256'], $sha), 404);

        try {
            $original = $storage->readOriginal($record);
            if (! hash_equals($manifest['original_sha256'], hash('sha256', $original))) {
                return redirect()->away($record->getUrl())->header('Cache-Control', 'private, no-store');
            }
            unset($original);
            $bytes = $storage->readDerivative($sha);
            if (strlen($bytes) !== $manifest['delivery_bytes'] || ! hash_equals($sha, hash('sha256', $bytes))) {
                return redirect()->away($record->getUrl())->header('Cache-Control', 'private, no-store');
            }
        } catch (Throwable $e) {
            report($e);

            return redirect()->away($record->getUrl())->header('Cache-Control', 'private, no-store');
        }

        // No cross-user CDN caching of signed URLs. Staging's Apache no-store
        // policy takes precedence. Versioned URLs permit browser revalidation.
        $response = response($bytes, 200, [
            'Content-Type' => $manifest['mime'],
            'Content-Length' => (string) strlen($bytes),
            'Cache-Control' => 'private, max-age=300, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setEtag($sha);
        $response->isNotModified($request);

        return $response;
    }
}
