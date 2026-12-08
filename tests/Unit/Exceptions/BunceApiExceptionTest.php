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

it('reads validation errors from the error body', function (): void {
    $exception = BunceApiException::fromResponse(PlainConnector::respond([
        'success' => false,
        'message' => 'The given data was invalid.',
        'errors' => ['email' => ['The email field is required.']],
    ], 422));

    expect($exception->getErrors())->toBe(['email' => ['The email field is required.']]);
});

it('reads no errors when the body has none or they are not an array', function (mixed $errors): void {
    $exception = BunceApiException::fromResponse(
        PlainConnector::respond(['success' => false, 'message' => 'Failed.', 'errors' => $errors], 422),
    );

    expect($exception->getErrors())->toBe([]);
})->with([
    'null' => [null],
    'a string' => ['The email is invalid.'],
    'a number' => [3],
]);

it('keeps the decoded and raw error body', function (): void {
    $raw = '{"success":false,"message":"Failed.","errors":{"email":["Taken."]}}';

    $exception = BunceApiException::fromResponse(PlainConnector::respond($raw, 422));

    expect($exception->getResponseBody())->toBe([
        'success' => false,
        'message' => 'Failed.',
        'errors' => ['email' => ['Taken.']],
    ])->and($exception->getRawBody())->toBe($raw);
});

it('reads no decoded body when the json is a list', function (): void {
    $exception = BunceApiException::fromResponse(PlainConnector::respond('["Failed."]', 400));

    expect($exception->getResponseBody())->toBeNull()
        ->and($exception->getRawBody())->toBe('["Failed."]');
});

it('reads the message from a body without a success key', function (): void {
    $exception = BunceApiException::fromResponse(
        PlainConnector::respond(['message' => 'The POST method is not supported for this route.'], 405),
    );

    expect($exception->getMessage())->toBe('The POST method is not supported for this route.')
        ->and($exception->getStatusCode())->toBe(405)
        ->and($exception->getErrors())->toBe([]);
});

it('reads errors from the bulk create error envelope', function (): void {
    $exception = BunceApiException::fromResponse(PlainConnector::respond([
        'status' => false,
        'message' => 'Some customers could not be created.',
        'errors' => ['Row 1: The email must be a valid email address.', 'Row 3: The customer_id is required.'],
    ], 422));

    expect($exception->getMessage())->toBe('Some customers could not be created.')
        ->and($exception->getErrors())->toBe([
            'Row 1: The email must be a valid email address.',
            'Row 3: The customer_id is required.',
        ])
        ->and($exception->getResponseBody())->toHaveKey('status', false);
});

it('handles error bodies that are not json', function (string $body): void {
    $exception = BunceApiException::fromResponse(PlainConnector::respond($body, 502));

    expect($exception->getMessage())->toBe('The Bunce API request failed with status 502.')
        ->and($exception->getMessage())->not->toContain('Bad Gateway')
        ->and($exception->getErrors())->toBe([])
        ->and($exception->getResponseBody())->toBeNull()
        ->and($exception->getRawBody())->toBe($body);
})->with([
    'html' => ['<html><body><h1>502 Bad Gateway</h1></body></html>'],
    'plain text' => ['Bad Gateway'],
    'a json string' => ['"Bad Gateway"'],
    'a json number' => ['502'],
    'truncated json' => ['{"success": false, "message": "Bad Gateway'],
]);

it('reads no decoded body from an empty error body', function (): void {
    $exception = BunceApiException::fromResponse(PlainConnector::respond('', 503));

    expect($exception->getMessage())->toBe('The Bunce API request failed with status 503.')
        ->and($exception->getResponseBody())->toBeNull()
        ->and($exception->getRawBody())->toBe('');
});
