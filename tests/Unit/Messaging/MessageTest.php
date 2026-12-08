<?php

declare(strict_types=1);

use Bunce\Laravel\Enums\MessageChannel;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Resources\Messaging\Message;

it('builds a message from the API shape', function (): void {
    $message = Message::fromArray([
        'id' => '9c030d4e-b773-4492-8321-aa247abfdc0b',
        'channel' => 'email',
        'subject' => 'Reset Password OTP',
        'title' => '',
        'message' => 'Your OTP is 2359',
        'message_type' => 'otp',
        'created_at' => '2024-05-10 19:27:00',
        'total_sent' => 4,
        'total_delivered' => 3,
        'total_failed' => 1,
        'total_complained' => 2,
        'total_bounced' => 5,
    ]);

    expect($message->id)->toBe('9c030d4e-b773-4492-8321-aa247abfdc0b')
        ->and($message->channel)->toBe(MessageChannel::EMAIL)
        ->and($message->subject)->toBe('Reset Password OTP')
        ->and($message->title)->toBe('')
        ->and($message->message)->toBe('Your OTP is 2359')
        ->and($message->messageType)->toBe('otp')
        ->and($message->createdAt)->toBe('2024-05-10 19:27:00')
        ->and($message->totalSent)->toBe(4)
        ->and($message->totalDelivered)->toBe(3)
        ->and($message->totalFailed)->toBe(1)
        ->and($message->totalComplained)->toBe(2)
        ->and($message->totalBounced)->toBe(5);
});

it('maps every channel of the API', function (): void {
    expect(Message::fromArray(['id' => 'm1', 'channel' => 'sms'])->channel)->toBe(MessageChannel::SMS)
        ->and(Message::fromArray(['id' => 'm1', 'channel' => 'push-notification'])->channel)->toBe(MessageChannel::PUSH_NOTIFICATION)
        ->and(Message::fromArray(['id' => 'm1', 'channel' => 'whatsapp'])->channel)->toBe(MessageChannel::WHATSAPP);
});

it('keeps a channel this package does not know as a string', function (): void {
    expect(Message::fromArray(['id' => 'm1', 'channel' => 'telegram'])->channel)->toBe('telegram');
});

it('reads missing optional keys as null and missing counts as zero', function (): void {
    $message = Message::fromArray(['id' => 'm1']);

    expect($message->channel)->toBeNull()
        ->and($message->subject)->toBeNull()
        ->and($message->title)->toBeNull()
        ->and($message->message)->toBeNull()
        ->and($message->messageType)->toBeNull()
        ->and($message->createdAt)->toBeNull()
        ->and($message->totalSent)->toBe(0)
        ->and($message->totalDelivered)->toBe(0)
        ->and($message->totalFailed)->toBe(0)
        ->and($message->totalComplained)->toBe(0)
        ->and($message->totalBounced)->toBe(0);
});

it('reads a null message type as null and a numeric string count as an integer', function (): void {
    $message = Message::fromArray(['id' => 'm1', 'message_type' => null, 'total_sent' => '7', 'total_failed' => 'many']);

    expect($message->messageType)->toBeNull()
        ->and($message->totalSent)->toBe(7)
        ->and($message->totalFailed)->toBe(0);
});

it('rejects a message without an id', function (mixed $id): void {
    Message::fromArray(['id' => $id, 'channel' => 'email']);
})->with(['a missing id' => [null], 'an id that is not a string' => [7]])->throws(BunceException::class, 'The Bunce API message has no id.');
