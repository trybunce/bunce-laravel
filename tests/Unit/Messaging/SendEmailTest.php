<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\DataTransferObjects\Messaging\SendEmailData;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Facades\Bunce;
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

it('sends an email through the facade', function (): void {
    $mockClient = MockClient::global([
        SendEmail::class => MockResponse::make(['success' => true, 'data' => null, 'message' => 'Email message sent successfully'], 200),
    ]);

    // The facade has no @method lines until the facade task adds them, so Larastan only accepts the root here.
    $connector = Bunce::getFacadeRoot();

    assert($connector instanceof BunceConnector);

    $sent = $connector->sendEmail(new SendEmailData('hello@example.test', 'Example', 'ada@example.test', 'otp', 'Hi', text: 'Hello'));

    expect($sent)->toBeTrue();

    $mockClient->assertSentCount(1, SendEmail::class);
});

it('returns false when the response does not confirm the email', function (): void {
    MockClient::global([
        SendEmail::class => MockResponse::make(['success' => false, 'message' => 'Not sent'], 200),
    ]);

    expect((new BunceConnector)->sendEmail(new SendEmailData('hello@example.test', 'Example', 'ada@example.test', 'otp', 'Hi', text: 'Hello')))
        ->toBeFalse();
});

it('throws a validation exception when the email is rejected', function (): void {
    MockClient::global([
        SendEmail::class => MockResponse::make([
            'success' => false,
            'message' => 'The email field must be a valid email address.',
            'errors' => ['email' => ['The email field must be a valid email address.']],
        ], 422),
    ]);

    try {
        (new BunceConnector)->sendEmail(new SendEmailData('hello@example.test', 'Example', 'not-an-email', 'otp', 'Hi', text: 'Hello'));
    } catch (BunceValidationException $exception) {
        expect($exception->getStatusCode())->toBe(422)
            ->and($exception->getErrors())->toBe(['email' => ['The email field must be a valid email address.']]);

        return;
    }

    throw new RuntimeException('Expected a BunceValidationException.');
});
