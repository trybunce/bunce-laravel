<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Messaging\CreateTemplateData;
use Bunce\Laravel\Enums\TemplateChannel;

it('converts every field to the API shape', function (): void {
    $template = new CreateTemplateData(
        subject: 'Mobile Verification Code',
        message: 'Your verification code is {{code}}',
        channel: TemplateChannel::SMS,
    );

    expect($template->toArray())->toBe([
        'subject' => 'Mobile Verification Code',
        'message' => 'Your verification code is {{code}}',
        'channel' => 'sms',
    ]);
});

it('accepts a channel as a plain string', function (): void {
    $template = new CreateTemplateData(subject: 'Welcome', message: 'Hello {{name}}', channel: 'email');

    expect($template->toArray()['channel'])->toBe('email');
});
