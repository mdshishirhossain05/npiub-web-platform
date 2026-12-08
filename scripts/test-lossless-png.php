<?php

// Standalone smoke test: php scripts/test-lossless-png.php
require __DIR__.'/../app/Support/PngLosslessOptimizer.php';

use App\Support\PngLosslessOptimizer as O;

function chunk($type, $data)
{
    $body = $type.$data;

    return pack('N', strlen($data)).$body.hash('crc32b', $body, true);
}

function png($raw, $depth = 8, $color = 6, $extra = '', $level = 0)
{
    return "\x89PNG\r\n\x1a\n".chunk('IHDR', pack('NNCCCCC', 128, 64, $depth, $color, 0, 0, 0))
        .$extra.chunk('IDAT', gzcompress($raw, $level)).chunk('IEND', '');
}

function check($ok, $name)
{
    if (! $ok) {
        throw new RuntimeException($name);
    }
    echo "PASS $name\n";
}

$raw = str_repeat("\0".str_repeat("\x12\x34\x56\x78", 128), 64);
$meta = chunk('tEXt', "Title\0Original").chunk('gAMA', pack('N', 45455));
$original = png($raw, 8, 6, $meta);
$hash = hash('sha256', $original);
$out = O::optimize($original);
check(is_string($out) && strlen($out) < strlen($original), 'strict savings');
check(hash('sha256', $original) === $hash, 'original unchanged');
check(str_contains($out, $meta), 'metadata identical');
$pos = strpos($out, 'IDAT');
$len = unpack('N', substr($out, $pos - 4, 4))[1];
check(gzuncompress(substr($out, $pos + 4, $len)) === $raw, 'exact scanline bytes including alpha');
check(O::optimize($out) === null, 'already optimized fallback');
check(O::optimize(png($raw, 16)) === null, 'unsupported depth');
check(O::optimize(png($raw, 8, 6, chunk('acTL', pack('NN', 1, 0)))) === null, 'animation rejected');
check(O::optimize(substr($original, 0, -1)) === null, 'truncation rejected');
$bad = $original;
$bad[50] = chr(ord($bad[50]) ^ 1);
check(O::optimize($bad) === null, 'CRC rejection');
check(O::optimize('not png') === null, 'unsupported format');
echo strlen($original).' -> '.strlen($out)." bytes\n";
