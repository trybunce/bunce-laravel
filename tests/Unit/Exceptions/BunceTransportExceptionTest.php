<?php

declare(strict_types=1);

use Bunce\Laravel\Exceptions\BunceApiException;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Exceptions\BunceTransportException;

it('describes a request that got no complete response', function (): void {
    $exception = BunceTransportException::fromCause('GuzzleHttp\Exception\ConnectException', 'cURL error 6: Could not resolve host', 6);

    expect($exception)->toBeInstanceOf(BunceException::class)
        ->and($exception)->not->toBeInstanceOf(BunceApiException::class)
        ->and($exception->getMessage())->toBe('The Bunce API request failed before a complete response was received.')
        ->and($exception->getCode())->toBe(0);
});

it('keeps the cause as a plain runtime exception with its class and message', function (): void {
    $previous = BunceTransportException::fromCause('GuzzleHttp\Exception\ConnectException', 'cURL error 6: Could not resolve host', 6)
        ->getPrevious();

    expect($previous)->not->toBeNull()
        ->and($previous === null ? null : $previous::class)->toBe(RuntimeException::class)
        ->and($previous?->getMessage())->toBe('GuzzleHttp\Exception\ConnectException: cURL error 6: Could not resolve host')
        ->and($previous?->getCode())->toBe(6)
        ->and($previous?->getPrevious())->toBeNull();
});
