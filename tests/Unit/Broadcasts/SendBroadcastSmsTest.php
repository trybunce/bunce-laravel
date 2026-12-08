<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastSmsData;
use Bunce\Laravel\Enums\ScheduleType;
use Bunce\Laravel\Requests\Broadcasts\SendBroadcastSms;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;

it('posts the sms broadcast to /broadcast/send/sms', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'message' => 'Broadcast sent', 'data' => null])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new SendBroadcastSms(new BroadcastSmsData(
        new BroadcastData('News', 'Hello', ScheduleType::SEND_NOW, allCustomers: true),
        trackLinks: true,
        includeUnsubscribeLink: false,
    )));

    $mockClient->assertSent(function (SendBroadcastSms $request, Response $response): bool {
        $sent = $response->getPsrRequest();

        return $sent->getMethod() === 'POST'
            && $sent->getUri()->getPath() === '/v1/broadcast/send/sms'
            && (string) $sent->getBody() === '{"subject":"News","message":"Hello","all_customers":true,"schedule_type":"send-now","track_links":true,"include_unsubscribe_link":false}';
    });
});
