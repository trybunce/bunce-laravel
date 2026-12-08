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
     * Sets a variable: replaces its line when the file has one, otherwise appends it. The file is created when it does
     * not exist.
     */
    public function set(string $key, #[\SensitiveParameter] string $value): void
    {
        $contents = is_file($this->path) ? (string) file_get_contents($this->path) : '';
        $line = $key.'='.$this->format($value);

        $pattern = '/^'.preg_quote($key, '/').'=[^\r\n]*/m';

        if (preg_match($pattern, $contents) === 1) {
            $contents = (string) preg_replace_callback($pattern, fn (): string => $line, $contents);
        } else {
            if ($contents !== '' && ! str_ends_with($contents, "\n")) {
                $contents .= "\n";
            }

            $contents .= $line."\n";
        }

        file_put_contents($this->path, $contents, LOCK_EX);
    }

    /**
     * A value with white space or a hash is quoted, or dotenv would cut it. The characters that dotenv reads inside
     * quotes (quote, backslash and dollar sign) get quoted too and escaped.
     */
    private function format(#[\SensitiveParameter] string $value): string
    {
        if (preg_match('/[\s#"\'\\\\$]/', $value) !== 1) {
            return $value;
        }

        return '"'.addcslashes($value, '"\\$').'"';
    }
}
