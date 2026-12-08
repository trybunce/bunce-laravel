<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Enums\BroadcastChannel;
use Bunce\Laravel\Requests\Broadcasts\GetBroadcasts;
use Bunce\Laravel\Resources\Broadcasts\Broadcast;
use Bunce\Laravel\Resources\CursorPage;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('maps the GetBroadcasts response to a page of broadcasts', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([MockResponse::make([
        'success' => true,
        'message' => 'Broadcasts fetched successfully',
        'data' => [
            ['id' => 'b-1', 'channel' => 'sms', 'subject' => '', 'message' => 'One', 'total_sent' => 2],
            ['id' => 'b-2', 'channel' => 'push_notification', 'subject' => '', 'message' => 'Two', 'total_sent' => 0],
        ],
        'meta' => [
            'has_next_page' => true,
            'has_prev_page' => false,
            'next_page_cursor' => 'next-1',
            'prev_page_cursor' => null,
            'per_page' => 2,
        ],
    ])]));

    $request = new GetBroadcasts;
    $page = $request->createDtoFromResponse($connector->send($request));

    expect($page)->toBeInstanceOf(CursorPage::class)
        ->and($page->items)->toHaveCount(2)
        ->and($page->items[0])->toBeInstanceOf(Broadcast::class)
        ->and($page->items[0]->channel)->toBe(BroadcastChannel::SMS)
        ->and($page->items[0]->totalSent)->toBe(2)
        ->and($page->items[1]->channel)->toBe(BroadcastChannel::PUSH_NOTIFICATION)
        ->and($page->hasNextPage)->toBeTrue()
        ->and($page->nextCursor)->toBe('next-1')
        ->and($page->perPage)->toBe(2);
});
