<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Concerns\ManagesCustomers;

it('uses the ManagesCustomers concern', function (): void {
    expect(class_uses(BunceConnector::class))->toHaveKey(ManagesCustomers::class);
});
