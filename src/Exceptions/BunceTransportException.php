<?php

declare(strict_types=1);

namespace Bunce\Laravel\Exceptions;

use RuntimeException;

/**
 * Thrown when no complete HTTP response arrived: a network failure, a timeout or a refused connection.
 */
class BunceTransportException extends BunceException
{
    /**
     * Saloon and Guzzle exceptions hold the request, and the request holds the X-Authorization header.
     * The previous exception keeps only the class name, message and code of the cause, so dumping the chain never
     * shows the key. The arguments are plain strings, so the stack trace never carries the cause itself.
     */
    public static function fromCause(string $causeClass, string $causeMessage, int $causeCode): self
    {
        $cause = new RuntimeException($causeClass.': '.$causeMessage, $causeCode);

        self::dropTraceArguments($cause);

        return new self('The Bunce API request failed before a complete response was received.', 0, $cause);
    }
}
