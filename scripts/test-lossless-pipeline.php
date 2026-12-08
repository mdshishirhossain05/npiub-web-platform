<?php

require __DIR__.'/../vendor/autoload.php';

use App\Support\LosslessMediaPipeline;
use App\Support\OriginalMediaArchive;

function assertPipeline(bool $ok, string $label): void
{
    if (! $ok) {
        throw new RuntimeException($label);
    }
    echo "PASS: $label\n";
}

function pipelineChunk(string $type, string $data): string
{
    return pack('N', strlen($data)).$type.$data.hash('crc32b', $type.$data, true);
}

$root = sys_get_temp_dir().'/npiub-pipeline-'.bin2hex(random_bytes(12));
mkdir($root, 0700);
mkdir($root.'/originals', 0700);
mkdir($root.'/derivatives', 0700);
try {
    $originals = new OriginalMediaArchive($root.'/originals');
    $derivatives = new OriginalMediaArchive($root.'/derivatives');
    $pipeline = new LosslessMediaPipeline($originals, $derivatives);
    $raw = str_repeat("\0".str_repeat("\x12\x34\x56\x78", 128), 64);
    $png = "\x89PNG\r\n\x1a\n".pipelineChunk('IHDR', pack('NNCCCCC', 128, 64, 8, 6, 0, 0, 0))
        .pipelineChunk('IDAT', gzcompress($raw, 0)).pipelineChunk('IEND', '');
    $result = $pipeline->process($png);
    assertPipeline($result['status'] === 'optimized' && $result['delivery_bytes'] < strlen($png), 'smaller delivery copy');
    assertPipeline($result['original_sha256'] === hash('sha256', $png), 'original address');
    assertPipeline(file_get_contents($root.'/originals/'.$result['original_sha256']) === $png, 'exact original archive bytes');
    assertPipeline($derivatives->verify($result['delivery_sha256']), 'verified private derivative');
    assertPipeline($pipeline->process($png) === $result, 'repeat processing is idempotent');
    $optimized = file_get_contents($root.'/derivatives/'.$result['delivery_sha256']);
    $fallback = $pipeline->process($optimized);
    assertPipeline($fallback['status'] === 'original' && $fallback['delivery_sha256'] === $fallback['original_sha256'], 'no savings falls back to original');

    $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7', true);
    $fallback = $pipeline->process($gif);
    assertPipeline($fallback['status'] === 'original' && $originals->verify($fallback['original_sha256']), 'unsupported optimizer format preserved');
    $refused = false;
    try {
        $pipeline->process('not an image');
    } catch (RuntimeException) {
        $refused = true;
    }
    assertPipeline($refused, 'non-image rejected');
} finally {
    foreach (['originals', 'derivatives'] as $sub) {
        foreach (glob($root.'/'.$sub.'/*') as $file) {
            unlink($file);
        }
        rmdir($root.'/'.$sub);
    }
    rmdir($root);
}
