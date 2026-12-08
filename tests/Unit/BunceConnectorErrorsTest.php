<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Exceptions\BunceApiException;
use Bunce\Laravel\Exceptions\BunceAuthenticationException;
use Bunce\Laravel\Exceptions\BunceNotFoundException;
use Bunce\Laravel\Exceptions\BunceRateLimitException;
use Bunce\Laravel\Exceptions\BunceServerException;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Tests\Support\PingRequest;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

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
