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
    'tab' => ["sk\tlive", "BUNCE_SECRET_KEY=\"sk\tlive\""],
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
