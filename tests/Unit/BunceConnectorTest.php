<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Saloon\Http\Connector;

it('is a saloon connector', function (): void {
    expect(new BunceConnector)->toBeInstanceOf(Connector::class)
        ->and(BunceConnector::VERSION)->toBe('0.1.0');
});

it('resolves the default base url', function (): void {
    expect((new BunceConnector)->resolveBaseUrl())->toBe('https://api.bunce.so/v1');
});

it('reads the base url from config', function (): void {
    config()->set('bunce.base_url', 'https://eu.bunce.so/v1');

    expect((new BunceConnector)->resolveBaseUrl())->toBe('https://eu.bunce.so/v1');
});

it('falls back to the default base url when the config is empty', function (): void {
    config()->set('bunce.base_url', null);

    expect((new BunceConnector)->resolveBaseUrl())->toBe('https://api.bunce.so/v1');
});

it('strips trailing slashes from the base url', function (string $configured): void {
    config()->set('bunce.base_url', $configured);

    expect((new BunceConnector)->resolveBaseUrl())->toBe('https://eu.bunce.so/v1');
})->with([
    'one slash' => 'https://eu.bunce.so/v1/',
    'many slashes' => 'https://eu.bunce.so/v1///',
]);

it('appends /v1 when the base url has no version', function (string $configured, string $expected): void {
    config()->set('bunce.base_url', $configured);

    expect((new BunceConnector)->resolveBaseUrl())->toBe($expected);
})->with([
    'bare host' => ['https://api.bunce.so', 'https://api.bunce.so/v1'],
    'bare host with slash' => ['https://api.bunce.so/', 'https://api.bunce.so/v1'],
    'path without version' => ['https://example.test/bunce', 'https://example.test/bunce/v1'],
    'version one' => ['https://api.bunce.so/v1', 'https://api.bunce.so/v1'],
    'version two' => ['https://api.bunce.so/v2', 'https://api.bunce.so/v2'],
    'version with slash' => ['https://api.bunce.so/v10/', 'https://api.bunce.so/v10'],
]);
