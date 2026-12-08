<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\DataTransferObjects\Messaging\SendEmailData;

it('converts every field to the API shape', function (): void {
    $email = new SendEmailData(
        senderEmail: 'hello@example.test',
        senderName: 'Example',
        email: 'ada@example.test',
        messageType: 'otp',
        subject: 'Reset Password OTP',
        text: 'Your OTP is {{otp}}',
        html: '<p>Your OTP is {{otp}}</p>',
        templateId: 'tpl_1',
        emailTemplateId: 'etpl_1',
        customerId: 'cus_1',
        variables: ['otp' => '0000'],
        customer: new CustomerData(email: 'ada@example.test', firstName: 'Ada'),
    );

    expect($email->toArray())->toBe([
        'sender_email' => 'hello@example.test',
        'sender_name' => 'Example',
        'email' => 'ada@example.test',
        'message_type' => 'otp',
        'subject' => 'Reset Password OTP',
        'text' => 'Your OTP is {{otp}}',
        'html' => '<p>Your OTP is {{otp}}</p>',
        'customer_id' => 'cus_1',
        'template_id' => 'tpl_1',
        'email_template_id' => 'etpl_1',
        'variables' => ['otp' => '0000'],
        'customer' => ['email' => 'ada@example.test', 'first_name' => 'Ada'],
    ]);
});

it('drops the optional fields that are null', function (): void {
    $email = new SendEmailData(
        senderEmail: 'hello@example.test',
        senderName: 'Example',
        email: 'ada@example.test',
        messageType: 'otp',
        subject: 'Reset Password OTP',
        text: 'Your OTP is 0000',
    );

    expect(array_keys($email->toArray()))->toBe([
        'sender_email', 'sender_name', 'email', 'message_type', 'subject', 'text', 'variables',
    ]);
});

it('sends empty variables as an empty JSON object', function (): void {
    $email = new SendEmailData('hello@example.test', 'Example', 'ada@example.test', 'otp', 'Hi', text: 'Hello');

    expect($email->toArray()['variables'])->toBeInstanceOf(stdClass::class)
        ->and(json_encode($email->toArray()))->toContain('"variables":{}');
});

it('accepts each way to give the content', function (): void {
    $withText = new SendEmailData('hello@example.test', 'Example', 'ada@example.test', 'otp', 'Hi', text: 'Hello');
    $withHtml = new SendEmailData('hello@example.test', 'Example', 'ada@example.test', 'otp', 'Hi', html: '<p>Hello</p>');
    $withTemplate = new SendEmailData('hello@example.test', 'Example', 'ada@example.test', 'otp', 'Hi', templateId: 'tpl_1');
    $withEmailTemplate = new SendEmailData('hello@example.test', 'Example', 'ada@example.test', 'otp', 'Hi', emailTemplateId: 'etpl_1');

    expect($withText->toArray())->toHaveKey('text', 'Hello')
        ->and($withHtml->toArray())->toHaveKey('html', '<p>Hello</p>')
        ->and($withTemplate->toArray())->toHaveKey('template_id', 'tpl_1')
        ->and($withEmailTemplate->toArray())->toHaveKey('email_template_id', 'etpl_1');
});

it('rejects an email with no content', function (): void {
    $message = 'A text, an html, a template_id or an email_template_id is required.';

    expect(fn () => new SendEmailData('hello@example.test', 'Example', 'ada@example.test', 'otp', 'Hi'))
        ->toThrow(InvalidArgumentException::class, $message)
        ->and(fn () => new SendEmailData('hello@example.test', 'Example', 'ada@example.test', 'otp', 'Hi', text: ''))
        ->toThrow(InvalidArgumentException::class, $message)
        ->and(fn () => new SendEmailData('hello@example.test', 'Example', 'ada@example.test', 'otp', 'Hi', html: '', templateId: '', emailTemplateId: ''))
        ->toThrow(InvalidArgumentException::class, $message);
});
