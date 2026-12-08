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

    (new EnvironmentFile($path))->set('BUNCE_SECRET_KEY', 'sk_live_new$1');

    expect(file_get_contents($path))->toBe("APP_NAME=Example\nBUNCE_SECRET_KEY=sk_live_new\$1\n# BUNCE_SECRET_KEY=commented\nBUNCE_SECRET_KEY_X=other\n");
});

it('keeps the windows line endings of the other lines when it replaces a line', function (): void {
    $path = TemporaryDirectory::create().'/.env';
    file_put_contents($path, "APP_NAME=Example\r\nBUNCE_SECRET_KEY=old\r\nAPP_ENV=local\r\n");

    (new EnvironmentFile($path))->set('BUNCE_SECRET_KEY', 'new');

    expect(file_get_contents($path))->toBe("APP_NAME=Example\r\nBUNCE_SECRET_KEY=new\r\nAPP_ENV=local\r\n");
});
