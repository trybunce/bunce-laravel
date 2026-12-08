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

it('parses an http-date retry-after', function (string $format): void {
    $exception = BunceRateLimitException::fromResponse(PlainConnector::respond(
        ['success' => false, 'message' => 'Too many requests.'],
        429,
        ['Retry-After' => gmdate($format, time() + 120)],
    ));

    expect($exception->getRetryAfter())->toBeGreaterThanOrEqual(118)->toBeLessThanOrEqual(120);
})->with([
    'imf-fixdate' => ['D, d M Y H:i:s \G\M\T'],
    'rfc 850' => ['l, d-M-y H:i:s \G\M\T'],
]);

it('reads a retry-after date in the past as zero seconds', function (): void {
    $exception = BunceRateLimitException::fromResponse(PlainConnector::respond(
        ['success' => false, 'message' => 'Too many requests.'],
        429,
        ['Retry-After' => 'Wed, 21 Oct 2015 07:28:00 GMT'],
    ));

    expect($exception->getRetryAfter())->toBe(0);
});

it('returns null for a missing or invalid retry-after', function (?string $retryAfter): void {
    $headers = $retryAfter === null ? [] : ['Retry-After' => $retryAfter];

    $exception = BunceRateLimitException::fromResponse(
        PlainConnector::respond(['success' => false, 'message' => 'Too many requests.'], 429, $headers),
    );

    expect($exception->getRetryAfter())->toBeNull();
})->with([
    'missing' => [null],
    'empty' => [''],
    'negative' => ['-5'],
    'fraction' => ['1.5'],
    'words' => ['soon'],
    'date without zone' => ['Wed, 21 Oct 2015 07:28:00'],
    'impossible date' => ['Wed, 32 Oct 2015 07:28:00 GMT'],
    'iso date' => ['2015-10-21T07:28:00Z'],
]);
