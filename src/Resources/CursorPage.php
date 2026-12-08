<?php

declare(strict_types=1);

namespace Bunce\Laravel\Resources;

use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Responses\BunceApiResponse;

/**
 * One page of a cursor-paginated list.
 *
 * @template T
 */
class CursorPage
{
    /**
     * @param  list<T>  $items
     */
    public function __construct(
        public readonly array $items,
        public readonly bool $hasNextPage,
        public readonly bool $hasPrevPage,
        public readonly ?string $nextCursor,
        public readonly ?string $prevCursor,
        public readonly ?int $perPage,
    ) {}

    /**
     * @template TItem
     *
     * @param  callable(array<string, mixed>): TItem  $map
     * @return self<TItem>
     */
    public static function fromResponse(BunceApiResponse $response, callable $map): self
    {
        $items = [];

        foreach ($response->dataList() as $row) {
            $items[] = $map($row);
        }

        $meta = $response->json('meta');

        if (! is_array($meta)) {
            throw new BunceException('The Bunce API response has no pagination meta.');
        }

        return new self(
            $items,
            ($meta['has_next_page'] ?? null) === true,
            ($meta['has_prev_page'] ?? null) === true,
            is_string($meta['next_page_cursor'] ?? null) ? $meta['next_page_cursor'] : null,
            is_string($meta['prev_page_cursor'] ?? null) ? $meta['prev_page_cursor'] : null,
            is_int($meta['per_page'] ?? null) ? $meta['per_page'] : null,
        );
    }
}
