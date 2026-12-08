<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastEmailData;
use Bunce\Laravel\Enums\ScheduleType;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Broadcasts\SendBroadcastEmail;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('sends an email broadcast through the facade root', function (): void {
    MockClient::global([
        SendBroadcastEmail::class => MockResponse::make(['success' => true, 'message' => 'Broadcast sent successfully', 'data' => null]),
    ]);

    $sent = Bunce::sendBroadcastEmail(new BroadcastEmailData(
        new BroadcastData('News', 'Hello', ScheduleType::SEND_NOW, allCustomers: true),
        senderEmail: 'news@example.com',
        senderName: 'Bunce News',
    ));

    expect($sent)->toBeTrue();
    MockClient::getGlobal()?->assertSentCount(1);
});

it('returns false when the API does not report success', function (): void {
    MockClient::global([
        SendBroadcastEmail::class => MockResponse::make(['message' => 'Not queued']),
    ]);

    expect(Bunce::sendBroadcastEmail(new BroadcastEmailData(
        new BroadcastData('News', 'Hello', ScheduleType::SEND_NOW, allCustomers: true),
    )))->toBeFalse();
});
