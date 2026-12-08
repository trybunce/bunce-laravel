<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Resources\CursorPage;
use Bunce\Laravel\Responses\BunceApiResponse;
use Bunce\Laravel\Tests\Support\PingRequest;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

/**
 * @param  array<string, mixed>|string  $body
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
