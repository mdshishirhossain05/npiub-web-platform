<?php

require __DIR__.'/../vendor/autoload.php';

use App\Support\JpegLosslessOptimizer as Jpeg;
use App\Support\OriginalMediaArchive as Archive;

function checkMedia(bool $condition, string $label): void
{
    if (! $condition) {
        throw new RuntimeException($label);
    }
    echo "PASS: $label\n";
}

$dir = sys_get_temp_dir().'/npiub-media-test-'.bin2hex(random_bytes(12));
mkdir($dir, 0700);
try {
    $archive = new Archive($dir);
    $bytes = "original\0bytes";
    $sha = $archive->store($bytes);
    checkMedia($sha === hash('sha256', $bytes), 'exact content address');
    checkMedia($archive->store($bytes) === $sha, 'duplicate upload does not overwrite');
    checkMedia(file_get_contents($dir.'/'.$sha) === $bytes && $archive->verify($sha), 'stored bytes match');
    file_put_contents($dir.'/'.$sha, 'damaged');
    checkMedia(! $archive->verify($sha), 'detect corruption');
    $refused = false;
    try {
        $archive->store($bytes);
    } catch (RuntimeException) {
        $refused = true;
    }
    checkMedia($refused && file_get_contents($dir.'/'.$sha) === 'damaged', 'refuses to overwrite corrupt object');

    // cjpeg without -optimize intentionally uses standard Huffman tables.
    // A GD-generated JPEG can already be entropy-optimized by its encoder.
    $ppm = "P6\n512 512\n255\n";
    for ($y = 0; $y < 512; $y++) {
        for ($x = 0; $x < 512; $x++) {
            $ppm .= chr($x % 256).chr($y % 256).chr(($x + $y) % 256);
        }
    }
    file_put_contents($dir.'/fixture.ppm', $ppm);
    $encoder = new \Symfony\Component\Process\Process([
        'cjpeg', '-quality', '90', '-outfile', $dir.'/fixture.jpg', $dir.'/fixture.ppm',
    ]);
    $encoder->setTimeout(15);
    $encoder->mustRun();
    $raw = file_get_contents($dir.'/fixture.jpg');
    // Add COM immediately after JFIF; jpegtran writes the JFIF marker first.
    checkMedia(substr($raw, 2, 2) === "\xff\xe0", 'standard JFIF fixture');
    $app0End = 4 + unpack('n', substr($raw, 4, 2))[1];
    $comment = 'NPIUB metadata preservation';
    $raw = substr($raw, 0, $app0End)."\xff\xfe".pack('n', strlen($comment) + 2).$comment.substr($raw, $app0End);
    $originalSha = hash('sha256', $raw);
    $candidate = Jpeg::optimize($raw);
    checkMedia(is_string($candidate) && strlen($candidate) < strlen($raw), 'real JPEG entropy optimization');
    checkMedia(hash('sha256', $raw) === $originalSha, 'JPEG input unchanged');
    checkMedia(str_contains($candidate, $comment), 'JPEG comment retained');
    $a = imagecreatefromstring($raw);
    $b = imagecreatefromstring($candidate);
    checkMedia(imagesx($a) === imagesx($b) && imagesy($a) === imagesy($b), 'JPEG dimensions identical');
    $identical = true;
    for ($y = 0; $y < imagesy($a); $y++) {
        for ($x = 0; $x < imagesx($a); $x++) {
            if (imagecolorat($a, $x, $y) !== imagecolorat($b, $x, $y)) {
                $identical = false;
                break 2;
            }
        }
    }
    checkMedia($identical, 'independent GD pixel-by-pixel equality');
    checkMedia(Jpeg::optimize($raw.'trailing') === null, 'trailing bytes rejected');
    checkMedia(Jpeg::optimize('not JPEG') === null, 'unsupported input rejected');

    // A full-resolution camera-sized synthetic fixture. The optimizer checks
    // the complete decoded PNM hashes without allocating both rasters in PHP.
    $row = '';
    for ($x = 0; $x < 6000; $x++) {
        $row .= chr($x % 256).chr(($x * 3) % 256).chr(($x * 7) % 256);
    }
    $ppmHandle = fopen($dir.'/camera.ppm', 'wb');
    fwrite($ppmHandle, "P6\n6000 4000\n255\n");
    for ($y = 0; $y < 4000; $y++) {
        fwrite($ppmHandle, $row);
    }
    fclose($ppmHandle);
    $encoder = new \Symfony\Component\Process\Process([
        'cjpeg', '-quality', '95', '-outfile', $dir.'/camera.jpg', $dir.'/camera.ppm',
    ]);
    $encoder->setTimeout(30);
    $encoder->mustRun();
    $camera = file_get_contents($dir.'/camera.jpg');
    $candidate = Jpeg::optimize($camera);
    checkMedia(is_string($candidate) && strlen($candidate) < strlen($camera), '24 MP JPEG lossless optimization');
    $dimensions = getimagesizefromstring($candidate);
    checkMedia($dimensions[0] === 6000 && $dimensions[1] === 4000, '24 MP original dimensions preserved');
} finally {
    foreach (glob($dir.'/*') as $file) {
        unlink($file);
    }
    rmdir($dir);
}
