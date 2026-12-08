<?php

declare(strict_types=1);

use Bunce\Laravel\Exceptions\BunceApiException;
use Bunce\Laravel\Exceptions\BunceRateLimitException;
use Bunce\Laravel\Tests\Support\PlainConnector;

it('is an api exception for status 429', function (): void {
    $exception = BunceRateLimitException::fromResponse(
        PlainConnector::respond(['success' => false, 'message' => 'Too many requests.'], 429),
    );

    expect($exception)->toBeInstanceOf(BunceRateLimitException::class)
        ->and($exception)->toBeInstanceOf(BunceApiException::class)
        ->and($exception->getMessage())->toBe('Too many requests.')
        ->and($exception->getStatusCode())->toBe(429);
});

it('reads the retry-after seconds', function (string $retryAfter, int $seconds): void {
    $exception = BunceRateLimitException::fromResponse(
        PlainConnector::respond(['success' => false, 'message' => 'Too many requests.'], 429, ['Retry-After' => $retryAfter]),
    );

    expect($exception->getRetryAfter())->toBe($seconds);
})->with([
    'thirty' => ['30', 30],
    'zero' => ['0', 0],
    'padded' => [' 120 ', 120],
]);
