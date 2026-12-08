<?php

declare(strict_types=1);

use Illuminate\Support\Env;

/**
 * @return array<string, mixed>
 */
function bunceConfigFile(): array
{
    /** @var array<string, mixed> $config */
    $config = require __DIR__.'/../../config/bunce.php';

    return $config;
}

it('has the documented defaults', function (): void {
    expect(bunceConfigFile())->toBe([
        'secret_key' => null,
        'base_url' => 'https://api.bunce.so/v1',
        'timeout' => 30,
        'connect_timeout' => 10,
    ]);
});

it('reads every value from the environment', function (): void {
    $repository = Env::getRepository();

    $repository->set('BUNCE_SECRET_KEY', 'sk_from_env');
    $repository->set('BUNCE_BASE_URL', 'https://example.test/v2');
    $repository->set('BUNCE_TIMEOUT', '5');
    $repository->set('BUNCE_CONNECT_TIMEOUT', '2');

    try {
        expect(bunceConfigFile())->toBe([
            'secret_key' => 'sk_from_env',
            'base_url' => 'https://example.test/v2',
            'timeout' => '5',
            'connect_timeout' => '2',
        ]);
    } finally {
        $repository->clear('BUNCE_SECRET_KEY');
        $repository->clear('BUNCE_BASE_URL');
        $repository->clear('BUNCE_TIMEOUT');
        $repository->clear('BUNCE_CONNECT_TIMEOUT');
    }
});
