<?php

declare(strict_types=1);

use Bunce\Laravel\Enums\BroadcastLogStatus;

it('has the broadcast log statuses of the API', function (): void {
    expect(array_map(fn (BroadcastLogStatus $status): string => $status->value, BroadcastLogStatus::cases()))
        ->toBe(['sent', 'delivered', 'opened', 'clicked', 'bounced', 'failed', 'complained', 'unsubscribed'])
        ->and(BroadcastLogStatus::SENT->value)->toBe('sent')
        ->and(BroadcastLogStatus::UNSUBSCRIBED->value)->toBe('unsubscribed');
});

it('resolves a broadcast log status from its value', function (): void {
    expect(BroadcastLogStatus::from('opened'))->toBe(BroadcastLogStatus::OPENED)
        ->and(BroadcastLogStatus::tryFrom('queued'))->toBeNull();
});
