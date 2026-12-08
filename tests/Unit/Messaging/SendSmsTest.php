<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\DataTransferObjects\Messaging\SendSmsData;
use Bunce\Laravel\Requests\Messaging\SendSms;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('posts the sms to the send sms endpoint', function (): void {
    $mockClient = MockClient::global([
        SendSms::class => MockResponse::make(['success' => true, 'data' => null, 'message' => 'SMS message sent successfully'], 200),
    ]);

    (new BunceConnector)->send(new SendSms(new SendSmsData(
        senderId: 'Example',
        subject: 'Reset Password OTP',
        message: 'Your OTP is {{otp}}',
        phoneNo: '+2348012345678',
        variables: ['otp' => '0000'],
        customer: new CustomerData(email: 'ada@example.test'),
    )));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $uri = $response->getPendingRequest()->getUri();

        return $request->getMethod()->value === 'POST'
            && $uri->getPath() === '/v1/messaging/transactional/send/sms'
            && $uri->getQuery() === ''
            && (string) $response->getPsrRequest()->getBody() === '{"sender_id":"Example","subject":"Reset Password OTP","message":"Your OTP is {{otp}}","phone_no":"+2348012345678","variables":{"otp":"0000"},"customer":{"email":"ada@example.test"}}';
    });
});

it('sends empty variables as an empty JSON object', function (): void {
    $mockClient = MockClient::global([
        SendSms::class => MockResponse::make(['success' => true, 'data' => null], 200),
    ]);

    (new BunceConnector)->send(new SendSms(new SendSmsData(senderId: 'Example', subject: 'Hi', message: 'Hello', email: 'ada@example.test')));

    $mockClient->assertSent(
        fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{"sender_id":"Example","email":"ada@example.test","subject":"Hi","message":"Hello","variables":{}}',
    );
});
