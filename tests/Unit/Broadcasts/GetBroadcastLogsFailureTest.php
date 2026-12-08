<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Broadcasts\GetBroadcastLogsData;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Broadcasts\GetBroadcastLogs;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('throws on a failed getBroadcastLogs()', function (): void {
    MockClient::global([
        GetBroadcastLogs::class => MockResponse::make([
            'success' => false,
            'message' => 'The selected statuses.0 is invalid.',
            'errors' => ['statuses.0' => ['The selected statuses.0 is invalid.']],
        ], 422),
    ]);

    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    $bunce->getBroadcastLogs(new GetBroadcastLogsData(statuses: ['queued']));
})->throws(BunceValidationException::class, 'The selected statuses.0 is invalid.');
