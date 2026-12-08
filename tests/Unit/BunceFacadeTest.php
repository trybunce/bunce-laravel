<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Facades\Bunce;

it('resolves the connector singleton', function (): void {
    expect(Bunce::getFacadeRoot() === app(BunceConnector::class))->toBeTrue();
});
