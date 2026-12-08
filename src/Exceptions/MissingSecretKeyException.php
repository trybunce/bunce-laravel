<?php

declare(strict_types=1);

namespace Bunce\Laravel\Exceptions;

/**
 * Thrown when a request is sent while no secret key is configured.
 */
class MissingSecretKeyException extends BunceException
{
    public function __construct(string $message = 'The Bunce secret key is not set. Set BUNCE_SECRET_KEY in your .env file or bunce.secret_key in config/bunce.php.')
    {
        parent::__construct($message);
    }
}
