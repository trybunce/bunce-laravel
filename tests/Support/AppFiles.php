<?php

declare(strict_types=1);

namespace Bunce\Laravel\Tests\Support;

/**
 * Files in the Testbench application that a test writes. restore() puts each one back as it was: the content it had,
 * or no file at all.
 */
class AppFiles
{
    /**
     * @var array<string, string|null>
     */
    private static array $originals = [];

    /**
     * Remembers the file before the test touches it.
     */
    public static function track(string $path): string
    {
        if (! array_key_exists($path, self::$originals)) {
            self::$originals[$path] = is_file($path) ? (string) file_get_contents($path) : null;
        }

        return $path;
    }

    public static function restore(): void
    {
        foreach (self::$originals as $path => $original) {
            if (is_dir($path)) {
                rmdir($path);
            }

            if ($original === null) {
                if (is_file($path)) {
                    unlink($path);
                }
            } else {
                file_put_contents($path, $original);
            }
        }

        self::$originals = [];
    }
}
