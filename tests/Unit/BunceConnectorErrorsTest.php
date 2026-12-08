<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Customers\CreateCustomerData;
use Bunce\Laravel\DataTransferObjects\Events\TriggerEventData;
use Bunce\Laravel\Exceptions\BunceApiException;
use Bunce\Laravel\Exceptions\BunceAuthenticationException;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Exceptions\BunceNotFoundException;
use Bunce\Laravel\Exceptions\BunceRateLimitException;
use Bunce\Laravel\Exceptions\BunceServerException;
use Bunce\Laravel\Exceptions\BunceTransportException;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Requests\Customers\CreateCustomer;
use Bunce\Laravel\Requests\Events\TriggerEvent;
use Bunce\Laravel\Tests\Fixtures\EscapedTransferException;
use Bunce\Laravel\Tests\Support\PingRequest;
use GuzzleHttp\Exception\ConnectException;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;
use Saloon\Http\Request;

function failedBunceRequest(MockResponse $mockResponse): BunceApiException
{
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([$mockResponse]));

    try {
        $connector->send(new PingRequest);
    } catch (BunceApiException $exception) {
        return $exception;
    }

    throw new RuntimeException('Expected a BunceApiException.');
}

it('maps 401 to BunceAuthenticationException', function (): void {
    $exception = failedBunceRequest(MockResponse::make(
        ['success' => false, 'message' => 'X-Authorization is required in headers'],
        401,
    ));

    expect($exception::class)->toBe(BunceAuthenticationException::class)
        ->and($exception->getStatusCode())->toBe(401)
        ->and($exception->getMessage())->toBe('X-Authorization is required in headers');
});

it('maps 404 to BunceNotFoundException', function (): void {
    $exception = failedBunceRequest(MockResponse::make(
        ['success' => false, 'message' => 'The requested URL is invalid'],
        404,
    ));

    expect($exception::class)->toBe(BunceNotFoundException::class)
        ->and($exception->getStatusCode())->toBe(404)
        ->and($exception->getMessage())->toBe('The requested URL is invalid');
});

it('maps 405 to BunceApiException', function (): void {
    $exception = failedBunceRequest(MockResponse::make(
        ['message' => 'The GET method is not supported for route customers. Supported methods: POST.'],
        405,
    ));

    expect($exception::class)->toBe(BunceApiException::class)
        ->and($exception->getStatusCode())->toBe(405)
        ->and($exception->getMessage())->toBe('The GET method is not supported for route customers. Supported methods: POST.');
});

it('maps 409 to BunceApiException', function (): void {
    $exception = failedBunceRequest(MockResponse::make(
        ['success' => false, 'message' => 'A customer with this email already exists.'],
        409,
    ));

    expect($exception::class)->toBe(BunceApiException::class)
        ->and($exception->getStatusCode())->toBe(409)
        ->and($exception->getMessage())->toBe('A customer with this email already exists.');
});

it('maps 422 to BunceValidationException', function (): void {
    $exception = failedBunceRequest(MockResponse::make([
        'success' => false,
        'message' => 'The given data was invalid.',
        'errors' => ['email' => ['The email must be a valid email address.']],
    ], 422));

    expect($exception::class)->toBe(BunceValidationException::class)
        ->and($exception->getStatusCode())->toBe(422)
        ->and($exception->getMessage())->toBe('The given data was invalid.')
        ->and($exception->getErrors())->toBe(['email' => ['The email must be a valid email address.']]);
});

it('maps 429 to BunceRateLimitException', function (): void {
    $exception = failedBunceRequest(MockResponse::make(
        ['success' => false, 'message' => 'Too many requests.'],
        429,
        ['Retry-After' => '30'],
    ));

    expect($exception)->toBeInstanceOf(BunceRateLimitException::class)
        ->and($exception->getStatusCode())->toBe(429)
        ->and($exception instanceof BunceRateLimitException ? $exception->getRetryAfter() : null)->toBe(30);
});

it('maps 500 to BunceServerException', function (): void {
    $exception = failedBunceRequest(MockResponse::make(
        ['success' => false, 'message' => 'Something went wrong.'],
        500,
    ));

    expect($exception::class)->toBe(BunceServerException::class)
        ->and($exception->getStatusCode())->toBe(500)
        ->and($exception->getMessage())->toBe('Something went wrong.');
});

it('maps a 502 html body to BunceServerException', function (): void {
    $html = '<html><head><title>502 Bad Gateway</title></head><body><h1>502 Bad Gateway</h1></body></html>';

    $exception = failedBunceRequest(MockResponse::make($html, 502, ['Content-Type' => 'text/html']));

    expect($exception::class)->toBe(BunceServerException::class)
        ->and($exception->getStatusCode())->toBe(502)
        ->and($exception->getMessage())->toBe('The Bunce API request failed with status 502.')
        ->and($exception->getResponseBody())->toBeNull()
        ->and($exception->getRawBody())->toBe($html);
});

it('maps a 503 empty body to BunceServerException', function (): void {
    $exception = failedBunceRequest(MockResponse::make('', 503));

    expect($exception::class)->toBe(BunceServerException::class)
        ->and($exception->getStatusCode())->toBe(503)
        ->and($exception->getMessage())->toBe('The Bunce API request failed with status 503.')
        ->and($exception->getErrors())->toBe([])
        ->and($exception->getRawBody())->toBe('');
});

it('wraps connection failures in BunceTransportException', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([
        MockResponse::make()->throw(fn (PendingRequest $pendingRequest): FatalRequestException => new FatalRequestException(
            new ConnectException('cURL error 6: Could not resolve host: api.bunce.so', $pendingRequest->createPsrRequest()),
            $pendingRequest,
        )),
    ]));

    $exception = null;

    try {
        $connector->send(new PingRequest);
    } catch (BunceTransportException $caught) {
        $exception = $caught;
    }

    $previous = $exception?->getPrevious();

    expect($exception)->toBeInstanceOf(BunceTransportException::class)
        ->and($exception?->getMessage())->toBe('The Bunce API request failed before a complete response was received.')
        ->and($previous === null ? null : $previous::class)->toBe(RuntimeException::class)
        ->and($previous?->getMessage())->toBe('GuzzleHttp\Exception\ConnectException: cURL error 6: Could not resolve host: api.bunce.so')
        ->and($previous?->getPrevious())->toBeNull();
});

it('wraps a guzzle transfer exception that escapes saloon', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([
        MockResponse::make()->throw(new EscapedTransferException('Connection reset by peer', 56)),
    ]));

    $exception = null;

    try {
        $connector->send(new PingRequest);
    } catch (BunceTransportException $caught) {
        $exception = $caught;
    }

    $previous = $exception?->getPrevious();

    expect($previous === null ? null : $previous::class)->toBe(RuntimeException::class)
        ->and($previous?->getMessage())->toBe('Bunce\Laravel\Tests\Fixtures\EscapedTransferException: Connection reset by peer')
        ->and($previous?->getCode())->toBe(56);
});

it('keeps the secret key out of every exception', function (MockResponse $mockResponse): void {
    $ignoreArgs = ini_get('zend.exception_ignore_args');
    ini_set('zend.exception_ignore_args', '0');

    try {
        $connector = new BunceConnector;
        $connector->withMockClient(new MockClient([$mockResponse]));

        $exception = null;

        try {
            $connector->send(new PingRequest);
        } catch (BunceException $caught) {
            $exception = $caught;
        }

        expect($exception)->not->toBeNull()
            ->and(print_r($exception, true))->not->toContain('sk_test_secret')
            ->and($exception?->getTraceAsString())->not->toContain('sk_test_secret')
            ->and(print_r($exception?->getPrevious(), true))->not->toContain('sk_test_secret');
    } finally {
        ini_set('zend.exception_ignore_args', $ignoreArgs === false ? '0' : $ignoreArgs);
    }
})->with([
    'a 401 api error' => [MockResponse::make(['success' => false, 'message' => 'Invalid secret key.'], 401)],
    'a 500 api error' => [MockResponse::make(['success' => false, 'message' => 'Something went wrong.'], 500)],
    'a connection failure' => [
        MockResponse::make()->throw(fn (PendingRequest $pendingRequest): FatalRequestException => new FatalRequestException(
            new ConnectException('cURL error 7: Failed to connect to api.bunce.so', $pendingRequest->createPsrRequest()),
            $pendingRequest,
        )),
    ],
]);

it('wraps a request body that cannot be encoded as json without the secret key', function (Request $request, string $reason): void {
    $ignoreArgs = ini_get('zend.exception_ignore_args');
    ini_set('zend.exception_ignore_args', '0');

    try {
        $mockClient = new MockClient([MockResponse::make(['success' => true, 'data' => []])]);
        $connector = new BunceConnector;
        $connector->withMockClient($mockClient);

        $exception = null;

        try {
            $connector->send($request);
        } catch (BunceException $caught) {
            $exception = $caught;
        }

        expect($exception)->toBeInstanceOf(BunceException::class)
            ->and($exception?->getMessage())->toBe('The request body could not be encoded as JSON: '.$reason)
            ->and($exception?->getPrevious())->toBeNull()
            ->and(print_r($exception, true))->not->toContain('sk_test_secret');

        $mockClient->assertNothingSent();
    } finally {
        ini_set('zend.exception_ignore_args', $ignoreArgs === false ? '0' : $ignoreArgs);
    }
})->with([
    'invalid utf-8 in a data object' => [
        fn (): Request => new CreateCustomer(new CreateCustomerData(firstName: "\xB1", lastName: 'Lovelace', phoneNo: '+2348000000000')),
        'Malformed UTF-8 characters, possibly incorrectly encoded',
    ],
    'an infinite event parameter' => [
        fn (): Request => new TriggerEvent(new TriggerEventData(eventId: 'evt_1', parameters: ['amount' => INF])),
        'Inf and NaN cannot be JSON encoded',
    ],
]);
