<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Exceptions\MissingSecretKeyException;
use Bunce\Laravel\Tests\Support\PingRequest;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('is a bunce exception that names the setting', function (): void {
    $exception = new MissingSecretKeyException;

    expect($exception)->toBeInstanceOf(BunceException::class)
        ->and($exception->getMessage())->toContain('BUNCE_SECRET_KEY');
});

it('is not thrown when the connector is resolved without a key', function (mixed $key): void {
    config()->set('bunce.secret_key', $key);

    expect(new BunceConnector)->toBeInstanceOf(BunceConnector::class)
        ->and(app()->make(BunceConnector::class))->toBeInstanceOf(BunceConnector::class);
})->with([
    'null' => [null],
    'empty' => [''],
    'whitespace' => ['   '],
]);

it('is thrown at send time when the secret key is missing', function (mixed $key): void {
    config()->set('bunce.secret_key', $key);

    $mockClient = new MockClient([MockResponse::make(['success' => true])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    expect(fn () => $connector->send(new PingRequest))->toThrow(MissingSecretKeyException::class);

    $mockClient->assertNothingSent();
})->with([
    'null' => [null],
    'empty' => [''],
    'whitespace' => ["  \t "],
    'not a string' => [['sk_test_secret']],
]);
