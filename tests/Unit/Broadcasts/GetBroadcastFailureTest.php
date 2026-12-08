<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Exceptions\BunceNotFoundException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Broadcasts\GetBroadcast;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('throws on a failed getBroadcast()', function (): void {
    MockClient::global([
        GetBroadcast::class => MockResponse::make(['success' => false, 'message' => 'Broadcast not found'], 404),
    ]);

    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    $bunce->getBroadcast('missing-id');
})->throws(BunceNotFoundException::class, 'Broadcast not found');
