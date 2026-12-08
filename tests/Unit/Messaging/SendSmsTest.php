<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\DataTransferObjects\Messaging\SendSmsData;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Facades\Bunce;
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

it('sends an sms through the facade', function (): void {
    $mockClient = MockClient::global([
        SendSms::class => MockResponse::make(['success' => true, 'data' => null, 'message' => 'SMS message sent successfully'], 200),
    ]);

    // The facade has no @method lines until the facade task adds them, so Larastan only accepts the root here.
    $connector = Bunce::getFacadeRoot();

    assert($connector instanceof BunceConnector);

    $sent = $connector->sendSms(new SendSmsData(senderId: 'Example', subject: 'Hi', message: 'Hello', phoneNo: '+2348012345678'));

    expect($sent)->toBeTrue();

    $mockClient->assertSentCount(1, SendSms::class);
});

it('returns false when the response does not confirm the sms', function (): void {
    MockClient::global([
        SendSms::class => MockResponse::make(['success' => false, 'message' => 'Not sent'], 200),
    ]);

    expect((new BunceConnector)->sendSms(new SendSmsData(senderId: 'Example', subject: 'Hi', message: 'Hello', phoneNo: '+2348012345678')))
        ->toBeFalse();
});

it('throws a validation exception when the sms is rejected', function (): void {
    MockClient::global([
        SendSms::class => MockResponse::make([
            'success' => false,
            'message' => 'The phone no field is required.',
            'errors' => ['phone_no' => ['The phone no field is required.']],
        ], 422),
    ]);

    try {
        (new BunceConnector)->sendSms(new SendSmsData(senderId: 'Example', subject: 'Hi', message: 'Hello', email: 'ada@example.test'));
    } catch (BunceValidationException $exception) {
        expect($exception->getStatusCode())->toBe(422)
            ->and($exception->getErrors())->toBe(['phone_no' => ['The phone no field is required.']]);

        return;
    }

    throw new RuntimeException('Expected a BunceValidationException.');
});
