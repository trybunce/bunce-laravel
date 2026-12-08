<?php

declare(strict_types=1);

namespace Bunce\Laravel\Exceptions;

use JsonException;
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
    /**
     * @param  array<int|string, mixed>  $errors
     * @param  array<string, mixed>|null  $responseBody
     */
    public function __construct(
        string $message,
        private readonly int $statusCode,
        private readonly array $errors = [],
        private readonly ?array $responseBody = null,
        private readonly string $rawBody = '',
    ) {
        parent::__construct($message, $statusCode);
    }

    public static function fromResponse(#[\SensitiveParameter] Response $response): static
    {
        $status = $response->status();
        $rawBody = $response->body();
        $body = self::decodeObject($rawBody);
        $message = $body['message'] ?? null;
        $errors = $body['errors'] ?? null;

        return new static(
            is_string($message) && $message !== '' ? $message : sprintf('The Bunce API request failed with status %d.', $status),
            $status,
            is_array($errors) ? $errors : [],
            $body,
            $rawBody,
        );
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * The `errors` of the error body: field errors keyed by field name, or a list of messages.
     *
     * @return array<int|string, mixed>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * The decoded error body when it is a JSON object, otherwise null.
     *
     * @return array<string, mixed>|null
     */
    public function getResponseBody(): ?array
    {
        return $this->responseBody;
    }

    public function getRawBody(): string
    {
        return $this->rawBody;
    }

    /**
     * Gateways and proxies answer with HTML or plain text, so a body that is not a JSON object reads as null.
     *
     * @return array<string, mixed>|null
     */
    private static function decodeObject(string $rawBody): ?array
    {
        try {
            $decoded = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return is_array($decoded) && ($decoded === [] || ! array_is_list($decoded)) ? self::stringKeys($decoded) : null;
    }

    /**
     * @param  array<mixed>  $values
     * @return array<string, mixed>
     */
    private static function stringKeys(array $values): array
    {
        $keyed = [];

        foreach ($values as $key => $value) {
            $keyed[(string) $key] = $value;
        }

        return $keyed;
    }
}
