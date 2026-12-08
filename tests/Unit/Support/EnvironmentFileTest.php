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
