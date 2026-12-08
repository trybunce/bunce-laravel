<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastEmailData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastRecipientsData;
use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\Enums\RecipientType;
use Bunce\Laravel\Enums\ScheduleType;
use Bunce\Laravel\Requests\Broadcasts\SendBroadcastEmail;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;

function emailBroadcastBody(BroadcastEmailData $data): string
{
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'message' => 'Broadcast sent', 'data' => null])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    return (string) $connector->send(new SendBroadcastEmail($data))->getPsrRequest()->getBody();
}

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

it('schedules an email broadcast for later', function (): void {
    $body = emailBroadcastBody(new BroadcastEmailData(new BroadcastData(
        subject: 'News',
        message: 'Hello',
        scheduleType: ScheduleType::SEND_LATER,
        allCustomers: true,
        scheduleDate: '2026-12-12T09:00:00Z',
        timezone: 'Africa/Lagos',
    )));

    expect($body)->toBe('{"subject":"News","message":"Hello","all_customers":true,"schedule_type":"send-later","schedule_date":{"schedule_date":"2026-12-12T09:00:00Z","timezone":"Africa\\/Lagos"}}');
});

it('sends an email broadcast to all customers without recipients', function (): void {
    $body = emailBroadcastBody(new BroadcastEmailData(
        new BroadcastData('News', 'Hello', ScheduleType::SEND_NOW, allCustomers: true),
    ));

    expect($body)->toBe('{"subject":"News","message":"Hello","all_customers":true,"schedule_type":"send-now"}')
        ->and($body)->not->toContain('recipients');
});

it('sends an email broadcast to segment recipients', function (): void {
    $body = emailBroadcastBody(new BroadcastEmailData(new BroadcastData(
        subject: 'News',
        message: 'Hello',
        scheduleType: ScheduleType::SEND_NOW,
        recipients: new BroadcastRecipientsData(RecipientType::SEGMENT, segments: ['seg-1', 'seg-2']),
    )));

    expect($body)->toBe('{"subject":"News","message":"Hello","recipients":{"type":"segment","segments":["seg-1","seg-2"]},"schedule_type":"send-now"}');
});

it('sends an email broadcast to customer recipients', function (): void {
    $body = emailBroadcastBody(new BroadcastEmailData(new BroadcastData(
        subject: 'News',
        message: 'Hello',
        scheduleType: ScheduleType::SEND_NOW,
        recipients: new BroadcastRecipientsData(RecipientType::CUSTOMER, [new CustomerData(customerId: 'c-1', email: 'ada@example.com')]),
    )));

    expect($body)->toBe('{"subject":"News","message":"Hello","recipients":{"type":"customer","customers":[{"customer_id":"c-1","email":"ada@example.com"}]},"schedule_type":"send-now"}');
});

it('sends empty email variables as an empty object', function (): void {
    $body = emailBroadcastBody(new BroadcastEmailData(
        new BroadcastData('News', 'Hello', ScheduleType::SEND_NOW, allCustomers: true),
        variables: [],
    ));

    expect($body)->toBe('{"subject":"News","message":"Hello","all_customers":true,"schedule_type":"send-now","variables":{}}');
});
