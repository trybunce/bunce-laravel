<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Segments;

class CreateSegmentData
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $description = null,
        public readonly ?bool $addAllCustomers = null,
    ) {}

    /**
     * The fields that are null are left out.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'name' => $this->name,
            'description' => $this->description,
            'add_all_customers' => $this->addAllCustomers,
        ], fn (mixed $value): bool => $value !== null);
    }
}
