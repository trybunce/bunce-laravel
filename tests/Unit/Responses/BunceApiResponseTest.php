<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Responses\BunceApiResponse;
use Bunce\Laravel\Tests\Support\PingRequest;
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
