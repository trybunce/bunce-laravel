<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\DataTransferObjects\Messaging\SendSmsData;

it('converts every field to the API shape', function (): void {
    $sms = new SendSmsData(
        senderId: 'Example',
        subject: 'Reset Password OTP',
        message: 'Your OTP is {{otp}}',
        email: 'ada@example.test',
        customerId: 'cus_1',
        phoneNo: '+2348012345678',
        messageType: 'otp',
        templateId: 'tpl_1',
        variables: ['otp' => '0000'],
        customer: new CustomerData(email: 'ada@example.test', firstName: 'Ada'),
    );

    expect($sms->toArray())->toBe([
        'sender_id' => 'Example',
        'email' => 'ada@example.test',
        'customer_id' => 'cus_1',
        'subject' => 'Reset Password OTP',
        'message' => 'Your OTP is {{otp}}',
        'phone_no' => '+2348012345678',
        'message_type' => 'otp',
        'template_id' => 'tpl_1',
        'variables' => ['otp' => '0000'],
        'customer' => ['email' => 'ada@example.test', 'first_name' => 'Ada'],
    ]);
});

it('drops the optional fields that are null', function (): void {
    $sms = new SendSmsData(senderId: 'Example', subject: 'Hi', message: 'Hello', phoneNo: '+2348012345678');

    expect(array_keys($sms->toArray()))->toBe(['sender_id', 'subject', 'message', 'phone_no', 'variables']);
});

it('sends empty variables as an empty JSON object', function (): void {
    $sms = new SendSmsData(senderId: 'Example', subject: 'Hi', message: 'Hello');

    expect($sms->toArray()['variables'])->toBeInstanceOf(stdClass::class)
        ->and(json_encode($sms->toArray()))->toContain('"variables":{}');
});
