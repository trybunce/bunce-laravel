<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastPushNotificationData;
use Bunce\Laravel\Enums\ScheduleType;
use Bunce\Laravel\Requests\Broadcasts\SendBroadcastPushNotification;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;

it('posts the push notification broadcast to /broadcast/send/push-notification', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'message' => 'Broadcast sent', 'data' => null])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new SendBroadcastPushNotification(new BroadcastPushNotificationData(
        new BroadcastData('News', 'Hello', ScheduleType::SEND_NOW, allCustomers: true),
    )));

    $mockClient->assertSent(function (SendBroadcastPushNotification $request, Response $response): bool {
        $sent = $response->getPsrRequest();

        return $sent->getMethod() === 'POST'
            && $sent->getUri()->getPath() === '/v1/broadcast/send/push-notification'
            && (string) $sent->getBody() === '{"subject":"News","message":"Hello","all_customers":true,"schedule_type":"send-now"}';
    });
});
