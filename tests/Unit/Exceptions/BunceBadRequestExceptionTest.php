<?php

declare(strict_types=1);

use Bunce\Laravel\Exceptions\BunceApiException;
use Bunce\Laravel\Exceptions\BunceBadRequestException;
use Bunce\Laravel\Tests\Support\PlainConnector;

it('is an api exception for status 400', function (): void {
    $exception = BunceBadRequestException::fromResponse(
        PlainConnector::respond(['success' => false, 'message' => 'The request is malformed.'], 400),
    );

    expect($exception)->toBeInstanceOf(BunceBadRequestException::class)
        ->and($exception)->toBeInstanceOf(BunceApiException::class)
        ->and($exception->getMessage())->toBe('The request is malformed.')
        ->and($exception->getStatusCode())->toBe(400);
});
