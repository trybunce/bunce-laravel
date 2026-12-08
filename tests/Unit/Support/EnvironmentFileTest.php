<?php

declare(strict_types=1);

use Bunce\Laravel\Support\EnvironmentFile;
use Bunce\Laravel\Tests\Support\TemporaryDirectory;

afterEach(function (): void {
    TemporaryDirectory::deleteAll();
});

it('creates the file when it does not exist', function (): void {
    $path = TemporaryDirectory::create().'/.env';

    (new EnvironmentFile($path))->set('BUNCE_SECRET_KEY', 'sk_live_abc');

    expect(file_get_contents($path))->toBe("BUNCE_SECRET_KEY=sk_live_abc\n");
});

it('appends a variable on its own line', function (): void {
    $path = TemporaryDirectory::create().'/.env';
    file_put_contents($path, "APP_NAME=Example\nAPP_ENV=local");

    (new EnvironmentFile($path))->set('BUNCE_SECRET_KEY', 'sk_live_abc');

    expect(file_get_contents($path))->toBe("APP_NAME=Example\nAPP_ENV=local\nBUNCE_SECRET_KEY=sk_live_abc\n");
});

it('replaces the line of a variable that is already set', function (): void {
    $path = TemporaryDirectory::create().'/.env';
    file_put_contents($path, "APP_NAME=Example\nBUNCE_SECRET_KEY=old\n# BUNCE_SECRET_KEY=commented\nBUNCE_SECRET_KEY_X=other\n");

    (new EnvironmentFile($path))->set('BUNCE_SECRET_KEY', 'sk_live_new');

    expect(file_get_contents($path))->toBe("APP_NAME=Example\nBUNCE_SECRET_KEY=sk_live_new\n# BUNCE_SECRET_KEY=commented\nBUNCE_SECRET_KEY_X=other\n");
});

it('keeps the windows line endings of the other lines when it replaces a line', function (): void {
    $path = TemporaryDirectory::create().'/.env';
    file_put_contents($path, "APP_NAME=Example\r\nBUNCE_SECRET_KEY=old\r\nAPP_ENV=local\r\n");

    (new EnvironmentFile($path))->set('BUNCE_SECRET_KEY', 'new');

    expect(file_get_contents($path))->toBe("APP_NAME=Example\r\nBUNCE_SECRET_KEY=new\r\nAPP_ENV=local\r\n");
});

it('leaves a plain value unquoted', function (): void {
    $path = TemporaryDirectory::create().'/.env';

    (new EnvironmentFile($path))->set('BUNCE_SECRET_KEY', 'sk_live_AbC-123.xyz');

    expect(file_get_contents($path))->toBe("BUNCE_SECRET_KEY=sk_live_AbC-123.xyz\n");
});

it('quotes a value that has a space or a hash', function (string $value, string $line): void {
    $path = TemporaryDirectory::create().'/.env';

    (new EnvironmentFile($path))->set('BUNCE_SECRET_KEY', $value);

    expect(file_get_contents($path))->toBe($line."\n");
})->with([
    'space' => ['sk live', 'BUNCE_SECRET_KEY="sk live"'],
    'hash' => ['sk#live', 'BUNCE_SECRET_KEY="sk#live"'],
]);

it('escapes the characters that dotenv reads inside double quotes', function (): void {
    $path = TemporaryDirectory::create().'/.env';

    (new EnvironmentFile($path))->set('BUNCE_SECRET_KEY', 'a "b" \\c $d');

    expect(file_get_contents($path))->toBe("BUNCE_SECRET_KEY=\"a \\\"b\\\" \\\\c \\\$d\"\n");
});

it('quotes a value that has a quote, a backslash or a dollar sign', function (string $value): void {
    $path = TemporaryDirectory::create().'/.env';

    (new EnvironmentFile($path))->set('BUNCE_SECRET_KEY', $value);

    expect(file_get_contents($path))->toStartWith('BUNCE_SECRET_KEY="');
})->with(["'abc", 'a"b', 'a\\b', 'a$b']);

it('writes a replacement value literally', function (): void {
    $path = TemporaryDirectory::create().'/.env';
    file_put_contents($path, "BUNCE_SECRET_KEY=old\n");

    (new EnvironmentFile($path))->set('BUNCE_SECRET_KEY', 'a\\1$1');

    expect(file_get_contents($path))->toBe("BUNCE_SECRET_KEY=\"a\\\\1\\\$1\"\n");
});

it('rejects a variable name that is not valid', function (string $key): void {
    $path = TemporaryDirectory::create().'/.env';

    expect(fn () => (new EnvironmentFile($path))->set($key, 'value'))
        ->toThrow(InvalidArgumentException::class, 'The environment variable name is not valid.')
        ->and(file_exists($path))->toBeFalse();
})->with(['empty' => '', 'space' => 'A B', 'equals sign' => 'A=B', 'new line' => "A\nB", 'leading digit' => '1A']);

it('rejects a value with a control character', function (string $value): void {
    $path = TemporaryDirectory::create().'/.env';

    expect(fn () => (new EnvironmentFile($path))->set('BUNCE_SECRET_KEY', $value))
        ->toThrow(InvalidArgumentException::class, 'The environment variable value must not contain control characters.')
        ->and(file_exists($path))->toBeFalse();
})->with(['new line' => "sk_live\nEVIL=1", 'carriage return' => "sk\rlive", 'nul' => "sk\0live", 'escape' => "sk\x1Blive"]);

it('creates a new file that only its owner can read', function (): void {
    $path = TemporaryDirectory::create().'/.env';

    (new EnvironmentFile($path))->set('BUNCE_SECRET_KEY', 'sk_live_abc');

    expect(fileperms($path) & 0777)->toBe(0600);
});

it('keeps the permissions of a file that exists', function (): void {
    $path = TemporaryDirectory::create().'/.env';
    file_put_contents($path, "APP_NAME=Example\n");
    chmod($path, 0644);

    (new EnvironmentFile($path))->set('BUNCE_SECRET_KEY', 'sk_live_abc');

    expect(fileperms($path) & 0777)->toBe(0644);
});

it('throws a clear exception when the file cannot be written', function (): void {
    $path = TemporaryDirectory::create().'/.env';
    mkdir($path);

    expect(fn () => (new EnvironmentFile($path))->set('BUNCE_SECRET_KEY', 'sk_live_abc'))
        ->toThrow(RuntimeException::class, 'The environment file could not be written.');
});

it('throws a clear exception when the directory does not exist', function (): void {
    $path = TemporaryDirectory::create().'/missing/.env';

    expect(fn () => (new EnvironmentFile($path))->set('BUNCE_SECRET_KEY', 'sk_live_abc'))
        ->toThrow(RuntimeException::class, 'The environment file could not be written.');
});

it('refuses to overwrite a file it cannot read', function (): void {
    $path = TemporaryDirectory::create().'/.env';
    file_put_contents($path, "APP_NAME=Example\nSECRET=keep-me\n");
    chmod($path, 0200);

    try {
        expect(fn () => (new EnvironmentFile($path))->set('BUNCE_SECRET_KEY', 'sk_live_abc'))
            ->toThrow(RuntimeException::class, 'The environment file could not be read.');
    } finally {
        chmod($path, 0600);
    }

    expect(file_get_contents($path))->toBe("APP_NAME=Example\nSECRET=keep-me\n");
})->skip(fn (): bool => function_exists('posix_geteuid') && posix_geteuid() === 0, 'root can read any file');
