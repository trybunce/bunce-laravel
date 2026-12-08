<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Enums\BroadcastChannel;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Requests\Broadcasts\GetBroadcast;
use Bunce\Laravel\Resources\Broadcasts\Broadcast;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('maps the GetBroadcast response to a Broadcast', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([MockResponse::make([
        'success' => true,
        'message' => 'Broadcast fetched successfully',
        'data' => [
            'id' => 'a2b66aff-2950-4d16-b11a-c7e173d544bf',
            'channel' => 'sms',
            'subject' => 'Another New Message',
            'title' => '',
            'message' => 'Hello M',
            'message_type' => 'broadcast',
            'created_at' => '2026-09-10 12:33:48',
            'total_sent' => 0,
            'total_delivered' => 0,
            'total_failed' => 0,
            'total_complained' => null,
            'total_bounced' => 0,
            'links' => [['url' => 'https://trybunce.com/pricing', 'clicks' => 142]],
            'meta' => ['track_links' => true, 'include_unsubscribe_link' => false],
        ],
    ])]));

    $request = new GetBroadcast('a2b66aff-2950-4d16-b11a-c7e173d544bf');
    $broadcast = $request->createDtoFromResponse($connector->send($request));

    expect($broadcast)->toBeInstanceOf(Broadcast::class)
        ->and($broadcast->id)->toBe('a2b66aff-2950-4d16-b11a-c7e173d544bf')
        ->and($broadcast->channel)->toBe(BroadcastChannel::SMS)
        ->and($broadcast->createdAt)->toBe('2026-09-10 12:33:48')
        ->and($broadcast->links)->toHaveCount(1)
        ->and($broadcast->links[0]->clicks)->toBe(142)
        ->and($broadcast->trackLinks)->toBeTrue()
        ->and($broadcast->includeUnsubscribeLink)->toBeFalse();
});

it('rejects a GetBroadcast response whose data is a list', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([MockResponse::make(['success' => true, 'data' => [['id' => 'b-1']]])]));

    $request = new GetBroadcast('b-1');
    $request->createDtoFromResponse($connector->send($request));
})->throws(BunceException::class);
