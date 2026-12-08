<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Events;

class CreateEventData
{
    /**
     * @param  list<EventParameterData>  $parameters
     */
    public function __construct(
        public readonly string $name,
        public readonly string $description,
        public readonly array $parameters,
    ) {}

    /**
     * @return array{name: string, description: string, parameters: list<array{name: string, type: string, required: bool}>}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'parameters' => array_map(
                fn (EventParameterData $parameter): array => $parameter->toArray(),
                $this->parameters,
            ),
        ];
    }
}
