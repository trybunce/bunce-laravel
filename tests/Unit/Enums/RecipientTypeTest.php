<?php

declare(strict_types=1);

use Bunce\Laravel\Enums\RecipientType;

it('has the recipient types of the API', function (): void {
    expect(RecipientType::CUSTOMER->value)->toBe('customer')
        ->and(RecipientType::SEGMENT->value)->toBe('segment')
        ->and(array_map(fn (RecipientType $type): string => $type->value, RecipientType::cases()))
        ->toBe(['customer', 'segment']);
});

it('resolves a recipient type from its value', function (): void {
    expect(RecipientType::from('segment'))->toBe(RecipientType::SEGMENT)
        ->and(RecipientType::tryFrom('group'))->toBeNull();
});
