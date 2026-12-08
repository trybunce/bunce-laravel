<?php

declare(strict_types=1);

namespace Bunce\Laravel;

use Bunce\Laravel\Concerns\ManagesAttributes;
use Bunce\Laravel\Concerns\ManagesBroadcasts;
use Bunce\Laravel\Concerns\ManagesCustomers;
use Bunce\Laravel\Concerns\ManagesEvents;
use Bunce\Laravel\Concerns\ManagesMessaging;
use Bunce\Laravel\Concerns\ManagesSegments;
use Bunce\Laravel\Exceptions\BunceApiException;
use Bunce\Laravel\Exceptions\BunceAuthenticationException;
use Bunce\Laravel\Exceptions\BunceBadRequestException;
use Bunce\Laravel\Exceptions\BunceConfigurationException;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Exceptions\BunceNotFoundException;
use Bunce\Laravel\Exceptions\BunceRateLimitException;
use Bunce\Laravel\Exceptions\BunceServerException;
use Bunce\Laravel\Exceptions\BunceTransportException;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Exceptions\MissingSecretKeyException;
use Bunce\Laravel\Responses\BunceApiResponse;
use GuzzleHttp\Exception\TransferException;
use JsonException;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Http\Auth\HeaderAuthenticator;
use Saloon\Http\Connector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Plugins\AlwaysThrowOnErrors;
use Throwable;

class BunceConnector extends Connector
{
    use AlwaysThrowOnErrors;
    use ManagesAttributes;
    use ManagesBroadcasts;
    use ManagesCustomers;
    use ManagesEvents;
    use ManagesMessaging;
    use ManagesSegments;

    protected ?string $response = BunceApiResponse::class;

    public const VERSION = '0.1.0';

    public const DEFAULT_BASE_URL = 'https://api.bunce.so/v1';

    /**
     * Plain http is only accepted for these hosts, so the secret key never travels unencrypted.
     */
    private const LOOPBACK_HOSTS = ['localhost', '127.0.0.1', '[::1]'];

    public function resolveBaseUrl(): string
    {
        $baseUrl = config('bunce.base_url');

        if ($baseUrl === null || (is_string($baseUrl) && trim($baseUrl) === '')) {
            return self::DEFAULT_BASE_URL;
        }

        if (! is_string($baseUrl)) {
            throw new BunceConfigurationException('The Bunce base URL must be a string.');
        }

        $baseUrl = rtrim($baseUrl, '/');

        $this->assertSecureBaseUrl($baseUrl);

        return preg_match('#/v\d+$#', $baseUrl) === 1 ? $baseUrl : $baseUrl.'/v1';
    }

    /**
     * Sends the request, wraps transport failures in a BunceTransportException and a body that cannot be encoded as
     * JSON in a BunceException.
     *
     * Saloon's FatalRequestException and Guzzle's exceptions hold the request, and the request holds the
     * X-Authorization header, so only the class name, message and code of the cause are kept.
     */
    public function send(
        #[\SensitiveParameter] Request $request,
        #[\SensitiveParameter] ?MockClient $mockClient = null,
        ?callable $handleRetry = null,
    ): Response {
        try {
            return parent::send($request, $mockClient, $handleRetry);
        } catch (FatalRequestException $exception) {
            $cause = $exception->getPrevious() ?? $exception;
        } catch (TransferException $exception) {
            $cause = $exception;
        } catch (JsonException $exception) {
            // Saloon encodes the body inside the send, so the trace of the JsonException holds the pending request.
            throw new BunceException('The request body could not be encoded as JSON: '.$exception->getMessage());
        }

        throw BunceTransportException::fromCause($cause::class, $cause->getMessage(), (int) $cause->getCode());
    }

    /**
     * Sends a request whose response carries no data and returns the success flag of the envelope.
     *
     * @throws BunceException when the response body is not a JSON object
     */
    protected function sendForSuccess(Request $request): bool
    {
        $response = BunceApiResponse::from($this->send($request));

        if (! $response->isJsonObject()) {
            throw new BunceException(sprintf('The Bunce API response is not a JSON object (HTTP %d).', $response->status()));
        }

        return $response->success();
    }

    /**
     * Redirects are not followed (they would send the secret key to another host), so a 3xx response is a failure
     * too. Without this, a wrong base URL would read as an empty success.
     */
    public function shouldThrowRequestException(Response $response): bool
    {
        return $response->status() >= 300;
    }

    /**
     * Turns an error response into the matching typed exception.
     *
     * Saloon calls this for every failed response (AlwaysThrowOnErrors throws what it returns). The sender exception
     * is never chained: it holds the PSR request, and the request holds the X-Authorization header.
     */
    public function getRequestException(
        #[\SensitiveParameter] Response $response,
        #[\SensitiveParameter] ?Throwable $senderException,
    ): ?Throwable {
        $status = $response->status();

        $exception = match (true) {
            $status === 400 => BunceBadRequestException::class,
            $status === 401 => BunceAuthenticationException::class,
            $status === 404 => BunceNotFoundException::class,
            $status === 422 => BunceValidationException::class,
            $status === 429 => BunceRateLimitException::class,
            $status >= 500 && $status <= 599 => BunceServerException::class,
            default => BunceApiException::class,
        };

        return $exception::fromResponse($response);
    }

    /**
     * A dump of the connector can reach a mock client or a log, and both can hold the request headers.
     *
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return ['version' => self::VERSION, 'secretKey' => '[redacted]'];
    }

    /**
     * @return array<string, string>
     */
    protected function defaultHeaders(): array
    {
        return [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'User-Agent' => 'bunce-laravel/'.self::VERSION.' php/'.PHP_VERSION,
        ];
    }

    /**
     * Guzzle options, read from config when the connector sends its first request.
     *
     * Saloon keeps them for the life of the connector, and the provider binds the connector as a singleton, so a
     * later change to bunce.timeout or bunce.connect_timeout does not reach the bound connector.
     *
     * @return array<string, mixed>
     */
    protected function defaultConfig(): array
    {
        return [
            'timeout' => $this->timeoutFromConfig('timeout', 30.0),
            'connect_timeout' => $this->timeoutFromConfig('connect_timeout', 10.0),
            'allow_redirects' => false,
        ];
    }

    private function timeoutFromConfig(string $key, float $default): float
    {
        $timeout = config('bunce.'.$key);

        if ($timeout === null || $timeout === '') {
            return $default;
        }

        if (! is_numeric($timeout) || (float) $timeout <= 0) {
            throw new BunceConfigurationException(sprintf('The Bunce %s must be a number greater than zero.', $key));
        }

        return (float) $timeout;
    }

    /**
     * The key is read from config for every request, so building the connector needs no key.
     */
    protected function defaultAuth(): HeaderAuthenticator
    {
        $secretKey = config('bunce.secret_key');

        if (! is_string($secretKey) || trim($secretKey) === '') {
            throw new MissingSecretKeyException;
        }

        // Guzzle rejects a header value with CR, LF or other control characters, and its exception holds the key.
        if (preg_match('/[\x00-\x1F\x7F]/', $secretKey) === 1) {
            throw new BunceConfigurationException('The Bunce secret key must not contain control characters.');
        }

        return new HeaderAuthenticator($secretKey, 'X-Authorization');
    }

    /**
     * The messages never repeat the configured value, because it can hold credentials.
     */
    private function assertSecureBaseUrl(string $baseUrl): void
    {
        $parts = parse_url($baseUrl);

        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            throw new BunceConfigurationException('The Bunce base URL is not a valid URL.');
        }

        if (
            isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || str_contains($baseUrl, '?') || str_contains($baseUrl, '#')
        ) {
            throw new BunceConfigurationException(
                'The Bunce base URL must not contain user info, a query or a fragment.'
            );
        }

        $scheme = strtolower($parts['scheme']);
        $isLoopback = in_array(strtolower($parts['host']), self::LOOPBACK_HOSTS, true);

        if ($scheme !== 'https' && ! ($scheme === 'http' && $isLoopback)) {
            throw new BunceConfigurationException(
                'The Bunce base URL must use https (plain http is only allowed for localhost).'
            );
        }
    }
}
