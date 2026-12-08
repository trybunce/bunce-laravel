<?php

declare(strict_types=1);

namespace Bunce\Laravel\Resources\Segments;

use Bunce\Laravel\Enums\SegmentType;
use Bunce\Laravel\Exceptions\BunceException;

/**
 * A segment of customers.
 *
 * @phpstan-type SegmentArray array{id?: mixed, name?: mixed, description?: mixed, conditions?: mixed, type?: mixed, all_customers?: mixed, customers_count?: mixed, created_at?: mixed, updated_at?: mixed}
 */
class Segment
{
    /**
     * @param  SegmentType|string  $type  a type this SDK does not know stays a string
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly ?string $description,
        public readonly mixed $conditions,
        public readonly SegmentType|string $type,
        public readonly bool $allCustomers,
        public readonly ?int $customersCount,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    /**
     * Segment lists omit `customers_count` and `updated_at`, and `all_customers` arrives as 0 or 1.
     *
     * @param  SegmentArray  $data
     *
     * @throws BunceException when the data has no id or no name
     */
    public static function fromArray(array $data): self
    {
        $id = $data['id'] ?? null;
        $name = $data['name'] ?? null;
        $type = $data['type'] ?? null;
        $description = $data['description'] ?? null;
        $customersCount = $data['customers_count'] ?? null;
        $createdAt = $data['created_at'] ?? null;
        $updatedAt = $data['updated_at'] ?? null;

        if (! is_string($id)) {
            throw new BunceException('The Bunce API segment has no id.');
        }

        if (! is_string($name)) {
            throw new BunceException('The Bunce API segment has no name.');
        }

        return new self(
            $id,
            $name,
            is_string($description) ? $description : null,
            $data['conditions'] ?? null,
            is_string($type) ? (SegmentType::tryFrom($type) ?? $type) : '',
            filter_var($data['all_customers'] ?? false, FILTER_VALIDATE_BOOLEAN),
            is_int($customersCount) ? $customersCount : null,
            is_string($createdAt) ? $createdAt : null,
            is_string($updatedAt) ? $updatedAt : null,
        );
    }
}
