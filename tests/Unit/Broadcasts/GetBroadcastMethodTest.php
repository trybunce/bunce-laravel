<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Enums\BroadcastChannel;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Broadcasts\GetBroadcast;
use Bunce\Laravel\Resources\Broadcasts\Broadcast;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('gets a broadcast through the facade root', function (): void {
    MockClient::global([
        GetBroadcast::class => MockResponse::make([
            'success' => true,
            'message' => 'Broadcast fetched successfully',
            'data' => [
                'id' => '9e73ddb2-1a6c-4165-8609-e225413f3226',
                'channel' => 'email',
                'subject' => 'Broadcast Test',
                'message' => 'This is a test broadcast message',
                'total_sent' => 7,
                'links' => [['url' => 'https://trybunce.com/pricing', 'clicks' => 12]],
                'meta' => [],
            ],
        ]),
    ]);

    // The facade has no @method lines yet (Task 12), so the root is narrowed for PHPStan.
    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    $broadcast = $bunce->getBroadcast('9e73ddb2-1a6c-4165-8609-e225413f3226');

    expect($broadcast)->toBeInstanceOf(Broadcast::class)
        ->and($broadcast->id)->toBe('9e73ddb2-1a6c-4165-8609-e225413f3226')
        ->and($broadcast->channel)->toBe(BroadcastChannel::EMAIL)
        ->and($broadcast->totalSent)->toBe(7)
        ->and($broadcast->links[0]->url)->toBe('https://trybunce.com/pricing');

    MockClient::getGlobal()?->assertSent(function (Request $request, Response $response): bool {
        return $response->getPsrRequest()->getUri()->getPath() === '/v1/broadcast/9e73ddb2-1a6c-4165-8609-e225413f3226';
    });
});
