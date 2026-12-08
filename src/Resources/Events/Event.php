<?php

declare(strict_types=1);

namespace Bunce\Laravel\Resources\Events;

use Bunce\Laravel\Exceptions\BunceException;

class Event
{
    /**
     * @param  list<EventParameter>  $parameters
     */
    public function __construct(
        public readonly string $id,
        public readonly ?string $companyId,
        public readonly string $name,
        public readonly string $description,
        public readonly array $parameters,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    /**
     * @param  array<string, mixed>  $data  array{id?: string, company_id?: string, name?: string, description?: string, parameters?: list<array<string, mixed>>, created_at?: ?string, updated_at?: ?string, ...}
     *
     * @throws BunceException when the data has no id
     */
    public static function fromArray(array $data): self
    {
        $id = $data['id'] ?? null;

        if (! is_string($id)) {
            throw new BunceException('The Bunce API event has no id.');
        }

        $parameters = [];

        foreach (is_array($data['parameters'] ?? null) ? $data['parameters'] : [] as $parameter) {
            if (! is_array($parameter)) {
                continue;
            }

            $keyed = [];

            foreach ($parameter as $key => $value) {
                $keyed[(string) $key] = $value;
            }

            $parameters[] = EventParameter::fromArray($keyed);
        }

        return new self(
            $id,
            is_string($data['company_id'] ?? null) ? $data['company_id'] : null,
            is_string($data['name'] ?? null) ? $data['name'] : '',
            is_string($data['description'] ?? null) ? $data['description'] : '',
            $parameters,
            is_string($data['created_at'] ?? null) ? $data['created_at'] : null,
            is_string($data['updated_at'] ?? null) ? $data['updated_at'] : null,
        );
    }
}
