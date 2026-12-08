<?php

declare(strict_types=1);

namespace Bunce\Laravel\Support;

/**
 * Writes variables into a dotenv file.
 */
class EnvironmentFile
{
    public function __construct(
        private readonly string $path,
    ) {}

    /**
     * Sets a variable: appends it to the file, creating the file when it does not exist.
     */
    public function set(string $key, #[\SensitiveParameter] string $value): void
    {
        $contents = is_file($this->path) ? (string) file_get_contents($this->path) : '';

        if ($contents !== '' && ! str_ends_with($contents, "\n")) {
            $contents .= "\n";
        }

        file_put_contents($this->path, $contents.$key.'='.$value."\n", LOCK_EX);
    }
}
