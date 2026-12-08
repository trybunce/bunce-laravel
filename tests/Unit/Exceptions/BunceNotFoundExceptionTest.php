<?php

declare(strict_types=1);

use Bunce\Laravel\Exceptions\BunceApiException;
use Bunce\Laravel\Exceptions\BunceNotFoundException;
use Bunce\Laravel\Tests\Support\PlainConnector;

it('is an api exception for status 404', function (): void {
    $exception = BunceNotFoundException::fromResponse(
        PlainConnector::respond(['success' => false, 'message' => 'The requested URL is invalid'], 404),
    );

    expect($exception)->toBeInstanceOf(BunceNotFoundException::class)
        ->and($exception)->toBeInstanceOf(BunceApiException::class)
        ->and($exception->getMessage())->toBe('The requested URL is invalid')
        ->and($exception->getStatusCode())->toBe(404);
});
