<?php

declare(strict_types=1);

use Bunce\Laravel\Enums\BroadcastChannel;
use Bunce\Laravel\Enums\BroadcastLogStatus;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Resources\Broadcasts\BroadcastLog;
use Bunce\Laravel\Resources\Broadcasts\BroadcastLogBroadcast;
use Bunce\Laravel\Resources\Broadcasts\BroadcastLogCustomer;

it('maps a broadcast log with its broadcast and customer', function (): void {
    $log = BroadcastLog::fromArray([
        'id' => '01J2XK9F3T8QW2E6R1Y5M7C4P0',
        'status' => 'sent',
        'action_at' => '2026-10-05T09:31:05+00:00',
        'response' => 'Message queued',
        'broadcast' => [
            'id' => '3f1b2a7e-8c9d-4e2a-9b1f-0a7c5d6e8f90',
            'channel' => 'email',
            'subject' => 'Your October newsletter',
            'message_type' => 'broadcast',
            'created_at' => '2026-10-05T09:30:00+00:00',
        ],
        'customer' => [
            'customer_id' => 'CUS-EXTERNAL-ID',
            'email' => 'ada@example.com',
            'phone_no' => '+2348012345678',
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
        ],
    ]);

    $broadcast = $log->broadcast;
    $customer = $log->customer;
    assert($broadcast !== null && $customer !== null);

    expect($log->id)->toBe('01J2XK9F3T8QW2E6R1Y5M7C4P0')
        ->and($log->status)->toBe(BroadcastLogStatus::SENT)
        ->and($log->actionAt)->toBe('2026-10-05T09:31:05+00:00')
        ->and($log->response)->toBe('Message queued')
        ->and($log->broadcast)->toBeInstanceOf(BroadcastLogBroadcast::class)
        ->and($broadcast->id)->toBe('3f1b2a7e-8c9d-4e2a-9b1f-0a7c5d6e8f90')
        ->and($broadcast->channel)->toBe(BroadcastChannel::EMAIL)
        ->and($broadcast->subject)->toBe('Your October newsletter')
        ->and($broadcast->messageType)->toBe('broadcast')
        ->and($broadcast->createdAt)->toBe('2026-10-05T09:30:00+00:00')
        ->and($log->customer)->toBeInstanceOf(BroadcastLogCustomer::class)
        ->and($customer->customerId)->toBe('CUS-EXTERNAL-ID')
        ->and($customer->email)->toBe('ada@example.com')
        ->and($customer->phoneNo)->toBe('+2348012345678')
        ->and($customer->firstName)->toBe('Ada')
        ->and($customer->lastName)->toBe('Lovelace');
});

it('keeps a null broadcast and a null customer', function (): void {
    $log = BroadcastLog::fromArray([
        'id' => 'log-1',
        'status' => 'clicked',
        'action_at' => '2026-10-05T09:31:05+00:00',
        'response' => 'https://trybunce.com/pricing',
        'broadcast' => null,
        'customer' => null,
    ]);

    expect($log->status)->toBe(BroadcastLogStatus::CLICKED)
        ->and($log->response)->toBe('https://trybunce.com/pricing')
        ->and($log->broadcast)->toBeNull()
        ->and($log->customer)->toBeNull();
});

it('reads null fields of the broadcast and the customer as null', function (): void {
    $log = BroadcastLog::fromArray([
        'id' => 'log-1',
        'status' => 'sent',
        'broadcast' => ['id' => 'b-1', 'channel' => 'sms', 'subject' => null, 'message_type' => 'transactional'],
        'customer' => ['customer_id' => 'c-1', 'email' => null, 'phone_no' => null, 'first_name' => null, 'last_name' => null],
    ]);

    $broadcast = $log->broadcast;
    $customer = $log->customer;
    assert($broadcast !== null && $customer !== null);

    expect($log->actionAt)->toBeNull()
        ->and($log->response)->toBeNull()
        ->and($broadcast->subject)->toBeNull()
        ->and($broadcast->createdAt)->toBeNull()
        ->and($customer->email)->toBeNull()
        ->and($customer->phoneNo)->toBeNull();
});

it('keeps a status and a channel this SDK does not know as strings', function (): void {
    $log = BroadcastLog::fromArray([
        'id' => 'log-1',
        'status' => 'queued',
        'broadcast' => ['id' => 'b-1', 'channel' => 'telegram'],
    ]);

    expect($log->status)->toBe('queued')
        ->and($log->broadcast?->channel)->toBe('telegram');
});

it('rejects a log without an id', function (): void {
    BroadcastLog::fromArray(['status' => 'sent']);
})->throws(BunceException::class, 'The Bunce API broadcast log has no id.');
