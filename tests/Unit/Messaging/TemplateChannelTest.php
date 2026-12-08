<?php

declare(strict_types=1);

use Bunce\Laravel\Enums\TemplateChannel;

it('has the channels a template can use', function (): void {
    expect(TemplateChannel::EMAIL->value)->toBe('email')
        ->and(TemplateChannel::SMS->value)->toBe('sms')
        ->and(array_map(fn (TemplateChannel $channel): string => $channel->value, TemplateChannel::cases()))
        ->toBe(['email', 'sms']);
});

it('resolves a template channel from its value', function (): void {
    expect(TemplateChannel::from('sms'))->toBe(TemplateChannel::SMS)
        ->and(TemplateChannel::tryFrom('whatsapp'))->toBeNull();
});
