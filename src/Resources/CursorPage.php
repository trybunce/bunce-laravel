<?php

declare(strict_types=1);

namespace Bunce\Laravel\Resources;

use ArrayIterator;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Responses\BunceApiResponse;
use Countable;
use IteratorAggregate;

/**
 * One page of a cursor-paginated list.
 *
 * @template T
 *
 * @implements IteratorAggregate<int, T>
 */
class CursorPage implements Countable, IteratorAggregate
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

    public function count(): int
    {
        return count($this->items);
    }

    /**
     * @return ArrayIterator<int, T>
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->items);
    }

    /**
     * @template TItem
     *
     * @param  callable(array<string, mixed>): TItem  $map
     * @return self<TItem>
     */
    public static function fromResponse(BunceApiResponse $response, callable $map): self
    {
        // The message never repeats the body: it is not ours to log, and an HTML page can be large.
        if (! $response->isJsonObject()) {
            throw new BunceException(sprintf('The Bunce API response is not a JSON object (HTTP %d).', $response->status()));
        }

        $payload = $response->data();

        // GET /customers nests the list: {"data": {"data": [...], "meta": {...}}}.
        if (is_array($payload) && ! array_is_list($payload) && (array_key_exists('data', $payload) || array_key_exists('meta', $payload))) {
            $rows = self::rows($payload['data'] ?? [], $response);
            $meta = $payload['meta'] ?? null;
        } else {
            $rows = $response->dataList();
            $meta = $response->meta();
        }

        $items = [];

        foreach ($rows as $row) {
            $items[] = $map($row);
        }

        $meta = is_array($meta) ? $meta : [];

        return new self(
            $items,
            ($meta['has_next_page'] ?? null) === true,
            ($meta['has_prev_page'] ?? null) === true,
            is_string($meta['next_page_cursor'] ?? null) ? $meta['next_page_cursor'] : null,
            is_string($meta['prev_page_cursor'] ?? null) ? $meta['prev_page_cursor'] : null,
            is_int($meta['per_page'] ?? null) ? $meta['per_page'] : null,
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function rows(mixed $rows, BunceApiResponse $response): array
    {
        if (! is_array($rows) || ! array_is_list($rows)) {
            throw new BunceException(sprintf('The Bunce API response data is not a list of objects (HTTP %d).', $response->status()));
        }

        $objects = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                throw new BunceException(sprintf('The Bunce API response data is not a list of objects (HTTP %d).', $response->status()));
            }

            $keyed = [];

            foreach ($row as $key => $value) {
                $keyed[(string) $key] = $value;
            }

            $objects[] = $keyed;
        }

        return $objects;
    }
}
