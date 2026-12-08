<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Resources\BulkResult;
use Bunce\Laravel\Responses\BunceApiResponse;
use Bunce\Laravel\Tests\Support\PingRequest;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('holds the saved rows and the errors', function (): void {
    $result = new BulkResult(
        [['customer_id' => 'c1'], ['customer_id' => 'c2']],
        [2 => 'The email is invalid.', 'c3' => 'The customer id is taken.'],
    );

    expect($result->saved)->toBe([['customer_id' => 'c1'], ['customer_id' => 'c2']])
        ->and($result->errors)->toBe([2 => 'The email is invalid.', 'c3' => 'The customer id is taken.']);
});

it('reports errors only when there are some', function (): void {
    expect((new BulkResult([['customer_id' => 'c1']], []))->hasErrors())->toBeFalse()
        ->and((new BulkResult([], ['row 1' => 'Failed.']))->hasErrors())->toBeTrue();
});

/**
 * @param  array<mixed>  $body
 */
function bulkResultResponse(array $body): BunceApiResponse
{
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([MockResponse::make($body)]));

    $response = $connector->send(new PingRequest);

    assert($response instanceof BunceApiResponse);

    return $response;
}

it('reads the saved rows and the errors from a response', function (): void {
    $result = BulkResult::fromResponse(bulkResultResponse([
        'success' => true,
        'data' => [
            'saved' => [['customer_id' => 'c1']],
            'errors' => ['1' => 'The email is invalid.', 'c3' => 'The customer id is taken.'],
        ],
    ]));

    expect($result->saved)->toBe([['customer_id' => 'c1']])
        ->and($result->errors)->toBe([1 => 'The email is invalid.', 'c3' => 'The customer id is taken.'])
        ->and($result->hasErrors())->toBeTrue();
});

it('defaults the saved rows and the errors to empty', function (array $data): void {
    $result = BulkResult::fromResponse(bulkResultResponse(['success' => true, 'data' => $data]));

    expect($result->saved)->toBe([])
        ->and($result->errors)->toBe([])
        ->and($result->hasErrors())->toBeFalse();
})->with([
    'empty data' => [[]],
    'null values' => [['saved' => null, 'errors' => null]],
    'values of the wrong type' => [['saved' => 'x', 'errors' => 5]],
    'an empty errors list' => [['saved' => [], 'errors' => []]],
]);

it('ignores saved rows and errors that have the wrong shape', function (): void {
    $result = BulkResult::fromResponse(bulkResultResponse([
        'success' => true,
        'data' => ['saved' => [['customer_id' => 'c1'], 'junk', 5], 'errors' => ['a' => 'Failed.', 'b' => ['x'], 'c' => 3]],
    ]));

    expect($result->saved)->toBe([['customer_id' => 'c1']])
        ->and($result->errors)->toBe(['a' => 'Failed.']);
});
