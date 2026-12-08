<?php

declare(strict_types=1);

namespace Bunce\Laravel\Enums;

enum SegmentType: string
{
    case AUTOMATIC = 'automatic';
    case MANUAL = 'manual';
}
