<?php

declare(strict_types=1);

namespace Bunce\Laravel\Exceptions;

/**
 * Thrown when the Bunce API answers with 422: the payload failed validation (see getErrors()).
 */
class BunceValidationException extends BunceApiException {}
