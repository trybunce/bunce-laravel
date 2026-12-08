<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastEmailData;
use Bunce\Laravel\Enums\ScheduleType;

function emailBroadcast(): BroadcastData
{
    return new BroadcastData('News', 'Hello', ScheduleType::SEND_NOW, allCustomers: true);
}

it('converts the shared fields alone', function (): void {
    expect((new BroadcastEmailData(emailBroadcast()))->toArray())->toBe([
        'subject' => 'News',
        'message' => 'Hello',
        'all_customers' => true,
        'schedule_type' => 'send-now',
    ]);
});

it('adds the email fields after the shared fields', function (): void {
    $data = new BroadcastEmailData(
        broadcast: emailBroadcast(),
        senderEmail: 'news@example.com',
        senderName: 'Bunce News',
        email: 'ada@example.com',
        cc: ['cc@example.com'],
        bcc: ['bcc@example.com'],
        replyTo: ['reply@example.com'],
        templateId: 'tpl-1',
        emailTemplateId: 'etpl-1',
        variables: ['name' => 'Ada'],
        messageType: 'notification',
    );

    expect($data->toArray())->toBe([
        'subject' => 'News',
        'message' => 'Hello',
        'all_customers' => true,
        'schedule_type' => 'send-now',
        'sender_email' => 'news@example.com',
        'sender_name' => 'Bunce News',
        'email' => 'ada@example.com',
        'cc' => ['cc@example.com'],
        'bcc' => ['bcc@example.com'],
        'reply_to' => ['reply@example.com'],
        'template_id' => 'tpl-1',
        'email_template_id' => 'etpl-1',
        'variables' => ['name' => 'Ada'],
        'message_type' => 'notification',
    ]);
});

it('sends empty variables as an empty object', function (): void {
    $fields = (new BroadcastEmailData(emailBroadcast(), variables: []))->toArray();

    expect(json_encode($fields['variables'] ?? null))->toBe('{}');
});
