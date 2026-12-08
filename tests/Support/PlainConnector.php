<?php

declare(strict_types=1);

namespace Bunce\Laravel\Tests\Support;

use Saloon\Http\Connector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;

/**
 * A connector without the Bunce error handling, so the exception tests can build failed responses.
 *
 * It sends the test secret key, like the real connector, so a test can check that an exception never keeps it.
 */
class PlainConnector extends Connector
{
    /**
     * @param  array<mixed>|string  $body
     * @param  array<string, string>  $headers
     */
    public static function respond(array|string $body, int $status, array $headers = []): Response
    {
        $connector = new self;
        $connector->withMockClient(new MockClient([MockResponse::make($body, $status, $headers)]));

        return $connector->send(new PingRequest);
    }

    public function resolveBaseUrl(): string
    {
        return 'https://api.bunce.so/v1';
    }

    /**
     * @return array<string, string>
     */
    protected function defaultHeaders(): array
    {
        return ['X-Authorization' => 'sk_test_secret'];
    }
}
