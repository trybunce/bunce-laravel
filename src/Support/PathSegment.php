<?php

declare(strict_types=1);

namespace Bunce\Laravel\Support;

class PathSegment
{
    /**
     * Encodes a value that is placed in one segment of a URL path.
     *
     * @param  string  $label  names the value in exception messages, for example "customer id"
     */
    public static function encode(string $value, string $label): string
    {
        return rawurlencode($value);
    }
}
