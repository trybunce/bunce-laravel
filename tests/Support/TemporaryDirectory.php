<?php

declare(strict_types=1);

namespace Bunce\Laravel\Tests\Support;

/**
 * Directories that a test creates under the system temp directory. deleteAll() removes them with their files.
 */
class TemporaryDirectory
{
    /**
     * @var list<string>
     */
    private static array $created = [];

    public static function create(): string
    {
        $path = sys_get_temp_dir().'/bunce-laravel-'.bin2hex(random_bytes(6));
        mkdir($path);
        self::$created[] = $path;

        return $path;
    }

    public static function deleteAll(): void
    {
        foreach (self::$created as $path) {
            self::delete($path);
        }

        self::$created = [];
    }

    private static function delete(string $path): void
    {
        if (is_link($path) || is_file($path)) {
            unlink($path);

            return;
        }

        foreach (scandir($path) ?: [] as $entry) {
            if ($entry !== '.' && $entry !== '..') {
                self::delete($path.'/'.$entry);
            }
        }

        rmdir($path);
    }
}
