<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Enums\BroadcastLogStatus;
use Bunce\Laravel\Requests\Broadcasts\GetBroadcastLogs;
use Bunce\Laravel\Resources\Broadcasts\BroadcastLog;
use Bunce\Laravel\Resources\CursorPage;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('maps the GetBroadcastLogs response to a page of logs', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([MockResponse::make([
        'success' => true,
        'message' => 'Timeline logs fetched successfully',
        'data' => [
            ['id' => 'log-2', 'status' => 'opened', 'action_at' => '2026-10-05T10:00:00+00:00', 'response' => null, 'broadcast' => null, 'customer' => null],
            ['id' => 'log-1', 'status' => 'sent', 'action_at' => '2026-10-05T09:31:05+00:00', 'response' => 'Message queued', 'broadcast' => null, 'customer' => null],
        ],
        'meta' => [
            'has_next_page' => true,
            'has_prev_page' => false,
            'next_page_cursor' => 'next-1',
            'prev_page_cursor' => null,
            'per_page' => 2,
        ],
    ])]));

    $request = new GetBroadcastLogs;
    $page = $request->createDtoFromResponse($connector->send($request));

    expect($page)->toBeInstanceOf(CursorPage::class)
        ->and($page->items)->toHaveCount(2)
        ->and($page->items[0])->toBeInstanceOf(BroadcastLog::class)
        ->and($page->items[0]->status)->toBe(BroadcastLogStatus::OPENED)
        ->and($page->items[1]->id)->toBe('log-1')
        ->and($page->hasNextPage)->toBeTrue()
        ->and($page->nextCursor)->toBe('next-1')
        ->and($page->perPage)->toBe(2);
});
