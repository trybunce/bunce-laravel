<?php

declare(strict_types=1);

use Bunce\Laravel\Exceptions\BunceApiException;
use Bunce\Laravel\Exceptions\BunceAuthenticationException;
use Bunce\Laravel\Tests\Support\PlainConnector;

it('is an api exception for status 401', function (): void {
    $exception = BunceAuthenticationException::fromResponse(
        PlainConnector::respond(['success' => false, 'message' => 'X-Authorization is required in headers'], 401),
    );

    expect($exception)->toBeInstanceOf(BunceAuthenticationException::class)
        ->and($exception)->toBeInstanceOf(BunceApiException::class)
        ->and($exception->getMessage())->toBe('X-Authorization is required in headers')
        ->and($exception->getStatusCode())->toBe(401);
});
