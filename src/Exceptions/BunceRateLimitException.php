<?php

declare(strict_types=1);

namespace Bunce\Laravel\Exceptions;

use DateTimeImmutable;
use DateTimeZone;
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

    /**
     * Turns a Retry-After value (delay seconds or an HTTP date) into seconds from now.
     */
    private static function parseRetryAfter(string $value): ?int
    {
        $value = trim($value);

        if (preg_match('/^[0-9]+$/D', $value) === 1) {
            return (int) $value;
        }

        $date = self::parseHttpDate($value);

        return $date === null ? null : max(0, $date - time());
    }

    /**
     * Reads the preferred HTTP date form (IMF-fixdate) and the obsolete RFC 850 form.
     */
    private static function parseHttpDate(string $value): ?int
    {
        foreach (['D, d M Y H:i:s \G\M\T', 'l, d-M-y H:i:s \G\M\T'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $value, new DateTimeZone('UTC'));
            $errors = DateTimeImmutable::getLastErrors();
            $isExact = $errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0);

            if ($date !== false && $isExact) {
                return $date->getTimestamp();
            }
        }

        return null;
    }
}
