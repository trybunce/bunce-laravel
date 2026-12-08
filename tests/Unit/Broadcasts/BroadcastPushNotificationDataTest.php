<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastPushNotificationData;
use Bunce\Laravel\Enums\ScheduleType;

it('converts the shared fields to the API shape', function (): void {
    $data = new BroadcastPushNotificationData(
        new BroadcastData('News', 'Hello', ScheduleType::SEND_NOW, allCustomers: true),
    );

    expect($data->toArray())->toBe([
        'subject' => 'News',
        'message' => 'Hello',
        'all_customers' => true,
        'schedule_type' => 'send-now',
    ]);
});
