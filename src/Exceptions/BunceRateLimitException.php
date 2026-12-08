<?php

declare(strict_types=1);

namespace Bunce\Laravel\Exceptions;

use Saloon\Http\Response;

/**
 * Thrown when the Bunce API answers with 429: too many requests (see getRetryAfter()).
 */
class BunceRateLimitException extends BunceApiException
{
    private ?int $retryAfter = null;

    public static function fromResponse(#[\SensitiveParameter] Response $response): static
    {
        $exception = parent::fromResponse($response);
        $exception->retryAfter = self::parseRetryAfter($response->getPsrResponse()->getHeaderLine('Retry-After'));

        return $exception;
    }

    /**
     * Seconds to wait before the next request, or null when the API did not say.
     */
    public function getRetryAfter(): ?int
    {
        return $this->retryAfter;
    }

    private static function parseRetryAfter(string $value): ?int
    {
        $value = trim($value);

        return preg_match('/^[0-9]+$/D', $value) === 1 ? (int) $value : null;
    }
}
