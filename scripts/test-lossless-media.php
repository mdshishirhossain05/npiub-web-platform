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

    $image = imagecreatetruecolor(512, 512);
    for ($y = 0; $y < 512; $y++) {
        for ($x = 0; $x < 512; $x++) {
            imagesetpixel($image, $x, $y, (($x % 256) << 16) | (($y % 256) << 8) | (($x + $y) % 256));
        }
    }
    ob_start();
    imagejpeg($image, null, 90);
    $raw = ob_get_clean();
    imagedestroy($image);
    // Valid comment marker appended before the first original marker.
    $comment = 'NPIUB metadata preservation';
    $raw = substr($raw, 0, 2)."\xff\xfe".pack('n', strlen($comment) + 2).$comment.substr($raw, 2);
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
} finally {
    foreach (glob($dir.'/*') as $file) {
        unlink($file);
    }
    rmdir($dir);
}
