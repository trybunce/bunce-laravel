<?php

declare(strict_types=1);

namespace Bunce\Laravel\Exceptions;

/**
 * Thrown when the Bunce API answers with a 5xx status.
 */
class BunceServerException extends BunceApiException {}
