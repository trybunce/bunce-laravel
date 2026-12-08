<?php

declare(strict_types=1);

namespace Bunce\Laravel\Exceptions;

use Saloon\Http\Response;

/**
 * Thrown when the Bunce API answers with an error status.
 *
 * It keeps plain values only. The Saloon response holds the pending request, and the pending request holds the
 * X-Authorization header, so keeping the response would put the secret key in every dump of the exception.
 *
 * @phpstan-consistent-constructor
 */
class BunceApiException extends BunceException
{
    public function __construct(
        string $message,
        private readonly int $statusCode,
    ) {
        parent::__construct($message, $statusCode);
    }

    public static function fromResponse(#[\SensitiveParameter] Response $response): static
    {
        $status = $response->status();
        $message = $response->json('message');

        return new static(
            is_string($message) && $message !== '' ? $message : sprintf('The Bunce API request failed with status %d.', $status),
            $status,
        );
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}
