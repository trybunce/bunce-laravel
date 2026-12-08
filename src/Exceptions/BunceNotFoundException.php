<?php

declare(strict_types=1);

namespace Bunce\Laravel\Exceptions;

/**
 * Thrown when the Bunce API answers with 404: the resource or the route does not exist.
 */
class BunceNotFoundException extends BunceApiException {}
