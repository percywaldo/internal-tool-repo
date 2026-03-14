<?php

namespace App\Support;

use RuntimeException;
use Illuminate\Filesystem\Filesystem;

class ResilientFilesystem extends Filesystem
{
    /**
     * Write the contents of a file, replacing it atomically if it already exists.
     */
    public function replace($path, $content, $mode = null): void
    {
        clearstatcache(true, $path);

        $path = realpath($path) ?: $path;

        $tempPath = tempnam(dirname($path), basename($path));

        if (! is_null($mode)) {
            @chmod($tempPath, $mode);
        } else {
            @chmod($tempPath, 0777 - umask());
        }

        file_put_contents($tempPath, $content);

        if (! $this->renameWithRetry($tempPath, $path)) {
            @unlink($tempPath);

            throw new RuntimeException("Unable to move file [{$tempPath}] to [{$path}].");
        }
    }

    /**
     * Retry rename on Windows to handle temporary lock races.
     */
    private function renameWithRetry(string $from, string $to): bool
    {
        $maxAttempts = windows_os() ? 15 : 1;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            clearstatcache(true, $from);
            clearstatcache(true, $to);

            if (@rename($from, $to)) {
                return true;
            }

            if ($attempt < $maxAttempts) {
                usleep(50000 * $attempt);
            }
        }

        return false;
    }
}
