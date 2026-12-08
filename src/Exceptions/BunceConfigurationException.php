<?php

declare(strict_types=1);

namespace Bunce\Laravel\Exceptions;

/**
 * Thrown when the package configuration is invalid, for example an insecure base url.
 */
class BunceConfigurationException extends BunceException {}
