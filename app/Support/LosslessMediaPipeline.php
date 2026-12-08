<?php

namespace App\Support;

use RuntimeException;

/**
 * Archives exact bytes before attempting optimization. All objects stay private.
 * No public URL, database mutation or replacement of an existing media file.
 */
final class LosslessMediaPipeline
{
    public const MAX_BYTES = 12 * 1024 * 1024;

    public function __construct(
        private readonly OriginalMediaArchive $originals,
        private readonly OriginalMediaArchive $derivatives,
    ) {}

    /** @return array{original_sha256:string,delivery_sha256:string,original_bytes:int,delivery_bytes:int,mime:string,status:string} */
    public function process(string $bytes): array
    {
        $size = strlen($bytes);
        if ($size < 1 || $size > self::MAX_BYTES) {
            throw new RuntimeException('Image exceeds pipeline bounds.');
        }

        $info = @getimagesizefromstring($bytes);
        if ($info === false || ! in_array($info['mime'], [
            'image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/gif',
        ], true)) {
            throw new RuntimeException('Unrecognized or unsupported raster image.');
        }

        $original = $this->originals->store($bytes);
        $candidate = match ($info['mime']) {
            'image/png' => PngLosslessOptimizer::optimize($bytes),
            'image/jpeg' => JpegLosslessOptimizer::optimize($bytes),
            default => null,
        };

        $result = [
            'original_sha256' => $original,
            'delivery_sha256' => $original,
            'original_bytes' => $size,
            'delivery_bytes' => $size,
            'mime' => $info['mime'],
            'status' => 'original',
        ];

        if ($candidate !== null && strlen($candidate) < $size) {
            $result['delivery_sha256'] = $this->derivatives->store($candidate);
            $result['delivery_bytes'] = strlen($candidate);
            $result['status'] = 'optimized';
        }

        if (! $this->originals->verify($original)) {
            throw new RuntimeException('Original archive integrity check failed.');
        }

        return $result;
    }
}
