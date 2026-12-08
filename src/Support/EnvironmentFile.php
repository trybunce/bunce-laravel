<?php

declare(strict_types=1);

namespace Bunce\Laravel\Support;

use InvalidArgumentException;
use RuntimeException;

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
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key) !== 1) {
            throw new InvalidArgumentException('The environment variable name is not valid.');
        }

        // A line break would end the line and let the rest of the value become another variable.
        if (preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            throw new InvalidArgumentException('The environment variable value must not contain control characters.');
        }

        $contents = $this->read();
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

        // The file holds a secret, so a new one is created without permissions for other users.
        if (! is_file($this->path) && (@touch($this->path) === false || ! @chmod($this->path, 0600))) {
            throw new RuntimeException('The environment file could not be written.');
        }

        if (@file_put_contents($this->path, $contents, LOCK_EX) === false) {
            throw new RuntimeException('The environment file could not be written.');
        }
    }

    /**
     * The content of the file, or '' when there is no file. A file that exists but cannot be read throws, because
     * writing after a failed read would replace the whole file with one line.
     */
    private function read(): string
    {
        if (! is_file($this->path)) {
            return '';
        }

        $contents = is_readable($this->path) ? @file_get_contents($this->path) : false;

        if ($contents === false) {
            throw new RuntimeException('The environment file could not be read.');
        }

        return $contents;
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
