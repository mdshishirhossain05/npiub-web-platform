<?php

namespace App\Support;

use Symfony\Component\Process\Process;
use Throwable;

/**
 * Review-only primitive: optimize baseline JPEG entropy coding, never recompress
 * pixels, resize, rotate, strip metadata, or overwrite an original.
 */
final class JpegLosslessOptimizer
{
    private const MAX_BYTES = 12 * 1024 * 1024;

    // A 6000 × 4000 camera JPEG is 24 MP. Keep the decoder's temporary
    // PNM output bounded (at most 96 MB per RGB file) and retain timeouts.
    private const MAX_PIXELS = 32_000_000;

    public static function optimize(string $original): ?string
    {
        $header = self::inspect($original);
        if ($header === null) {
            return null;
        }

        $dir = sys_get_temp_dir().'/npiub-jpeg-'.bin2hex(random_bytes(16));
        if (! @mkdir($dir, 0700)) {
            return null;
        }

        try {
            if (file_put_contents($dir.'/original.jpg', $original) !== strlen($original)) {
                return null;
            }
            if (! self::run(['jpegtran', '-copy', 'all', '-optimize', '-outfile', $dir.'/candidate.jpg', $dir.'/original.jpg'])) {
                return null;
            }
            $candidate = @file_get_contents($dir.'/candidate.jpg', false, null, 0, strlen($original));
            if (! is_string($candidate) || strlen($candidate) >= strlen($original) || self::inspect($candidate) !== $header) {
                return null;
            }

            // Decode both with the same decoder and compare the complete PNM
            // byte stream, including its dimensions and every sample.
            foreach (['original', 'candidate'] as $name) {
                if (! self::run(['djpeg', '-pnm', '-outfile', $dir.'/'.$name.'.pnm', $dir.'/'.$name.'.jpg'])) {
                    return null;
                }
            }
            $a = hash_file('sha256', $dir.'/original.pnm');
            $b = hash_file('sha256', $dir.'/candidate.pnm');

            return is_string($a) && is_string($b) && hash_equals($a, $b) ? $candidate : null;
        } catch (Throwable) {
            // A missing executable, timeout, corrupt file or full disk is not
            // permission to serve an unverified replacement.
            return null;
        } finally {
            foreach (['original.jpg', 'candidate.jpg', 'original.pnm', 'candidate.pnm'] as $file) {
                @unlink($dir.'/'.$file);
            }
            @rmdir($dir);
        }
    }

    private static function run(array $args): bool
    {
        $process = new Process($args);
        $process->setTimeout(15);
        $process->run();

        return $process->isSuccessful() && trim($process->getErrorOutput()) === '';
    }

    /**
     * Restrict to a single baseline scan, 8-bit gray/3-channel JPEG. Exact
     * ordered APP/COM bytes, frame header and scan header must survive.
     * Reject unfamiliar APP payloads, multi-picture files and trailing data.
     */
    private static function inspect(string $bytes): ?array
    {
        $n = strlen($bytes);
        if ($n < 4 || $n > self::MAX_BYTES || substr($bytes, 0, 2) !== "\xff\xd8") {
            return null;
        }

        $metadata = [];
        $frame = null;
        $components = 0;
        for ($p = 2; $p < $n;) {
            if ($bytes[$p++] !== "\xff") {
                return null;
            }
            while ($p < $n && $bytes[$p] === "\xff") {
                $p++;
            }
            if ($p + 3 > $n) {
                return null;
            }
            $marker = ord($bytes[$p++]);
            $len = unpack('n', substr($bytes, $p, 2))[1];
            if ($len < 2 || $len > $n - $p) {
                return null;
            }
            $data = substr($bytes, $p + 2, $len - 2);
            $p += $len;

            if ($marker >= 0xE0 && $marker <= 0xEF) {
                $known = match ($marker) {
                    0xE0 => str_starts_with($data, "JFIF\0") || str_starts_with($data, "JFXX\0"),
                    0xE1 => str_starts_with($data, "Exif\0\0") || str_starts_with($data, "http://ns.adobe.com/xap/1.0/\0") || str_starts_with($data, "http://ns.adobe.com/xmp/extension/\0"),
                    0xE2 => str_starts_with($data, "ICC_PROFILE\0"),
                    0xED => str_starts_with($data, "Photoshop 3.0\0"),
                    0xEE => str_starts_with($data, 'Adobe'),
                    default => false,
                };
                if (! $known) {
                    return null;
                }
                $metadata[] = [$marker, $data];
            } elseif ($marker === 0xFE) {
                $metadata[] = [$marker, $data];
            } elseif ($marker === 0xC0) {
                if ($frame !== null || strlen($data) < 6 || ord($data[0]) !== 8) {
                    return null;
                }
                $h = unpack('nheight/nwidth/Ccomponents', substr($data, 1, 5));
                $components = $h['components'];
                if (! in_array($components, [1, 3], true) || strlen($data) !== 6 + 3 * $components
                    || $h['width'] < 1 || $h['height'] < 1 || $h['width'] * $h['height'] > self::MAX_PIXELS) {
                    return null;
                }
                $frame = $data;
            } elseif ($marker === 0xDA) {
                if ($frame === null || strlen($data) !== 4 + 2 * $components || ord($data[0]) !== $components) {
                    return null;
                }
                // Only entropy-coded bytes and restart markers until final EOI.
                while ($p < $n) {
                    $ff = strpos($bytes, "\xff", $p);
                    if ($ff === false) {
                        return null;
                    }
                    $p = $ff + 1;
                    while ($p < $n && $bytes[$p] === "\xff") {
                        $p++;
                    }
                    if ($p >= $n) {
                        return null;
                    }
                    $m = ord($bytes[$p++]);
                    if ($m === 0xD9) {
                        return $p === $n ? [$frame, $data, $metadata] : null;
                    }
                    if ($m !== 0 && ($m < 0xD0 || $m > 0xD7)) {
                        return null;
                    }
                }

                return null;
            } elseif (! in_array($marker, [0xDB, 0xC4, 0xDD], true)) {
                return null;
            }
        }

        return null;
    }
}
