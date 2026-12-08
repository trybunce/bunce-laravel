<?php

declare(strict_types=1);

namespace Bunce\Laravel\Enums;

enum AttributeDataType: string
{
    case TEXT = 'text';
    case TIMESTAMP = 'timestamp';
    case NUMERIC = 'numeric';
}
