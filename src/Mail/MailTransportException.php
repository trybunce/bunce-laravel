<?php

declare(strict_types=1);

namespace Bunce\Laravel\Mail;

use Exception;
use ReflectionProperty;
use Symfony\Component\Mailer\Exception\TransportException;

/**
 * The TransportException the Bunce mail transport throws.
 *
 * Unless zend.exception_ignore_args is on, PHP keeps every argument of every frame of the stack trace. A frame of the
 * application can hold the container, the container holds the config, and the config holds the secret key, so
 * print_r() of the exception or an error reporter could show it. The trace of this exception has no arguments.
 */
class MailTransportException extends TransportException
{
    public function __construct(string $message = '', int $code = 0)
    {
        parent::__construct($message, $code);

        $property = new ReflectionProperty(Exception::class, 'trace');
        $trace = $property->getValue($this);

        if (! is_array($trace)) {
            return;
        }

        foreach ($trace as $index => $frame) {
            if (is_array($frame)) {
                unset($frame['args']);
                $trace[$index] = $frame;
            }
        }

        $property->setValue($this, $trace);
    }
}
