<?php

declare(strict_types=1);

namespace Bunce\Laravel\Exceptions;

/**
 * Thrown before a request is sent when an ID would not stay inside one URL path segment.
 */
class InvalidPathSegmentException extends BunceException {}
