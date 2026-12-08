<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Exceptions\BunceConfigurationException;
use Bunce\Laravel\Tests\Support\PingRequest;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Exceptions\Request\Statuses\InternalServerErrorException;
use Saloon\Exceptions\Request\Statuses\NotFoundException;
use Saloon\Exceptions\Request\Statuses\TooManyRequestsException;
use Saloon\Exceptions\Request\Statuses\UnauthorizedException;
use Saloon\Http\Connector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('is a saloon connector', function (): void {
    expect(new BunceConnector)->toBeInstanceOf(Connector::class)
        ->and(BunceConnector::VERSION)->toBe('0.1.0');
});

it('resolves the default base url', function (): void {
    expect((new BunceConnector)->resolveBaseUrl())->toBe('https://api.bunce.so/v1');
});

it('reads the base url from config', function (): void {
    config()->set('bunce.base_url', 'https://eu.bunce.so/v1');

    expect((new BunceConnector)->resolveBaseUrl())->toBe('https://eu.bunce.so/v1');
});

it('falls back to the default base url when the config is empty', function (): void {
    config()->set('bunce.base_url', null);

    expect((new BunceConnector)->resolveBaseUrl())->toBe('https://api.bunce.so/v1');
});

it('strips trailing slashes from the base url', function (string $configured): void {
    config()->set('bunce.base_url', $configured);

    expect((new BunceConnector)->resolveBaseUrl())->toBe('https://eu.bunce.so/v1');
})->with([
    'one slash' => 'https://eu.bunce.so/v1/',
    'many slashes' => 'https://eu.bunce.so/v1///',
]);

it('appends /v1 when the base url has no version', function (string $configured, string $expected): void {
    config()->set('bunce.base_url', $configured);

    expect((new BunceConnector)->resolveBaseUrl())->toBe($expected);
})->with([
    'bare host' => ['https://api.bunce.so', 'https://api.bunce.so/v1'],
    'bare host with slash' => ['https://api.bunce.so/', 'https://api.bunce.so/v1'],
    'path without version' => ['https://example.test/bunce', 'https://example.test/bunce/v1'],
    'version one' => ['https://api.bunce.so/v1', 'https://api.bunce.so/v1'],
    'version two' => ['https://api.bunce.so/v2', 'https://api.bunce.so/v2'],
    'version with slash' => ['https://api.bunce.so/v10/', 'https://api.bunce.so/v10'],
]);

it('rejects an insecure or malformed base url', function (string $configured): void {
    config()->set('bunce.base_url', $configured);

    $resolve = fn (): string => (new BunceConnector)->resolveBaseUrl();

    expect($resolve)->toThrow(BunceConfigurationException::class);

    try {
        $resolve();
    } catch (BunceConfigurationException $exception) {
        expect($exception->getMessage())->not->toContain('sk_test_secret')
            ->and($exception->getMessage())->not->toContain('hunter2')
            ->and($exception->getMessage())->not->toContain($configured);
    }
})->with([
    'plain http' => 'http://api.bunce.so/v1',
    'plain http on a lookalike host' => 'http://localhost.evil.test/v1',
    'uppercase http' => 'HTTP://api.bunce.so/v1',
    'other scheme' => 'ftp://api.bunce.so/v1',
    'no scheme' => 'api.bunce.so/v1',
    'user info' => 'https://sk_test_secret:hunter2@api.bunce.so/v1',
    'query' => 'https://api.bunce.so/v1?key=sk_test_secret',
    'fragment' => 'https://api.bunce.so/v1#sk_test_secret',
    'no host' => 'https:///v1',
]);

it('rejects a base url that is not a string', function (): void {
    config()->set('bunce.base_url', ['https://api.bunce.so/v1']);

    expect(fn (): string => (new BunceConnector)->resolveBaseUrl())->toThrow(BunceConfigurationException::class);
});

it('allows plain http for loopback hosts', function (string $configured, string $expected): void {
    config()->set('bunce.base_url', $configured);

    expect((new BunceConnector)->resolveBaseUrl())->toBe($expected);
})->with([
    'localhost' => ['http://localhost:8000', 'http://localhost:8000/v1'],
    'ipv4 loopback' => ['http://127.0.0.1/v1', 'http://127.0.0.1/v1'],
    'ipv6 loopback' => ['http://[::1]:9000/', 'http://[::1]:9000/v1'],
    'https is always fine' => ['https://localhost/v1', 'https://localhost/v1'],
]);

it('sends json accept and content-type headers', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([MockResponse::make(['success' => true])]));

    $psrRequest = $connector->send(new PingRequest)->getPsrRequest();

    expect($psrRequest->getUri()->__toString())->toBe('https://api.bunce.so/v1/ping')
        ->and($psrRequest->getHeaderLine('Accept'))->toBe('application/json')
        ->and($psrRequest->getHeaderLine('Content-Type'))->toBe('application/json');
});

it('sends a bunce-laravel user agent', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([MockResponse::make(['success' => true])]));

    $psrRequest = $connector->send(new PingRequest)->getPsrRequest();

    expect($psrRequest->getHeaderLine('User-Agent'))->toBe('bunce-laravel/0.1.0 php/'.PHP_VERSION);
});

it('authenticates with the X-Authorization header', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([MockResponse::make(['success' => true])]));

    $psrRequest = $connector->send(new PingRequest)->getPsrRequest();

    expect($psrRequest->getHeaderLine('X-Authorization'))->toBe('sk_test_secret')
        ->and($psrRequest->hasHeader('Authorization'))->toBeFalse();
});

it('reads the secret key when the request is sent', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([MockResponse::make(['success' => true])]));

    config()->set('bunce.secret_key', 'sk_changed_later');

    expect($connector->send(new PingRequest)->getPsrRequest()->getHeaderLine('X-Authorization'))
        ->toBe('sk_changed_later');
});

it('rejects secret keys with control characters', function (string $key): void {
    config()->set('bunce.secret_key', $key);

    $mockClient = new MockClient([MockResponse::make(['success' => true])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $exception = null;

    try {
        $connector->send(new PingRequest);
    } catch (BunceConfigurationException $caught) {
        $exception = $caught;
    }

    expect($exception)->toBeInstanceOf(BunceConfigurationException::class)
        ->and($exception?->getMessage())->not->toContain('sk_test');

    $mockClient->assertNothingSent();
})->with([
    'line feed' => "sk_test_a\nb",
    'carriage return and header' => "sk_test_a\r\nX-Injected: 1",
    'trailing newline' => "sk_test_secret\n",
    'null byte' => "sk_test_a\0b",
    'tab' => "sk_test_a\tb",
    'delete' => "sk_test_a\x7Fb",
]);

it('applies the default timeouts', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([MockResponse::make(['success' => true])]));

    $config = $connector->send(new PingRequest)->getPendingRequest()->config();

    expect($config->get('timeout'))->toBe(30.0)
        ->and($config->get('connect_timeout'))->toBe(10.0);
});

it('applies the timeouts from config', function (mixed $timeout, mixed $connectTimeout): void {
    config()->set('bunce.timeout', $timeout);
    config()->set('bunce.connect_timeout', $connectTimeout);

    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([MockResponse::make(['success' => true])]));

    $config = $connector->send(new PingRequest)->getPendingRequest()->config();

    expect($config->get('timeout'))->toBe(5.0)
        ->and($config->get('connect_timeout'))->toBe(1.5);
})->with([
    'numbers' => [5, 1.5],
    'strings from the environment' => ['5', '1.5'],
]);

it('rejects a timeout that is not a positive number', function (mixed $timeout): void {
    config()->set('bunce.timeout', $timeout);

    $mockClient = new MockClient([MockResponse::make(['success' => true])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    expect(fn () => $connector->send(new PingRequest))->toThrow(BunceConfigurationException::class);

    $mockClient->assertNothingSent();
})->with([
    'zero' => [0],
    'negative' => [-1],
    'text' => ['soon'],
    'array' => [[30]],
    'boolean' => [true],
]);

it('disables redirects so the secret key never reaches another host', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([
        MockResponse::make(['message' => 'moved'], 302, ['Location' => 'https://evil.test/v1/ping']),
    ]));

    $response = $connector->send(new PingRequest);

    expect($response->getPendingRequest()->config()->get('allow_redirects'))->toBeFalse()
        ->and($response->status())->toBe(302);
});

it('keeps the secret key out of debug output', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([MockResponse::make(['success' => true])]));
    $connector->send(new PingRequest);

    expect(print_r($connector, true))->not->toContain('sk_test_secret')
        ->and(print_r($connector, true))->toContain('[redacted]');

    ob_start();
    var_dump($connector);

    expect(ob_get_clean())->not->toContain('sk_test_secret');
});

it('never stores the secret key on the connector', function (): void {
    $connector = new BunceConnector;

    expect(var_export($connector, true))->not->toContain('sk_test_secret');

    $connector->getAuthenticator();

    expect(var_export($connector, true))->not->toContain('sk_test_secret');
});

it('throws on error responses', function (int $status, string $exception): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([
        MockResponse::make(['success' => false, 'message' => 'Failed.'], $status),
    ]));

    expect(fn () => $connector->send(new PingRequest))->toThrow($exception);
})->with([
    'bad request' => [400, RequestException::class],
    'unauthorized' => [401, UnauthorizedException::class],
    'not found' => [404, NotFoundException::class],
    'unprocessable' => [422, RequestException::class],
    'too many requests' => [429, TooManyRequestsException::class],
    'server error' => [500, InternalServerErrorException::class],
]);

it('does not throw on success responses', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([MockResponse::make(['success' => true])]));

    expect($connector->send(new PingRequest)->status())->toBe(200);
});
