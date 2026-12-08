<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Customers;

/**
 * The query of a customer list. The customer IDs and emails are lists; the API takes them comma separated.
 */
class GetCustomersData
{
    /**
     * @param  list<string>|null  $customerIds
     * @param  list<string>|null  $emails
     */
    public function __construct(
        public readonly ?int $perPage = null,
        public readonly ?string $cursor = null,
        public readonly ?array $customerIds = null,
        public readonly ?array $emails = null,
    ) {}

    /**
     * The fields that are null, and the empty lists, are left out.
     *
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return array_filter([
            'per_page' => $this->perPage,
            'cursor' => $this->cursor,
            'customer_ids' => $this->customerIds ? implode(',', $this->customerIds) : null,
            'emails' => $this->emails ? implode(',', $this->emails) : null,
        ], fn (int|string|null $value): bool => $value !== null);
    }
}
