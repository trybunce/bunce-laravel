<?php

declare(strict_types=1);

use Bunce\Laravel\Exceptions\BunceApiException;
use Bunce\Laravel\Exceptions\BunceServerException;
use Bunce\Laravel\Tests\Support\PlainConnector;

it('is an api exception for a 5xx status', function (int $status): void {
    $exception = BunceServerException::fromResponse(
        PlainConnector::respond(['success' => false, 'message' => 'Server error.'], $status),
    );

    expect($exception)->toBeInstanceOf(BunceServerException::class)
        ->and($exception)->toBeInstanceOf(BunceApiException::class)
        ->and($exception->getMessage())->toBe('Server error.')
        ->and($exception->getStatusCode())->toBe($status);
})->with([
    'internal server error' => [500],
    'service unavailable' => [503],
]);
