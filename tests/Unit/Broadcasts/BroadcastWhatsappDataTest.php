<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastWhatsappData;
use Bunce\Laravel\Enums\ScheduleType;

it('adds the whatsapp template after the shared fields', function (): void {
    $data = new BroadcastWhatsappData(
        broadcast: new BroadcastData('News', 'Hello', ScheduleType::SEND_NOW, allCustomers: true),
        whatsappTemplateId: '77384334',
    );

    expect($data->toArray())->toBe([
        'subject' => 'News',
        'message' => 'Hello',
        'all_customers' => true,
        'schedule_type' => 'send-now',
        'whatsapp_template_id' => '77384334',
    ]);
});
