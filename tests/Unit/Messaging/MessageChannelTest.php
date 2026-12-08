<?php

declare(strict_types=1);

use Bunce\Laravel\Enums\MessageChannel;

it('has the channels a transactional message can use', function (): void {
    expect(MessageChannel::EMAIL->value)->toBe('email')
        ->and(MessageChannel::SMS->value)->toBe('sms')
        ->and(MessageChannel::PUSH_NOTIFICATION->value)->toBe('push-notification')
        ->and(MessageChannel::WHATSAPP->value)->toBe('whatsapp')
        ->and(array_map(fn (MessageChannel $channel): string => $channel->value, MessageChannel::cases()))
        ->toBe(['email', 'sms', 'push-notification', 'whatsapp']);
});

it('resolves a message channel from its value', function (): void {
    expect(MessageChannel::from('push-notification'))->toBe(MessageChannel::PUSH_NOTIFICATION)
        ->and(MessageChannel::tryFrom('push_notification'))->toBeNull();
});
