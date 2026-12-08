<?php

declare(strict_types=1);

use Bunce\Laravel\Enums\TemplateChannel;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Resources\Messaging\Template;

it('builds a template from the API shape', function (): void {
    $template = Template::fromArray([
        'id' => '01jkbxtnaf8z5e1k39444m3m6a',
        'subject' => 'Mobile Verification Code',
        'message' => 'Your verification code is {{code}}',
        'channel' => 'sms',
        'created_at' => '2025-02-05T20:46:34.000000Z',
        'updated_at' => '2025-02-05T20:47:00.000000Z',
    ]);

    expect($template->id)->toBe('01jkbxtnaf8z5e1k39444m3m6a')
        ->and($template->subject)->toBe('Mobile Verification Code')
        ->and($template->message)->toBe('Your verification code is {{code}}')
        ->and($template->channel)->toBe(TemplateChannel::SMS)
        ->and($template->createdAt)->toBe('2025-02-05T20:46:34.000000Z')
        ->and($template->updatedAt)->toBe('2025-02-05T20:47:00.000000Z');
});

it('keeps a channel this package does not know as a string', function (): void {
    expect(Template::fromArray(['id' => 't1', 'channel' => 'whatsapp'])->channel)->toBe('whatsapp');
});

it('reads missing optional keys as null', function (): void {
    $template = Template::fromArray(['id' => 't1']);

    expect($template->id)->toBe('t1')
        ->and($template->subject)->toBeNull()
        ->and($template->message)->toBeNull()
        ->and($template->channel)->toBeNull()
        ->and($template->createdAt)->toBeNull()
        ->and($template->updatedAt)->toBeNull();
});

it('reads values of the wrong type as null', function (): void {
    $template = Template::fromArray(['id' => 't1', 'subject' => ['x'], 'channel' => 4]);

    expect($template->subject)->toBeNull()
        ->and($template->channel)->toBeNull();
});

it('rejects a template without an id', function (mixed $id): void {
    Template::fromArray(['id' => $id, 'subject' => 'Welcome']);
})->with(['a missing id' => [null], 'an id that is not a string' => [7]])->throws(BunceException::class, 'The Bunce API template has no id.');
