<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\DataTransferObjects\Messaging\SendWhatsappData;

it('converts every field to the API shape', function (): void {
    $whatsapp = new SendWhatsappData(
        whatsappTemplateId: 'wa_tpl_1',
        phoneNo: '+2348012345678',
        customerId: 'cus_1',
        message: '123456',
        messageType: 'otp',
        variables: ['name' => 'Ada'],
        customer: new CustomerData(email: 'ada@example.test', firstName: 'Ada'),
    );

    expect($whatsapp->toArray())->toBe([
        'customer_id' => 'cus_1',
        'phone_no' => '+2348012345678',
        'whatsapp_template_id' => 'wa_tpl_1',
        'message' => '123456',
        'message_type' => 'otp',
        'variables' => ['name' => 'Ada'],
        'customer' => ['email' => 'ada@example.test', 'first_name' => 'Ada'],
    ]);
});

it('drops the optional fields that are null', function (): void {
    $whatsapp = new SendWhatsappData(whatsappTemplateId: 'wa_tpl_1', phoneNo: '+2348012345678');

    expect(array_keys($whatsapp->toArray()))->toBe(['phone_no', 'whatsapp_template_id', 'variables']);
});

it('sends empty variables as an empty JSON object', function (): void {
    $whatsapp = new SendWhatsappData(whatsappTemplateId: 'wa_tpl_1', customerId: 'cus_1');

    expect($whatsapp->toArray()['variables'])->toBeInstanceOf(stdClass::class)
        ->and(json_encode($whatsapp->toArray()))->toContain('"variables":{}');
});
