<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\DataTransferObjects\Messaging\SendWhatsappData;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Messaging\SendWhatsapp;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('posts the message to the send whatsapp endpoint', function (): void {
    $mockClient = MockClient::global([
        SendWhatsapp::class => MockResponse::make(['success' => true, 'data' => null, 'message' => 'Whatsapp message sent successfully'], 200),
    ]);

    (new BunceConnector)->send(new SendWhatsapp(new SendWhatsappData(
        whatsappTemplateId: 'wa_tpl_1',
        phoneNo: '+2348012345678',
        message: '123456',
        variables: ['name' => 'Ada'],
        customer: new CustomerData(email: 'ada@example.test'),
    )));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $uri = $response->getPendingRequest()->getUri();

        return $request->getMethod()->value === 'POST'
            && $uri->getPath() === '/v1/messaging/transactional/send/whatsapp'
            && $uri->getQuery() === ''
            && (string) $response->getPsrRequest()->getBody() === '{"phone_no":"+2348012345678","whatsapp_template_id":"wa_tpl_1","message":"123456","variables":{"name":"Ada"},"customer":{"email":"ada@example.test"}}';
    });
});

it('sends empty variables as an empty JSON object', function (): void {
    $mockClient = MockClient::global([
        SendWhatsapp::class => MockResponse::make(['success' => true, 'data' => null], 200),
    ]);

    (new BunceConnector)->send(new SendWhatsapp(new SendWhatsappData(whatsappTemplateId: 'wa_tpl_1', phoneNo: '+2348012345678')));

    $mockClient->assertSent(
        fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{"phone_no":"+2348012345678","whatsapp_template_id":"wa_tpl_1","variables":{}}',
    );
});

it('sends a whatsapp message through the facade', function (): void {
    $mockClient = MockClient::global([
        SendWhatsapp::class => MockResponse::make(['success' => true, 'data' => null, 'message' => 'Whatsapp message sent successfully'], 200),
    ]);

    // The facade has no @method lines until the facade task adds them, so Larastan only accepts the root here.
    $connector = Bunce::getFacadeRoot();

    assert($connector instanceof BunceConnector);

    $sent = $connector->sendWhatsapp(new SendWhatsappData(whatsappTemplateId: 'wa_tpl_1', phoneNo: '+2348012345678'));

    expect($sent)->toBeTrue();

    $mockClient->assertSentCount(1, SendWhatsapp::class);
});

it('returns false when the response does not confirm the whatsapp message', function (): void {
    MockClient::global([
        SendWhatsapp::class => MockResponse::make(['success' => false, 'message' => 'Not sent'], 200),
    ]);

    expect((new BunceConnector)->sendWhatsapp(new SendWhatsappData(whatsappTemplateId: 'wa_tpl_1', phoneNo: '+2348012345678')))
        ->toBeFalse();
});

it('throws a validation exception when the whatsapp message is rejected', function (): void {
    MockClient::global([
        SendWhatsapp::class => MockResponse::make([
            'success' => false,
            'message' => 'The phone no field is required.',
            'errors' => ['phone_no' => ['The phone no field is required.']],
        ], 422),
    ]);

    try {
        (new BunceConnector)->sendWhatsapp(new SendWhatsappData(whatsappTemplateId: 'wa_tpl_1', customerId: 'cus_1'));
    } catch (BunceValidationException $exception) {
        expect($exception->getStatusCode())->toBe(422)
            ->and($exception->getErrors())->toBe(['phone_no' => ['The phone no field is required.']]);

        return;
    }

    throw new RuntimeException('Expected a BunceValidationException.');
});
