<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\DataTransferObjects\Customers\DeviceData;
use Bunce\Laravel\DataTransferObjects\Messaging\SendPushNotificationData;
use Bunce\Laravel\Enums\DeviceType;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Messaging\SendPushNotification;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('posts the notification to the send push notification endpoint', function (): void {
    $mockClient = MockClient::global([
        SendPushNotification::class => MockResponse::make(['success' => true, 'data' => null, 'message' => 'Push notification sent successfully'], 200),
    ]);

    (new BunceConnector)->send(new SendPushNotification(new SendPushNotificationData(
        title: 'Another Event',
        message: 'Push notification from API',
        customerId: 'cus_1',
        deviceToken: 'token-1',
        deviceType: DeviceType::IOS,
        customer: new CustomerData(email: 'ada@example.test', devices: [new DeviceData(DeviceType::IOS, 'token-1')]),
    )));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $uri = $response->getPendingRequest()->getUri();

        return $request->getMethod()->value === 'POST'
            && $uri->getPath() === '/v1/messaging/transactional/send/push-notification'
            && $uri->getQuery() === ''
            && (string) $response->getPsrRequest()->getBody() === '{"title":"Another Event","customer_id":"cus_1","message":"Push notification from API","provider":"firebase","device_token":"token-1","device_type":"ios","customer":{"email":"ada@example.test","devices":[{"device_type":"ios","device_token":"token-1"}]}}';
    });
});

it('sends a push notification through the facade', function (): void {
    $mockClient = MockClient::global([
        SendPushNotification::class => MockResponse::make(['success' => true, 'data' => null, 'message' => 'Push notification sent successfully'], 200),
    ]);

    // The facade has no @method lines until the facade task adds them, so Larastan only accepts the root here.
    $connector = Bunce::getFacadeRoot();

    assert($connector instanceof BunceConnector);

    $sent = $connector->sendPushNotification(new SendPushNotificationData(title: 'Hi', message: 'Hello', customerId: 'cus_1'));

    expect($sent)->toBeTrue();

    $mockClient->assertSentCount(1, SendPushNotification::class);
});

it('returns false when the response does not confirm the push notification', function (): void {
    MockClient::global([
        SendPushNotification::class => MockResponse::make(['success' => false, 'message' => 'Not sent'], 200),
    ]);

    expect((new BunceConnector)->sendPushNotification(new SendPushNotificationData(title: 'Hi', message: 'Hello', customerId: 'cus_1')))
        ->toBeFalse();
});

it('throws a validation exception when the push notification is rejected', function (): void {
    MockClient::global([
        SendPushNotification::class => MockResponse::make([
            'success' => false,
            'message' => 'The device token field is required.',
            'errors' => ['device_token' => ['The device token field is required.']],
        ], 422),
    ]);

    try {
        (new BunceConnector)->sendPushNotification(new SendPushNotificationData(title: 'Hi', message: 'Hello', email: 'new@example.test'));
    } catch (BunceValidationException $exception) {
        expect($exception->getStatusCode())->toBe(422)
            ->and($exception->getErrors())->toBe(['device_token' => ['The device token field is required.']]);

        return;
    }

    throw new RuntimeException('Expected a BunceValidationException.');
});
