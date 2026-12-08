<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Responses\BunceApiResponse;
use Bunce\Laravel\Tests\Support\PingRequest;
use Bunce\Laravel\Tests\Support\PlainConnector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

function bunceResponse(MockResponse $mockResponse): BunceApiResponse
{
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([$mockResponse]));

    $response = $connector->send(new PingRequest);

    assert($response instanceof BunceApiResponse);

    return $response;
}

it('wires the response class into the connector', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([MockResponse::make(['success' => true])]));

    expect($connector->send(new PingRequest))->toBeInstanceOf(BunceApiResponse::class);
});

it('reads the success flag of the envelope', function (): void {
    $response = bunceResponse(MockResponse::make(['success' => true, 'message' => 'Done', 'data' => null]));

    expect($response->success())->toBeTrue();
});

it('reports no success when the envelope says so or has no flag', function (string $body): void {
    expect(bunceResponse(MockResponse::make($body))->success())->toBeFalse();
})->with([
    'false flag' => '{"success": false, "message": "No"}',
    'missing flag' => '{"message": "No"}',
    'string flag' => '{"success": "true"}',
    'empty body' => '',
    'not json' => '<html>Bad gateway</html>',
    'a list' => '[1, 2]',
]);

it('reads the message of the envelope', function (): void {
    $response = bunceResponse(MockResponse::make(['success' => true, 'message' => 'Customer saved.']));

    expect($response->message())->toBe('Customer saved.');
});

it('has no message when the envelope has none', function (string $body): void {
    expect(bunceResponse(MockResponse::make($body))->message())->toBeNull();
})->with([
    'missing' => '{"success": true}',
    'null' => '{"success": true, "message": null}',
    'not a string' => '{"success": true, "message": ["a"]}',
    'empty body' => '',
    'not json' => 'oops',
]);

it('reads the data of the envelope', function (string $body, mixed $expected): void {
    expect(bunceResponse(MockResponse::make($body))->data())->toBe($expected);
})->with([
    'object' => ['{"success": true, "data": {"id": "c1", "tags": ["a"]}}', ['id' => 'c1', 'tags' => ['a']]],
    'list' => ['{"success": true, "data": [{"id": 1}, {"id": 2}]}', [['id' => 1], ['id' => 2]]],
    'empty object' => ['{"success": true, "data": {}}', []],
    'true' => ['{"success": true, "data": true}', true],
    'false' => ['{"success": true, "data": false}', false],
    'null' => ['{"success": true, "data": null}', null],
    'missing' => ['{"success": true}', null],
    'a scalar string' => ['{"success": true, "data": "ok"}', null],
    'a number' => ['{"success": true, "data": 5}', null],
    'empty body' => ['', null],
    'not json' => ['<html></html>', null],
]);

it('reads an object from the data', function (): void {
    $response = bunceResponse(MockResponse::make(['success' => true, 'data' => ['id' => 'c1', 'email' => 'a@b.test']]));

    expect($response->dataObject())->toBe(['id' => 'c1', 'email' => 'a@b.test']);
});

it('reads an empty object from the data', function (): void {
    expect(bunceResponse(MockResponse::make('{"success": true, "data": {}}'))->dataObject())->toBe([]);
});

it('rejects data that is not an object', function (string $body): void {
    $response = bunceResponse(MockResponse::make($body));

    expect(fn (): array => $response->dataObject())
        ->toThrow(BunceException::class, 'The Bunce API response data is not an object (HTTP 200).');
})->with([
    'list' => '{"success": true, "data": [{"id": 1}]}',
    'true' => '{"success": true, "data": true}',
    'null' => '{"success": true, "data": null}',
    'missing' => '{"success": true}',
    'string' => '{"success": true, "data": "ok"}',
    'empty body' => '',
]);

it('reads a list of objects from the data', function (): void {
    $response = bunceResponse(MockResponse::make([
        'success' => true,
        'data' => [['id' => 'a'], ['id' => 'b']],
    ]));

    expect($response->dataList())->toBe([['id' => 'a'], ['id' => 'b']]);
});

it('reads no items when the data is empty or missing', function (string $body): void {
    expect(bunceResponse(MockResponse::make($body))->dataList())->toBe([]);
})->with([
    'empty list' => '{"success": true, "data": []}',
    'empty object' => '{"success": true, "data": {}}',
    'null' => '{"success": true, "data": null}',
    'missing' => '{"success": true}',
]);

it('rejects data that is not a list of objects', function (string $body): void {
    $response = bunceResponse(MockResponse::make($body));

    expect(fn (): array => $response->dataList())
        ->toThrow(BunceException::class, 'The Bunce API response data is not a list of objects (HTTP 200).');
})->with([
    'object' => '{"success": true, "data": {"id": "a"}}',
    'true' => '{"success": true, "data": true}',
    'string' => '{"success": true, "data": "ok"}',
    'scalar items' => '{"success": true, "data": [1, 2]}',
    'mixed items' => '{"success": true, "data": [{"id": "a"}, "b"]}',
]);

it('reads the top-level meta of the envelope', function (): void {
    $response = bunceResponse(MockResponse::make(['success' => true, 'data' => [], 'meta' => ['per_page' => 20]]));

    expect($response->meta())->toBe(['per_page' => 20]);
});

it('reads an empty meta when the envelope has no meta object', function (string $body): void {
    expect(bunceResponse(MockResponse::make($body))->meta())->toBe([]);
})->with([
    'no meta' => '{"success": true, "data": []}',
    'null meta' => '{"success": true, "meta": null}',
    'string meta' => '{"success": true, "meta": "x"}',
    'list meta' => '{"success": true, "meta": [1, 2]}',
    'html body' => '<html>Maintenance</html>',
    'json string body' => '"ok"',
]);

it('narrows a response sent through the BunceConnector', function (): void {
    $response = bunceResponse(MockResponse::make(['success' => true]));

    expect(BunceApiResponse::from($response))->toBe($response);
});

it('refuses a response that was not sent through the BunceConnector', function (): void {
    BunceApiResponse::from(PlainConnector::respond(['success' => true], 200));
})->throws(BunceException::class, 'The response was not sent through the BunceConnector.');
