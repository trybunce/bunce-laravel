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
