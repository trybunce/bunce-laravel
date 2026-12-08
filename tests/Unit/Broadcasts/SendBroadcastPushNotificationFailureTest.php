<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastPushNotificationData;
use Bunce\Laravel\Enums\ScheduleType;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Broadcasts\SendBroadcastPushNotification;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('throws on a failed sendBroadcastPushNotification()', function (): void {
    MockClient::global([
        SendBroadcastPushNotification::class => MockResponse::make([
            'success' => false,
            'message' => 'The given data was invalid.',
            'errors' => ['recipients' => ['The recipients field is required when all customers is not present.']],
        ], 422),
    ]);

    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    $bunce->sendBroadcastPushNotification(new BroadcastPushNotificationData(
        new BroadcastData('News', 'Hello', ScheduleType::SEND_NOW),
    ));
})->throws(BunceValidationException::class, 'The given data was invalid.');
