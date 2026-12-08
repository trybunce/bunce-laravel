<?php

declare(strict_types=1);

use Bunce\Laravel\Enums\BroadcastChannel;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Resources\Broadcasts\Broadcast;
use Bunce\Laravel\Resources\Broadcasts\BroadcastLink;

it('maps a broadcast from a list row', function (): void {
    $broadcast = Broadcast::fromArray([
        'id' => '9e73ddb2-1a6c-4165-8609-e225413f3226',
        'channel' => 'email',
        'subject' => 'Broadcast Test',
        'title' => '',
        'message' => 'This is a test broadcast message',
        'message_type' => 'broadcast',
        'created_at' => '2025-03-17 09:46:18',
        'total_sent' => 4,
        'total_delivered' => 3,
        'total_failed' => 1,
        'total_complained' => null,
        'total_bounced' => 2,
    ]);

    expect($broadcast->id)->toBe('9e73ddb2-1a6c-4165-8609-e225413f3226')
        ->and($broadcast->channel)->toBe(BroadcastChannel::EMAIL)
        ->and($broadcast->subject)->toBe('Broadcast Test')
        ->and($broadcast->title)->toBe('')
        ->and($broadcast->message)->toBe('This is a test broadcast message')
        ->and($broadcast->messageType)->toBe('broadcast')
        ->and($broadcast->createdAt)->toBe('2025-03-17 09:46:18')
        ->and($broadcast->totalSent)->toBe(4)
        ->and($broadcast->totalDelivered)->toBe(3)
        ->and($broadcast->totalFailed)->toBe(1)
        ->and($broadcast->totalComplained)->toBeNull()
        ->and($broadcast->totalBounced)->toBe(2)
        ->and($broadcast->links)->toBe([])
        ->and($broadcast->trackLinks)->toBeNull()
        ->and($broadcast->includeUnsubscribeLink)->toBeNull();
});

it('maps the links and the sms settings of a broadcast', function (): void {
    $broadcast = Broadcast::fromArray([
        'id' => 'a2b66aff-2950-4d16-b11a-c7e173d544bf',
        'channel' => 'sms',
        'links' => [
            ['url' => 'https://trybunce.com/pricing', 'clicks' => 142],
            ['url' => 'https://trybunce.com/features', 'clicks' => 87],
        ],
        'meta' => ['track_links' => true, 'include_unsubscribe_link' => false],
    ]);

    expect($broadcast->channel)->toBe(BroadcastChannel::SMS)
        ->and($broadcast->links)->toHaveCount(2)
        ->and($broadcast->links[0])->toBeInstanceOf(BroadcastLink::class)
        ->and($broadcast->links[0]->url)->toBe('https://trybunce.com/pricing')
        ->and($broadcast->links[0]->clicks)->toBe(142)
        ->and($broadcast->links[1]->clicks)->toBe(87)
        ->and($broadcast->trackLinks)->toBeTrue()
        ->and($broadcast->includeUnsubscribeLink)->toBeFalse();
});

it('reads an empty meta object as no sms settings', function (): void {
    $broadcast = Broadcast::fromArray(['id' => 'b-1', 'channel' => 'email', 'links' => [], 'meta' => []]);

    expect($broadcast->trackLinks)->toBeNull()
        ->and($broadcast->includeUnsubscribeLink)->toBeNull();
});

it('keeps a channel this SDK does not know as a string', function (): void {
    expect(Broadcast::fromArray(['id' => 'b-1', 'channel' => 'telegram'])->channel)->toBe('telegram');
});

it('defaults the totals to zero when they are missing', function (): void {
    $broadcast = Broadcast::fromArray(['id' => 'b-1']);

    expect($broadcast->channel)->toBe('')
        ->and($broadcast->subject)->toBeNull()
        ->and($broadcast->totalSent)->toBe(0)
        ->and($broadcast->totalDelivered)->toBe(0)
        ->and($broadcast->totalFailed)->toBe(0)
        ->and($broadcast->totalBounced)->toBe(0);
});

it('rejects a broadcast without an id', function (): void {
    Broadcast::fromArray(['channel' => 'email']);
})->throws(BunceException::class, 'The Bunce API broadcast has no id.');
