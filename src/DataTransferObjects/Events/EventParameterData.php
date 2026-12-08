<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Events;

use Bunce\Laravel\Enums\EventParameterType;

class EventParameterData
{
    public function __construct(
        public readonly string $name,
        public readonly EventParameterType|string $type,
        public readonly bool $required,
    ) {}

    /**
     * @return array{name: string, type: string, required: bool}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'type' => $this->type instanceof EventParameterType ? $this->type->value : $this->type,
            'required' => $this->required,
        ];
    }
}
