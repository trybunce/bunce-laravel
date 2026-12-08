<?php

declare(strict_types=1);

use Bunce\Laravel\Enums\PushProvider;

it('has the push providers of the API', function (): void {
    expect(PushProvider::FIREBASE->value)->toBe('firebase')
        ->and(array_map(fn (PushProvider $provider): string => $provider->value, PushProvider::cases()))
        ->toBe(['firebase']);
});

it('resolves a push provider from its value', function (): void {
    expect(PushProvider::from('firebase'))->toBe(PushProvider::FIREBASE)
        ->and(PushProvider::tryFrom('apns'))->toBeNull();
});
