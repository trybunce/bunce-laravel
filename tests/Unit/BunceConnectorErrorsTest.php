<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Exceptions\BunceApiException;
use Bunce\Laravel\Exceptions\BunceAuthenticationException;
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
