<?php

declare(strict_types=1);

namespace Bunce\Laravel\Support;

use Bunce\Laravel\Exceptions\InvalidPathSegmentException;

class PathSegment
{
    /**
     * Encodes a value that is placed in one segment of a URL path.
     *
     * @param  string  $label  names the value in exception messages, for example "customer id"
     */
    public static function encode(string $value, string $label): string
    {
        if (trim($value) === '') {
            throw new InvalidPathSegmentException(sprintf('The %s must not be empty.', $label));
        }

        // The server resolves "." and ".." as dot segments, so they would reach another endpoint.
        if ($value === '.' || $value === '..') {
            throw new InvalidPathSegmentException(sprintf('The %s must not be a dot segment.', $label));
        }

        // The server decodes %2F before it matches routes, so an encoded slash can still reach another endpoint.
        if (str_contains($value, '/')) {
            throw new InvalidPathSegmentException(sprintf('The %s must not contain a slash.', $label));
        }

        return rawurlencode($value);
    }
}
