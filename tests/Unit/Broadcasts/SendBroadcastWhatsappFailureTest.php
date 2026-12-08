<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastWhatsappData;
use Bunce\Laravel\Enums\ScheduleType;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Broadcasts\SendBroadcastWhatsapp;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('throws on a failed sendBroadcastWhatsapp()', function (): void {
    MockClient::global([
        SendBroadcastWhatsapp::class => MockResponse::make([
            'success' => false,
            'message' => 'The given data was invalid.',
            'errors' => ['whatsapp_template_id' => ['The whatsapp template id field is required.']],
        ], 422),
    ]);

    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    $bunce->sendBroadcastWhatsapp(new BroadcastWhatsappData(
        new BroadcastData('News', 'Hello', ScheduleType::SEND_NOW, allCustomers: true),
        whatsappTemplateId: '',
    ));
})->throws(BunceValidationException::class, 'The given data was invalid.');
