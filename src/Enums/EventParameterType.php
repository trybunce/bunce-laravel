<?php

declare(strict_types=1);

namespace Bunce\Laravel\Enums;

enum EventParameterType: string
{
    case TEXT = 'text';
    case NUMERIC = 'numeric';
    case TIMESTAMP = 'timestamp';
}
