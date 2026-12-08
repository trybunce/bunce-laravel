<?php

declare(strict_types=1);

use Bunce\Laravel\Enums\BroadcastChannel;

it('has the broadcast channels of the API', function (): void {
    expect(BroadcastChannel::EMAIL->value)->toBe('email')
        ->and(BroadcastChannel::SMS->value)->toBe('sms')
        ->and(BroadcastChannel::WHATSAPP->value)->toBe('whatsapp')
        ->and(BroadcastChannel::PUSH_NOTIFICATION->value)->toBe('push_notification')
        ->and(array_map(fn (BroadcastChannel $channel): string => $channel->value, BroadcastChannel::cases()))
        ->toBe(['email', 'sms', 'whatsapp', 'push_notification']);
});

it('resolves a broadcast channel from its value', function (): void {
    expect(BroadcastChannel::from('push_notification'))->toBe(BroadcastChannel::PUSH_NOTIFICATION)
        ->and(BroadcastChannel::tryFrom('push-notification'))->toBeNull();
});
