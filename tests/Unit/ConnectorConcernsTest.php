<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Concerns\ManagesAttributes;
use Bunce\Laravel\Concerns\ManagesBroadcasts;
use Bunce\Laravel\Concerns\ManagesCustomers;
use Bunce\Laravel\Concerns\ManagesEvents;
use Bunce\Laravel\Concerns\ManagesMessaging;
use Bunce\Laravel\Concerns\ManagesSegments;

it('uses the ManagesCustomers concern', function (): void {
    expect(class_uses(BunceConnector::class))->toHaveKey(ManagesCustomers::class);
});

it('uses the ManagesEvents concern', function (): void {
    expect(class_uses(BunceConnector::class))->toHaveKey(ManagesEvents::class);
});

it('uses the ManagesMessaging concern', function (): void {
    expect(class_uses(BunceConnector::class))->toHaveKey(ManagesMessaging::class);
});

it('uses the ManagesSegments concern', function (): void {
    expect(class_uses(BunceConnector::class))->toHaveKey(ManagesSegments::class);
});

it('uses the ManagesAttributes concern', function (): void {
    expect(class_uses(BunceConnector::class))->toHaveKey(ManagesAttributes::class);
});

it('uses the ManagesBroadcasts concern', function (): void {
    expect(class_uses(BunceConnector::class))->toHaveKey(ManagesBroadcasts::class);
});
