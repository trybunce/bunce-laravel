<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\DataTransferObjects\Messaging\SendWhatsappData;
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
