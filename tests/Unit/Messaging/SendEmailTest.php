<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\DataTransferObjects\Messaging\SendEmailData;
use Bunce\Laravel\Requests\Messaging\SendEmail;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('posts the email to the send email endpoint', function (): void {
    $mockClient = MockClient::global([
        SendEmail::class => MockResponse::make(['success' => true, 'data' => null, 'message' => 'Email message sent successfully'], 200),
    ]);

    (new BunceConnector)->send(new SendEmail(new SendEmailData(
        senderEmail: 'hello@example.test',
        senderName: 'Example',
        email: 'ada@example.test',
        messageType: 'otp',
        subject: 'Reset Password OTP',
        text: 'Your OTP is {{otp}}',
        variables: ['otp' => '0000'],
        customer: new CustomerData(email: 'ada@example.test'),
    )));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $uri = $response->getPendingRequest()->getUri();

        return $request->getMethod()->value === 'POST'
            && $uri->getPath() === '/v1/messaging/transactional/send/email'
            && $uri->getQuery() === ''
            && (string) $response->getPsrRequest()->getBody() === '{"sender_email":"hello@example.test","sender_name":"Example","email":"ada@example.test","message_type":"otp","subject":"Reset Password OTP","text":"Your OTP is {{otp}}","variables":{"otp":"0000"},"customer":{"email":"ada@example.test"}}';
    });
});

it('sends empty variables as an empty JSON object', function (): void {
    $mockClient = MockClient::global([
        SendEmail::class => MockResponse::make(['success' => true, 'data' => null], 200),
    ]);

    (new BunceConnector)->send(new SendEmail(new SendEmailData('hello@example.test', 'Example', 'ada@example.test', 'otp', 'Hi', html: '<p>Hi</p>')));

    $mockClient->assertSent(
        fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{"sender_email":"hello@example.test","sender_name":"Example","email":"ada@example.test","message_type":"otp","subject":"Hi","html":"<p>Hi<\/p>","variables":{}}',
    );
});
