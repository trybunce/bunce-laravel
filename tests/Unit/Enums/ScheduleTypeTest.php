<?php

declare(strict_types=1);

use Bunce\Laravel\Enums\ScheduleType;

it('has the schedule types of the API', function (): void {
    expect(ScheduleType::SEND_NOW->value)->toBe('send-now')
        ->and(ScheduleType::SEND_LATER->value)->toBe('send-later')
        ->and(array_map(fn (ScheduleType $type): string => $type->value, ScheduleType::cases()))
        ->toBe(['send-now', 'send-later']);
});

it('resolves a schedule type from its value', function (): void {
    expect(ScheduleType::from('send-later'))->toBe(ScheduleType::SEND_LATER)
        ->and(ScheduleType::tryFrom('later'))->toBeNull();
});
