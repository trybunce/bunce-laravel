<?php

declare(strict_types=1);

namespace Bunce\Laravel\Resources\Events;

use Bunce\Laravel\Enums\EventParameterType;

/**
 * A parameter of an event. A type the SDK does not know stays a string.
 */
class EventParameter
{
    public function __construct(
        public readonly string $name,
        public readonly EventParameterType|string $type,
        public readonly bool $required,
    ) {}

    /**
     * @param  array<string, mixed>  $data  array{name?: string, type?: string, required?: bool, ...}
     */
    public static function fromArray(array $data): self
    {
        $type = is_string($data['type'] ?? null) ? $data['type'] : '';

        return new self(
            is_string($data['name'] ?? null) ? $data['name'] : '',
            EventParameterType::tryFrom($type) ?? $type,
            ($data['required'] ?? null) === true,
        );
    }
}
