<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastSmsData;
use Bunce\Laravel\Enums\ScheduleType;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Broadcasts\SendBroadcastSms;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('throws on a failed sendBroadcastSms()', function (): void {
    MockClient::global([
        SendBroadcastSms::class => MockResponse::make([
            'success' => false,
            'message' => 'The given data was invalid.',
            'errors' => ['recipients' => ['The recipients field is required when all customers is not present.']],
        ], 422),
    ]);

    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    $bunce->sendBroadcastSms(new BroadcastSmsData(
        new BroadcastData('News', 'Hello', ScheduleType::SEND_NOW),
        trackLinks: true,
        includeUnsubscribeLink: true,
    ));
})->throws(BunceValidationException::class, 'The given data was invalid.');
