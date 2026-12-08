<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Broadcasts\GetBroadcasts;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('throws on a failed getBroadcasts()', function (): void {
    MockClient::global([
        GetBroadcasts::class => MockResponse::make([
            'success' => false,
            'message' => 'The given data was invalid.',
            'errors' => ['per_page' => ['The per page field must not be greater than 100.']],
        ], 422),
    ]);

    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    $bunce->getBroadcasts(perPage: 1000);
})->throws(BunceValidationException::class, 'The given data was invalid.');
