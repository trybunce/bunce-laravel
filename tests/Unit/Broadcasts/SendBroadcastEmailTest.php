<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastEmailData;
use Bunce\Laravel\Enums\ScheduleType;
use Bunce\Laravel\Requests\Broadcasts\SendBroadcastEmail;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;

it('posts the email broadcast to /broadcast/send/email', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'message' => 'Broadcast sent', 'data' => null])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $data = new BroadcastEmailData(
        new BroadcastData('News', 'Hello', ScheduleType::SEND_NOW, allCustomers: true),
        senderEmail: 'news@example.com',
        senderName: 'Bunce News',
        messageType: 'notification',
    );

    $connector->send(new SendBroadcastEmail($data));

    $mockClient->assertSent(function (SendBroadcastEmail $request, Response $response): bool {
        $sent = $response->getPsrRequest();

        return $sent->getMethod() === 'POST'
            && $sent->getUri()->getPath() === '/v1/broadcast/send/email'
            && (string) $sent->getBody() === '{"subject":"News","message":"Hello","all_customers":true,"schedule_type":"send-now","sender_email":"news@example.com","sender_name":"Bunce News","message_type":"notification"}';
    });
});
