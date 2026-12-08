<?php

declare(strict_types=1);

namespace Bunce\Laravel\Exceptions;

/**
 * Thrown when the Bunce API answers with 400: the request is malformed.
 */
class BunceBadRequestException extends BunceApiException {}
