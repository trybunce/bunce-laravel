<?php

declare(strict_types=1);

namespace Bunce\Laravel\Exceptions;

/**
 * Thrown when the Bunce API answers with 401: the secret key is missing or invalid.
 */
class BunceAuthenticationException extends BunceApiException {}
