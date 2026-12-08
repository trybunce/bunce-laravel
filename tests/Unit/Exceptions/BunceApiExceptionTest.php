<?php

declare(strict_types=1);

use Bunce\Laravel\Exceptions\BunceApiException;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Tests\Support\PlainConnector;

it('reads the message and status code from the response', function (): void {
    $exception = BunceApiException::fromResponse(
        PlainConnector::respond(['success' => false, 'message' => 'Customer not found.'], 404),
    );

    expect($exception)->toBeInstanceOf(BunceException::class)
        ->and($exception->getMessage())->toBe('Customer not found.')
        ->and($exception->getStatusCode())->toBe(404)
        ->and($exception->getCode())->toBe(404)
        ->and($exception->getPrevious())->toBeNull();
});

it('falls back to a message with the status code', function (mixed $message): void {
    $exception = BunceApiException::fromResponse(
        PlainConnector::respond(['success' => false, 'message' => $message], 409),
    );

    expect($exception->getMessage())->toBe('The Bunce API request failed with status 409.');
})->with([
    'missing' => [null],
    'empty' => [''],
    'not a string' => [['nested']],
]);

it('keeps plain values only, never the saloon response', function (): void {
    $exception = BunceApiException::fromResponse(
        PlainConnector::respond(['success' => false, 'message' => 'Failed.'], 400),
    );

    $values = [];

    foreach ((new ReflectionObject($exception))->getProperties() as $property) {
        if ($property->getDeclaringClass()->isSubclassOf(BunceException::class)) {
            $values[] = $property->getValue($exception);
        }
    }

    array_walk_recursive($values, function (mixed $value): void {
        expect($value)->not->toBeObject();
    });

    expect($values)->not->toBeEmpty();
});
