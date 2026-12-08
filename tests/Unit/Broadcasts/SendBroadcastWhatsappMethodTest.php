<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastWhatsappData;
use Bunce\Laravel\Enums\ScheduleType;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Broadcasts\SendBroadcastWhatsapp;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('sends a whatsapp broadcast through the facade root', function (): void {
    MockClient::global([
        SendBroadcastWhatsapp::class => MockResponse::make(['success' => true, 'message' => 'Broadcast sent successfully', 'data' => null]),
    ]);

    // The facade has no @method lines yet (Task 12), so the root is narrowed for PHPStan.
    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    $sent = $bunce->sendBroadcastWhatsapp(new BroadcastWhatsappData(
        new BroadcastData('News', 'Hello', ScheduleType::SEND_NOW, allCustomers: true),
        whatsappTemplateId: '77384334',
    ));

    expect($sent)->toBeTrue();
    MockClient::getGlobal()?->assertSentCount(1);
});

it('returns false when the API does not report success', function (): void {
    MockClient::global([
        SendBroadcastWhatsapp::class => MockResponse::make(['message' => 'Not queued']),
    ]);

    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    expect($bunce->sendBroadcastWhatsapp(new BroadcastWhatsappData(
        new BroadcastData('News', 'Hello', ScheduleType::SEND_NOW, allCustomers: true),
        whatsappTemplateId: '77384334',
    )))->toBeFalse();
});
