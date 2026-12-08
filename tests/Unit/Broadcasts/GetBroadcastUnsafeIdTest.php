<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Exceptions\InvalidPathSegmentException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Broadcasts\GetBroadcast;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('rejects unsafe IDs in getBroadcast()', function (string $broadcastId): void {
    $mockClient = MockClient::global([
        GetBroadcast::class => MockResponse::make(['success' => true, 'data' => ['id' => 'b-1']]),
    ]);

    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    expect(fn () => $bunce->getBroadcast($broadcastId))->toThrow(InvalidPathSegmentException::class);

    $mockClient->assertNothingSent();
})->with(['empty' => [''], 'slash' => ['a/b']]);
