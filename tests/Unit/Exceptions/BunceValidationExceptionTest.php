<?php

declare(strict_types=1);

use Bunce\Laravel\Exceptions\BunceApiException;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Tests\Support\PlainConnector;

it('is an api exception for status 422', function (): void {
    $exception = BunceValidationException::fromResponse(
        PlainConnector::respond(['success' => false, 'message' => 'The given data was invalid.'], 422),
    );

    expect($exception)->toBeInstanceOf(BunceValidationException::class)
        ->and($exception)->toBeInstanceOf(BunceApiException::class)
        ->and($exception->getMessage())->toBe('The given data was invalid.')
        ->and($exception->getStatusCode())->toBe(422);
});

it('keeps the field errors', function (): void {
    $exception = BunceValidationException::fromResponse(PlainConnector::respond([
        'success' => false,
        'message' => 'The given data was invalid.',
        'errors' => ['email' => ['The email must be a valid email address.']],
    ], 422));

    expect($exception->getErrors())->toBe(['email' => ['The email must be a valid email address.']]);
});
