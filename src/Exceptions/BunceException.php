<?php

declare(strict_types=1);

namespace Bunce\Laravel\Exceptions;

use Exception;
use ReflectionProperty;
use RuntimeException;
use Throwable;

/**
 * Base class of every exception the package throws.
 */
class BunceException extends RuntimeException
{
    public function __construct(string $message = '', int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);

        self::dropTraceArguments($this);
    }

    /**
     * Removes the call arguments from the stack trace of an exception.
     *
     * Unless zend.exception_ignore_args is on, PHP keeps every argument of every frame: the Saloon response, the
     * pending request, the container. Each of them can lead to the secret key, and print_r() of the exception or
     * an error reporter would show it.
     */
    protected static function dropTraceArguments(Exception $exception): void
    {
        $property = new ReflectionProperty(Exception::class, 'trace');
        $trace = $property->getValue($exception);

        if (! is_array($trace)) {
            return;
        }

        foreach ($trace as $index => $frame) {
            if (is_array($frame)) {
                unset($frame['args']);
                $trace[$index] = $frame;
            }
        }

        $property->setValue($exception, $trace);
    }
}
