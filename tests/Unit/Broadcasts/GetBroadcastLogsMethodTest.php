<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Broadcasts\GetBroadcastLogsData;
use Bunce\Laravel\Enums\BroadcastLogStatus;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Broadcasts\GetBroadcastLogs;
use Bunce\Laravel\Resources\Broadcasts\BroadcastLog;
use Bunce\Laravel\Resources\CursorPage;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('lists broadcast logs through the facade root', function (): void {
    MockClient::global([
        GetBroadcastLogs::class => MockResponse::make([
            'success' => true,
            'message' => 'Timeline logs fetched successfully',
            'data' => [
                ['id' => 'log-1', 'status' => 'delivered', 'action_at' => '2026-10-05T09:31:05+00:00', 'response' => null, 'broadcast' => null, 'customer' => null],
            ],
            'meta' => ['has_next_page' => false, 'has_prev_page' => true, 'next_page_cursor' => null, 'prev_page_cursor' => 'prev-1', 'per_page' => 20],
        ]),
    ]);

    // The facade has no @method lines yet (Task 12), so the root is narrowed for PHPStan.
    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    $page = $bunce->getBroadcastLogs(new GetBroadcastLogsData(statuses: [BroadcastLogStatus::DELIVERED]));

    expect($page)->toBeInstanceOf(CursorPage::class)
        ->and($page->items)->toHaveCount(1)
        ->and($page->items[0])->toBeInstanceOf(BroadcastLog::class)
        ->and($page->items[0]->status)->toBe(BroadcastLogStatus::DELIVERED)
        ->and($page->hasNextPage)->toBeFalse()
        ->and($page->hasPrevPage)->toBeTrue()
        ->and($page->prevCursor)->toBe('prev-1');

    MockClient::getGlobal()?->assertSent(function (Request $request, Response $response): bool {
        return $response->getPsrRequest()->getUri()->getPath() === '/v1/broadcast/logs';
    });
});
