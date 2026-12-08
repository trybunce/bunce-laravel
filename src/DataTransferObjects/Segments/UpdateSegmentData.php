<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Segments;

class UpdateSegmentData
{
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $description = null,
    ) {}

    /**
     * The fields that are null are left out, so they stay unchanged.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'name' => $this->name,
            'description' => $this->description,
        ], fn (mixed $value): bool => $value !== null);
    }
}
