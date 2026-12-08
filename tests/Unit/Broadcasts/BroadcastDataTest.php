<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastRecipientsData;
use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\Enums\RecipientType;
use Bunce\Laravel\Enums\ScheduleType;

it('converts the shared fields to the API shape', function (): void {
    $broadcast = new BroadcastData(
        subject: 'News',
        message: 'Hello',
        scheduleType: ScheduleType::SEND_NOW,
        recipients: new BroadcastRecipientsData(RecipientType::CUSTOMER, [new CustomerData(customerId: 'c-1')]),
    );

    expect($broadcast->toArray())->toBe([
        'subject' => 'News',
        'message' => 'Hello',
        'recipients' => ['type' => 'customer', 'customers' => [['customer_id' => 'c-1']]],
        'schedule_type' => 'send-now',
    ]);
});

it('keeps all_customers when it is false', function (): void {
    $broadcast = new BroadcastData('News', 'Hello', ScheduleType::SEND_NOW, allCustomers: false);

    expect($broadcast->toArray())->toBe([
        'subject' => 'News',
        'message' => 'Hello',
        'all_customers' => false,
        'schedule_type' => 'send-now',
    ]);
});

it('nests the schedule date with its timezone', function (): void {
    $broadcast = new BroadcastData(
        'News',
        'Hello',
        ScheduleType::SEND_LATER,
        allCustomers: true,
        scheduleDate: '2026-12-12T09:00:00Z',
        timezone: 'Africa/Lagos',
    );

    expect($broadcast->toArray())->toBe([
        'subject' => 'News',
        'message' => 'Hello',
        'all_customers' => true,
        'schedule_type' => 'send-later',
        'schedule_date' => ['schedule_date' => '2026-12-12T09:00:00Z', 'timezone' => 'Africa/Lagos'],
    ]);
});

it('sends the schedule date in UTC unless a timezone is given', function (): void {
    $broadcast = new BroadcastData('News', 'Hello', ScheduleType::SEND_LATER, scheduleDate: '2026-12-12 09:00:00');

    expect($broadcast->toArray())->toBe([
        'subject' => 'News',
        'message' => 'Hello',
        'schedule_type' => 'send-later',
        'schedule_date' => ['schedule_date' => '2026-12-12 09:00:00', 'timezone' => 'UTC'],
    ]);
});
