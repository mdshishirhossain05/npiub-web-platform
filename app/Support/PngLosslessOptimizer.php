<?php

namespace App\Support;

/** Conservative PNG optimizer: never modifies its input or non-IDAT chunks. */
final class PngLosslessOptimizer
{
    private const SIGNATURE = "\x89PNG\r\n\x1a\n";

    private const MAX_FILE = 12 * 1024 * 1024;

    private const MAX_RAW = 32 * 1024 * 1024;

    /** Return a strictly smaller verified copy, or null (serve original). */
    public static function optimize(string $original): ?string
    {
        $size = strlen($original);
        if ($size > self::MAX_FILE || ! str_starts_with($original, self::SIGNATURE)) {
            return null;
        }

        $before = self::SIGNATURE;
        $after = '';
        $idat = '';
        $state = 0;
        $rawLength = 0;
        $rowLength = 0;
        $ended = false;

        for ($pos = 8; $pos < $size;) {
            if ($size - $pos < 12) {
                return null;
            }
            $length = unpack('N', substr($original, $pos, 4))[1];
            if ($length > $size - $pos - 12) {
                return null;
            }
            $type = substr($original, $pos + 4, 4);
            $data = substr($original, $pos + 8, $length);
            $chunk = substr($original, $pos, $length + 12);
            if (! hash_equals(hash('crc32b', $type.$data, true), substr($chunk, -4))) {
                return null;
            }
            if ($pos === 8) {
                if ($type !== 'IHDR' || $length !== 13) {
                    return null;
                }
                $h = unpack('Nwidth/Nheight/Cdepth/Ccolor/Ccompression/Cfilter/Cinterlace', $data);
                if ($h['width'] < 1 || $h['height'] < 1 || $h['width'] > 8192 || $h['height'] > 8192
                    || $h['depth'] !== 8 || ! in_array($h['color'], [2, 6], true)
                    || $h['compression'] !== 0 || $h['filter'] !== 0 || $h['interlace'] !== 0) {
                    return null;
                }
                $rowLength = 1 + $h['width'] * ($h['color'] === 6 ? 4 : 3);
                $rawLength = $rowLength * $h['height'];
                if ($rawLength > self::MAX_RAW) {
                    return null;
                }
            } elseif ($type === 'IHDR') {
                return null;
            }

            if ($type === 'IDAT') {
                if ($state === 2) {
                    return null;
                }
                $state = 1;
                $idat .= $data;
            } else {
                // Unsupported/unknown chunks (including animation) fail closed.
                if (! in_array($type, ['IHDR', 'IEND', 'PLTE', 'tRNS', 'gAMA', 'cHRM', 'sRGB', 'iCCP', 'sBIT', 'pHYs', 'bKGD', 'tIME', 'tEXt', 'zTXt', 'iTXt', 'eXIf'], true)) {
                    return null;
                }
                if ($state === 1) {
                    $state = 2;
                }
                if ($state === 0) {
                    $before .= $chunk;
                } else {
                    $after .= $chunk;
                }
            }
            $pos += $length + 12;
            if ($type === 'IEND') {
                $ended = $length === 0 && $pos === $size;
                break;
            }
        }
        if (! $ended || $state !== 2 || $rawLength === 0 || $idat === '') {
            return null;
        }
        $raw = @gzuncompress($idat, $rawLength);
        if ($raw === false || strlen($raw) !== $rawLength) {
            return null;
        }
        for ($offset = 0; $offset < $rawLength; $offset += $rowLength) {
            if (ord($raw[$offset]) > 4) {
                return null;
            }
        }
        $compressed = gzcompress($raw, 9);
        if ($compressed === false || @gzuncompress($compressed, $rawLength) !== $raw) {
            return null;
        }
        $body = 'IDAT'.$compressed;
        $candidate = $before.pack('N', strlen($compressed)).$body.hash('crc32b', $body, true).$after;

        return strlen($candidate) < $size ? $candidate : null;
    }
}
