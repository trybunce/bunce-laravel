<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Broadcasts\GetBroadcastLogsData;
use Bunce\Laravel\Enums\BroadcastChannel;
use Bunce\Laravel\Enums\BroadcastLogStatus;

it('converts every filter to a query parameter', function (): void {
    $query = new GetBroadcastLogsData(
        statuses: [BroadcastLogStatus::SENT, 'opened'],
        channel: BroadcastChannel::PUSH_NOTIFICATION,
        broadcastId: 'b-1',
        customerIds: ['c-1', 'c-2'],
        from: '2026-11-01',
        to: '2026-11-30',
        perPage: 50,
        cursor: 'abc',
    );

    expect($query->toArray())->toBe([
        'statuses' => ['sent', 'opened'],
        'channel' => 'push_notification',
        'broadcast_id' => 'b-1',
        'customer_ids' => ['c-1', 'c-2'],
        'from' => '2026-11-01',
        'to' => '2026-11-30',
        'per_page' => 50,
        'cursor' => 'abc',
    ]);
});

it('passes a string channel through', function (): void {
    expect((new GetBroadcastLogsData(channel: 'email'))->toArray())->toBe(['channel' => 'email']);
});

it('leaves out the filters that are null', function (): void {
    expect((new GetBroadcastLogsData)->toArray())->toBe([]);
});
