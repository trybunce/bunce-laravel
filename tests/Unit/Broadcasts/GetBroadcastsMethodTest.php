<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Enums\BroadcastChannel;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Broadcasts\GetBroadcasts;
use Bunce\Laravel\Resources\Broadcasts\Broadcast;
use Bunce\Laravel\Resources\CursorPage;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('lists broadcasts through the facade root', function (): void {
    MockClient::global([
        GetBroadcasts::class => MockResponse::make([
            'success' => true,
            'message' => 'Broadcasts fetched successfully',
            'data' => [
                ['id' => 'b-1', 'channel' => 'email', 'subject' => 'Broadcast Test', 'message' => 'Hello', 'total_sent' => 5],
            ],
            'meta' => ['has_next_page' => true, 'has_prev_page' => false, 'next_page_cursor' => 'next-1', 'prev_page_cursor' => null, 'per_page' => 10],
        ]),
    ]);

    // The facade has no @method lines yet (Task 12), so the root is narrowed for PHPStan.
    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    $page = $bunce->getBroadcasts(perPage: 10, cursor: 'cur-1');

    expect($page)->toBeInstanceOf(CursorPage::class)
        ->and($page->items)->toHaveCount(1)
        ->and($page->items[0])->toBeInstanceOf(Broadcast::class)
        ->and($page->items[0]->id)->toBe('b-1')
        ->and($page->items[0]->channel)->toBe(BroadcastChannel::EMAIL)
        ->and($page->items[0]->totalSent)->toBe(5)
        ->and($page->hasNextPage)->toBeTrue()
        ->and($page->nextCursor)->toBe('next-1')
        ->and($page->perPage)->toBe(10);

    MockClient::getGlobal()?->assertSent(function (Request $request, Response $response): bool {
        return $response->getPsrRequest()->getUri()->getQuery() === 'per_page=10&cursor=cur-1';
    });
});
