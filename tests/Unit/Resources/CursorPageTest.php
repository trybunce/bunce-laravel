<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Resources\CursorPage;
use Bunce\Laravel\Responses\BunceApiResponse;
use Bunce\Laravel\Tests\Support\PingRequest;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

/**
 * @param  array<mixed>|string  $body
 */
function cursorPageResponse(array|string $body): BunceApiResponse
{
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([MockResponse::make($body)]));

    $response = $connector->send(new PingRequest);

    assert($response instanceof BunceApiResponse);

    return $response;
}

it('builds a page from top-level meta', function (): void {
    $response = cursorPageResponse([
        'success' => true,
        'message' => 'Events fetched.',
        'data' => [['id' => 'e1', 'name' => 'signup'], ['id' => 'e2', 'name' => 'login']],
        'meta' => [
            'has_next_page' => true,
            'has_prev_page' => false,
            'next_page_cursor' => 'cursor-next',
            'prev_page_cursor' => null,
            'per_page' => 2,
        ],
    ]);

    $page = CursorPage::fromResponse($response, fn (array $row): mixed => $row['id']);

    expect($page)->toBeInstanceOf(CursorPage::class)
        ->and($page->items)->toBe(['e1', 'e2'])
        ->and($page->hasNextPage)->toBeTrue()
        ->and($page->hasPrevPage)->toBeFalse()
        ->and($page->nextCursor)->toBe('cursor-next')
        ->and($page->prevCursor)->toBeNull()
        ->and($page->perPage)->toBe(2);
});

it('reads the nested customers list shape', function (): void {
    $response = cursorPageResponse([
        'success' => true,
        'message' => 'Customers fetched.',
        'data' => [
            'data' => [['id' => 'c1'], ['id' => 'c2'], ['id' => 'c3']],
            'meta' => [
                'has_next_page' => false,
                'has_prev_page' => true,
                'next_page_cursor' => null,
                'prev_page_cursor' => 'cursor-prev',
                'per_page' => 3,
            ],
        ],
    ]);

    $page = CursorPage::fromResponse($response, fn (array $row): mixed => $row['id']);

    expect($page->items)->toBe(['c1', 'c2', 'c3'])
        ->and($page->hasNextPage)->toBeFalse()
        ->and($page->hasPrevPage)->toBeTrue()
        ->and($page->nextCursor)->toBeNull()
        ->and($page->prevCursor)->toBe('cursor-prev')
        ->and($page->perPage)->toBe(3);
});

it('passes every nested row to the mapper as an array', function (): void {
    $response = cursorPageResponse([
        'success' => true,
        'data' => ['data' => [['id' => 'c1', 'email' => 'a@b.test']], 'meta' => ['per_page' => 1]],
    ]);

    $rows = [];
    CursorPage::fromResponse($response, function (array $row) use (&$rows): string {
        $rows[] = $row;

        return 'mapped';
    });

    expect($rows)->toBe([['id' => 'c1', 'email' => 'a@b.test']]);
});

it('defaults the meta when the response has none', function (array $body): void {
    $page = CursorPage::fromResponse(cursorPageResponse($body), fn (array $row): mixed => $row['id']);

    expect($page->items)->toBe(['a'])
        ->and($page->hasNextPage)->toBeFalse()
        ->and($page->hasPrevPage)->toBeFalse()
        ->and($page->nextCursor)->toBeNull()
        ->and($page->prevCursor)->toBeNull()
        ->and($page->perPage)->toBeNull();
})->with([
    'top level without meta' => [['success' => true, 'data' => [['id' => 'a']]]],
    'top level with null meta' => [['success' => true, 'data' => [['id' => 'a']], 'meta' => null]],
    'top level with a meta that is not an object' => [['success' => true, 'data' => [['id' => 'a']], 'meta' => 'x']],
    'nested without meta' => [['success' => true, 'data' => ['data' => [['id' => 'a']]]]],
    'top level meta with values of the wrong type' => [[
        'success' => true,
        'data' => [['id' => 'a']],
        'meta' => [
            'has_next_page' => 'yes',
            'has_prev_page' => 1,
            'next_page_cursor' => 5,
            'prev_page_cursor' => ['x'],
            'per_page' => '10',
        ],
    ]],
]);

it('returns an empty page when the response has no data', function (array $body): void {
    $page = CursorPage::fromResponse(cursorPageResponse($body), fn (array $row): mixed => $row);

    expect($page->items)->toBe([])
        ->and($page->hasNextPage)->toBeFalse()
        ->and($page->perPage)->toBeNull();
})->with([
    'missing data' => [['success' => true]],
    'null data' => [['success' => true, 'data' => null]],
    'nested without a list' => [['success' => true, 'data' => ['meta' => null]]],
]);

it('counts and iterates the items of a page', function (): void {
    $page = new CursorPage(['a', 'b', 'c'], true, false, 'next', null, 3);

    $seen = [];
    foreach ($page as $index => $item) {
        $seen[$index] = $item;
    }

    expect($page)->toBeInstanceOf(Countable::class)
        ->and($page)->toBeInstanceOf(IteratorAggregate::class)
        ->and(count($page))->toBe(3)
        ->and($seen)->toBe(['a', 'b', 'c'])
        ->and(iterator_to_array($page))->toBe(['a', 'b', 'c']);
});

it('counts an empty page as zero', function (): void {
    expect(count(new CursorPage([], false, false, null, null, null)))->toBe(0);
});

it('rejects a body that is not a json object', function (string $body): void {
    $exception = null;

    try {
        CursorPage::fromResponse(cursorPageResponse($body), fn (array $row): mixed => $row);
    } catch (BunceException $caught) {
        $exception = $caught;
    }

    expect($exception)->toBeInstanceOf(BunceException::class)
        ->and($exception?->getMessage())->toBe('The Bunce API response is not a JSON object (HTTP 200).');
})->with([
    'html' => ['<html><body>Scheduled maintenance</body></html>'],
    'a json string' => ['"ok"'],
    'a json list' => ['[{"id": "a"}]'],
    'empty' => [''],
]);
