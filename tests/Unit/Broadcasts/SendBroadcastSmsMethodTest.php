<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastSmsData;
use Bunce\Laravel\Enums\ScheduleType;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Broadcasts\SendBroadcastSms;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('sends an sms broadcast through the facade root', function (): void {
    MockClient::global([
        SendBroadcastSms::class => MockResponse::make(['success' => true, 'message' => 'Broadcast sent successfully', 'data' => null]),
    ]);

    $sent = Bunce::sendBroadcastSms(new BroadcastSmsData(
        new BroadcastData('News', 'Hello', ScheduleType::SEND_NOW, allCustomers: true),
        trackLinks: true,
        includeUnsubscribeLink: true,
    ));

    expect($sent)->toBeTrue();
    MockClient::getGlobal()?->assertSentCount(1);
});

it('returns false when the API does not report success', function (): void {
    MockClient::global([
        SendBroadcastSms::class => MockResponse::make(['message' => 'Not queued']),
    ]);

    expect(Bunce::sendBroadcastSms(new BroadcastSmsData(
        new BroadcastData('News', 'Hello', ScheduleType::SEND_NOW, allCustomers: true),
        trackLinks: false,
        includeUnsubscribeLink: false,
    )))->toBeFalse();
});
