<?php

declare(strict_types=1);

namespace Bunce\Laravel\Enums;

enum RecipientType: string
{
    case CUSTOMER = 'customer';
    case SEGMENT = 'segment';
}
