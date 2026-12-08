<?php

namespace App\Support;

use RuntimeException;

/**
 * Content-addressed, write-once-by-this-service archive for validated uploads.
 * Root must be provisioned outside the web root on a private local filesystem.
 * This is not an OS-level immutable backup or object-lock implementation.
 */
final class OriginalMediaArchive
{
    public function __construct(private readonly string $root)
    {
        if (! is_dir($root) || is_link($root) || ! is_writable($root)) {
            throw new RuntimeException('Private archive root is unavailable.');
        }
    }

    /** Store exact uploaded bytes; return their SHA-256 address. */
    public function store(string $bytes): string
    {
        if ($bytes === '' || strlen($bytes) > 12 * 1024 * 1024) {
            throw new RuntimeException('Original exceeds archive bounds or is empty.');
        }
        $sha = hash('sha256', $bytes);
        $path = $this->path($sha);
        if (file_exists($path) || is_link($path)) {
            if (! $this->verify($sha)) {
                throw new RuntimeException('Existing archive object is corrupt.');
            }

            return $sha;
        }

        $tmp = $this->root.'/.incoming-'.bin2hex(random_bytes(16));
        $handle = @fopen($tmp, 'xb');
        if ($handle === false) {
            throw new RuntimeException('Cannot create archive temporary file.');
        }
        try {
            if (! chmod($tmp, 0600) || fwrite($handle, $bytes) !== strlen($bytes) || ! fflush($handle)) {
                throw new RuntimeException('Cannot write complete archive object.');
            }
            if (function_exists('fsync') && ! fsync($handle)) {
                throw new RuntimeException('Cannot synchronize archive object.');
            }
            fclose($handle);
            $handle = null;
            if (! hash_equals($sha, (string) hash_file('sha256', $tmp))) {
                throw new RuntimeException('Archive write verification failed.');
            }
            // Atomic publish with no overwrite, even on a concurrent upload.
            if (! @link($tmp, $path) && ! $this->verify($sha)) {
                throw new RuntimeException('Cannot publish verified original.');
            }
            if (! $this->verify($sha)) {
                throw new RuntimeException('Published archive verification failed.');
            }

            return $sha;
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
            @unlink($tmp);
        }
    }

    /** Read a bounded original and verify the exact returned bytes. */
    public function read(string $sha): string
    {
        $path = $this->path($sha);
        if (! is_file($path) || is_link($path)) {
            throw new RuntimeException('Original archive object is missing.');
        }
        $bytes = @file_get_contents($path, false, null, 0, 12 * 1024 * 1024 + 1);
        if (! is_string($bytes) || strlen($bytes) > 12 * 1024 * 1024
            || ! hash_equals($sha, hash('sha256', $bytes))) {
            throw new RuntimeException('Original archive object failed integrity verification.');
        }

        return $bytes;
    }

    public function verify(string $sha): bool
    {
        $path = $this->path($sha);
        if (! is_file($path) || is_link($path)) {
            return false;
        }
        $actual = @hash_file('sha256', $path);

        return is_string($actual) && hash_equals($sha, $actual);
    }

    private function path(string $sha): string
    {
        if (! preg_match('/\A[a-f0-9]{64}\z/', $sha)) {
            throw new RuntimeException('Invalid archive address.');
        }

        return $this->root.'/'.$sha;
    }
}
