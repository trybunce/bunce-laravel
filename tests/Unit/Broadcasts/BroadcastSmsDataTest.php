<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastSmsData;
use Bunce\Laravel\Enums\ScheduleType;

it('adds the sms fields after the shared fields', function (): void {
    $data = new BroadcastSmsData(
        broadcast: new BroadcastData('News', 'Hello', ScheduleType::SEND_NOW, allCustomers: true),
        trackLinks: true,
        includeUnsubscribeLink: false,
    );

    expect($data->toArray())->toBe([
        'subject' => 'News',
        'message' => 'Hello',
        'all_customers' => true,
        'schedule_type' => 'send-now',
        'track_links' => true,
        'include_unsubscribe_link' => false,
    ]);
});
